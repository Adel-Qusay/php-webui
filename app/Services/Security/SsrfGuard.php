<?php

declare(strict_types=1);

namespace App\Services\Security;

use InvalidArgumentException;

final class SsrfGuard
{
    /** @var array<int, string> */
    private static array $allowedHosts = [];

    /**
     * Register hostnames/IPs that are allowed to resolve to private addresses.
     *
     * Entries may be plain hosts ("ollama.internal", "127.0.0.1") or
     * host:port pairs ("127.0.0.1:11434"). Everything not listed here keeps
     * the default private/loopback blocking.
     *
     * @param array<int, string> $hosts
     */
    public static function setAllowedHosts(array $hosts): void
    {
        $normalized = [];
        foreach ($hosts as $entry) {
            $entry = strtolower(trim((string) $entry));
            if ($entry !== '') {
                $normalized[$entry] = true;
            }
        }
        self::$allowedHosts = array_keys($normalized);
    }

    /**
     * Validate an external API endpoint URL and resolve public IPs to prevent SSRF & DNS rebinding.
     *
     * @return array{url: string, host: string, port: int, resolve: array<int, string>}
     */
    public static function validateAndResolve(string $url): array
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            throw new InvalidArgumentException('Invalid API endpoint URL.');
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('API endpoint must be a valid URL with scheme and host.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['https', 'http'], true)) {
            throw new InvalidArgumentException('API endpoint scheme must be https or http.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Credentials in API endpoint URL are not allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === '') {
            throw new InvalidArgumentException('API endpoint host is invalid.');
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Invalid port in API endpoint URL.');
        }

        $allowedPrivate = self::isAllowedHost($host, $port);

        if (
            !$allowedPrivate
            && ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal'))
        ) {
            throw new InvalidArgumentException(
                self::blockedMessage('Local and internal hostnames are blocked for security.')
            );
        }

        // Direct IP address check
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (!self::isPublicIp($host) && !$allowedPrivate) {
                throw new InvalidArgumentException(
                    self::blockedMessage('Private, loopback, or reserved IP addresses are blocked.')
                );
            }
            return [
                'url' => $url,
                'host' => $host,
                'port' => $port,
                'resolve' => [self::pinEntry($host, $port, $host)],
            ];
        }

        // DNS resolution + IP verification (re-checked right before every request)
        $ips = self::resolveIps($host);
        if ($ips === [] && $allowedPrivate && $host === 'localhost') {
            $ips = ['127.0.0.1'];
        }
        if ($ips === []) {
            throw new InvalidArgumentException('Unable to resolve API endpoint hostname.');
        }

        $pinnedIps = [];
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip) && !$allowedPrivate) {
                throw new InvalidArgumentException(
                    self::blockedMessage('Resolved endpoint IP is in a blocked private or reserved range.')
                );
            }
            $pinnedIps[] = $ip;
        }

        return [
            'url' => $url,
            'host' => $host,
            'port' => $port,
            'resolve' => [self::pinEntry($host, $port, $pinnedIps[0])],
        ];
    }

    public static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private static function isAllowedHost(string $host, int $port): bool
    {
        if (self::$allowedHosts === []) {
            return false;
        }

        foreach (self::$allowedHosts as $entry) {
            $entryHost = $entry;
            $entryPort = null;

            if (str_starts_with($entry, '[')) {
                // Bracketed IPv6, optionally with a port: [::1]:11434
                $closing = strpos($entry, ']');
                if ($closing !== false) {
                    $entryHost = substr($entry, 1, $closing - 1);
                    $rest = substr($entry, $closing + 1);
                    if ($rest !== '' && str_starts_with($rest, ':') && ctype_digit(substr($rest, 1))) {
                        $entryPort = (int) substr($rest, 1);
                    }
                }
            } elseif (substr_count($entry, ':') === 1) {
                // host:port
                [$candidateHost, $candidatePort] = explode(':', $entry, 2);
                if (ctype_digit($candidatePort)) {
                    $entryHost = $candidateHost;
                    $entryPort = (int) $candidatePort;
                }
            }

            if ($entryHost === $host && ($entryPort === null || $entryPort === $port)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private static function resolveIps(string $host): array
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $aRecords = @dns_get_record($host, DNS_A);
            if (is_array($aRecords)) {
                foreach ($aRecords as $rec) {
                    if (!empty($rec['ip']) && filter_var($rec['ip'], FILTER_VALIDATE_IP)) {
                        $ips[] = $rec['ip'];
                    }
                }
            }
            $aaaaRecords = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaaRecords)) {
                foreach ($aaaaRecords as $rec) {
                    if (!empty($rec['ipv6']) && filter_var($rec['ipv6'], FILTER_VALIDATE_IP)) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }

        if ($ips === []) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                foreach ($fallback as $ip) {
                    if (filter_var($ip, FILTER_VALIDATE_IP)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    private static function blockedMessage(string $message): string
    {
        return $message . ' Add the host to SSRF_ALLOWED_HOSTS to allow a local AI endpoint.';
    }

    private static function pinEntry(string $host, int $port, string $ip): string
    {
        $resolveHost = str_contains($host, ':') ? '[' . $host . ']' : $host;
        $address = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;

        return $resolveHost . ':' . $port . ':' . $address;
    }
}

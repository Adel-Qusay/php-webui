<?php

declare(strict_types=1);

namespace App\Services\Security;

use InvalidArgumentException;

final class SsrfGuard
{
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
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Local and internal hostnames are blocked for security.');
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Invalid port in API endpoint URL.');
        }

        // Direct IP address check
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (!self::isPublicIp($host)) {
                throw new InvalidArgumentException('Private, loopback, or reserved IP addresses are blocked.');
            }
            return [
                'url' => $url,
                'host' => $host,
                'port' => $port,
                'resolve' => ["{$host}:{$port}:{$host}"],
            ];
        }

        // DNS resolution + public IP verification (re-verified right before request)
        $ips = self::resolveIps($host);
        if ($ips === []) {
            throw new InvalidArgumentException('Unable to resolve API endpoint hostname.');
        }

        $publicIps = [];
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new InvalidArgumentException('Resolved endpoint IP is in a blocked private or reserved range.');
            }
            $publicIps[] = $ip;
        }

        $pinnedIp = $publicIps[0];
        return [
            'url' => $url,
            'host' => $host,
            'port' => $port,
            'resolve' => ["{$host}:{$port}:{$pinnedIp}"],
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
}

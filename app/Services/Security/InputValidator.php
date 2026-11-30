<?php

declare(strict_types=1);

namespace App\Services\Security;

use InvalidArgumentException;

final class InputValidator
{
    public static function cleanString(mixed $value, int $maxLength, bool $allowEmpty = false, string $field = 'input'): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException("Invalid {$field}.");
        }
        // Strip null bytes and control chars except newline/tab/CR
        $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $trimmed = trim($clean);
        if (!$allowEmpty && $trimmed === '') {
            throw new InvalidArgumentException("The {$field} field is required.");
        }
        if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException("The {$field} exceeds maximum length of {$maxLength} characters.");
        }
        return $trimmed;
    }

    public static function cleanMessageText(mixed $value, int $maxLength = 32000): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid message content.');
        }
        $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $clean = str_replace(["\r\n", "\r"], "\n", $clean);
        if (trim($clean) === '') {
            throw new InvalidArgumentException('Message content cannot be empty.');
        }
        if (mb_strlen($clean, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException("Message exceeds maximum length of {$maxLength} characters.");
        }
        return $clean;
    }

    public static function email(mixed $value): string
    {
        $email = self::cleanString($value, 190, false, 'email');
        $email = strtolower($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email address.');
        }
        return $email;
    }

    public static function positiveInt(mixed $value, string $field = 'id'): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }
        throw new InvalidArgumentException("Invalid {$field}.");
    }

    public static function safeRedirectPath(?string $target, string $fallback = '/'): string
    {
        if ($target === null || $target === '') {
            return $fallback;
        }
        $target = trim($target);
        // Only allow internal relative paths starting with single '/' (block //evil.com, http://, javascript:, etc.)
        if (!str_starts_with($target, '/') || str_starts_with($target, '//') || str_starts_with($target, '/\\')) {
            return $fallback;
        }
        if (preg_match('/[\r\n\x00]/', $target)) {
            return $fallback;
        }
        return $target;
    }

    public static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

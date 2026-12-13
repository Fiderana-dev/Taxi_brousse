<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Single-use token helpers. Only the SHA-256 hash is stored in the database.
 */
final class Tokens
{
    private function __construct()
    {
    }

    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @param mixed $token */
    public static function validFormat($token): bool
    {
        return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }

    public static function expiry(int $minutes): string
    {
        return date('Y-m-d H:i:s', time() + $minutes * 60);
    }

    public static function isExpired(?string $expiresAt): bool
    {
        if (!is_string($expiresAt) || $expiresAt === '') {
            return true;
        }

        return strtotime($expiresAt) === false || strtotime($expiresAt) < time();
    }
}

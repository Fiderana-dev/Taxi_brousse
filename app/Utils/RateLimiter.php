<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Per-address request limit (3 requests per hour). Addresses are hashed so the
 * audit tables never contain raw e-mail addresses of unknown accounts.
 */
final class RateLimiter
{
    public const MAX_REQUESTS = 3;
    public const WINDOW_SECONDS = 3600;

    private function __construct()
    {
    }

    public static function allow(SimplePdo $db, string $table, string $email): bool
    {
        if (!in_array($table, ['password_reset_attempt', 'verification_attempt'], true)) {
            return false;
        }

        $emailHash = hash('sha256', strtolower(trim($email)));
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_SECONDS);

        $count = $db->runQuery(
            'SELECT COUNT(*) AS total FROM ' . $table . ' WHERE email_hash = ? AND requested_at >= ?',
            [$emailHash, $since]
        )->fetch();
        if (is_array($count) && (int) $count['total'] >= self::MAX_REQUESTS) {
            return false;
        }

        $db->runQuery(
            'INSERT INTO ' . $table . ' (email_hash, requested_at) VALUES (?, ?)',
            [$emailHash, date('Y-m-d H:i:s')]
        );

        return true;
    }
}

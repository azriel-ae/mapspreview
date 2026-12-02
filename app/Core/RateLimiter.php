<?php
declare(strict_types=1);

namespace Placefolio\Core;

use DateTimeImmutable;
use PDO;
use RuntimeException;

final class RateLimiter
{
    public static function hit(PDO $db, string $sessionHash, string $route): bool
    {
        $limit = max(1, min(120, (int) Database::env('RATE_LIMIT_PER_MINUTE', '12')));
        $sessionIdHex = bin2hex(random_bytes(16));
        $expires = (new DateTimeImmutable())->modify('+' . SessionManager::lifetimeDays() . ' days')->format('Y-m-d H:i:s');
        $db->beginTransaction();
        try {
            $upsert = $db->prepare(
                'INSERT INTO anonymous_sessions (id, session_hash, expires_at) VALUES (UNHEX(:id), :hash, :expires) '
                . 'ON DUPLICATE KEY UPDATE last_seen_at = CURRENT_TIMESTAMP, expires_at = VALUES(expires_at)'
            );
            $upsert->execute(['id' => $sessionIdHex, 'hash' => $sessionHash, 'expires' => $expires]);
            $session = $db->prepare('SELECT id FROM anonymous_sessions WHERE session_hash = :hash FOR UPDATE');
            $session->execute(['hash' => $sessionHash]);
            $row = $session->fetch();
            if (!$row) throw new RuntimeException('Anonymous session record could not be created.');
            $record = $db->prepare('INSERT INTO api_usage (session_id, route) VALUES (:id, :route)');
            $record->execute(['id' => $row['id'], 'route' => $route]);
            $count = $db->prepare('SELECT COUNT(*) FROM api_usage WHERE session_id = :id AND route = :route AND occurred_at >= (NOW() - INTERVAL 1 MINUTE)');
            $count->execute(['id' => $row['id'], 'route' => $route]);
            $allowed = (int) $count->fetchColumn() <= $limit;
            $db->commit();
            return $allowed;
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }
}

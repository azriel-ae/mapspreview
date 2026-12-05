<?php
declare(strict_types=1);

namespace Placefolio\Repositories;

use DateTimeImmutable;
use PDO;
use Placefolio\Core\SessionManager;

final class ProjectRepository
{
    public function __construct(private readonly PDO $db) {}

    public function createForSession(string $sessionHash, array $location): string
    {
        $sessionIdHex = bin2hex(random_bytes(16));
        $workspaceIdHex = bin2hex(random_bytes(16));
        $projectIdHex = bin2hex(random_bytes(16));
        $locationIdHex = bin2hex(random_bytes(16));
        $expiresAt = (new DateTimeImmutable())->modify('+' . SessionManager::lifetimeDays() . ' days')->format('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO anonymous_sessions (id, session_hash, expires_at) VALUES (UNHEX(:id), :hash, :expires) '
                . 'ON DUPLICATE KEY UPDATE last_seen_at = CURRENT_TIMESTAMP, expires_at = VALUES(expires_at)'
            );
            $stmt->execute(['id' => $sessionIdHex, 'hash' => $sessionHash, 'expires' => $expiresAt]);
            $stmt = $this->db->prepare('SELECT HEX(id) AS id FROM anonymous_sessions WHERE session_hash = :hash FOR UPDATE');
            $stmt->execute(['hash' => $sessionHash]);
            $sessionIdHex = strtolower((string) $stmt->fetchColumn());
            $stmt = $this->db->prepare(
                'INSERT INTO temporary_workspaces (id, anonymous_session_id, expires_at) VALUES (UNHEX(:id), UNHEX(:session), :expires) '
                . 'ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)'
            );
            $stmt->execute(['id' => $workspaceIdHex, 'session' => $sessionIdHex, 'expires' => $expiresAt]);
            $stmt = $this->db->prepare('SELECT HEX(id) AS id FROM temporary_workspaces WHERE anonymous_session_id = UNHEX(:session)');
            $stmt->execute(['session' => $sessionIdHex]);
            $workspaceIdHex = strtolower((string) $stmt->fetchColumn());
            $title = $location['display_name'] ?: 'Lokasi Placefolio';
            $stmt = $this->db->prepare('INSERT INTO projects (id, workspace_id, name, expires_at) VALUES (UNHEX(:id), UNHEX(:workspace), :name, :expires)');
            $stmt->execute(['id' => $projectIdHex, 'workspace' => $workspaceIdHex, 'name' => mb_substr($title, 0, 160), 'expires' => $expiresAt]);
            $stmt = $this->db->prepare(
                'INSERT INTO project_locations (id, project_id, submitted_url, canonical_url, place_id, latitude, longitude, display_name, resolver_status) '
                . 'VALUES (UNHEX(:id), UNHEX(:project), :submitted, :canonical, :place, :lat, :lng, :name, :status)'
            );
            $stmt->execute([
                'id' => $locationIdHex, 'project' => $projectIdHex,
                'submitted' => $location['submitted_url'], 'canonical' => $location['canonical_url'],
                'place' => $location['place_id'], 'lat' => $location['latitude'], 'lng' => $location['longitude'],
                'name' => $location['display_name'], 'status' => $location['status'],
            ]);
            $this->db->commit();
            return $projectIdHex;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function findLocation(string $projectId, string $sessionHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.name, p.expires_at, l.submitted_url, l.canonical_url, l.place_id, l.latitude, l.longitude, l.display_name, l.resolver_status '
            . 'FROM projects p JOIN temporary_workspaces w ON w.id = p.workspace_id '
            . 'JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
            . 'JOIN project_locations l ON l.project_id = p.id '
            . 'WHERE p.id = UNHEX(:project) AND s.session_hash = :hash AND p.expires_at > NOW() AND s.expires_at > NOW() LIMIT 1'
        );
        $stmt->execute(['project' => $projectId, 'hash' => $sessionHash]);
        return $stmt->fetch() ?: null;
    }
}

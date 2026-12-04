<?php
declare(strict_types=1);

namespace Placefolio\Repositories;

use PDO;
use Placefolio\Services\ManualPhotoException;

final class ManualPhotoRepository
{
    public const MAX_PHOTOS_PER_PROJECT = 30;
    public const MAX_BYTES_PER_PROJECT = 104_857_600;

    public function __construct(private readonly PDO $db) {}

    public function listForProject(string $projectId, string $sessionHash): array
    {
        $statement = $this->db->prepare(
            'SELECT LOWER(HEX(m.id)) AS id, m.storage_key, m.original_name, m.mime_type, m.byte_size, m.caption, m.created_at '
            . 'FROM manual_photos m JOIN projects p ON p.id = m.project_id '
            . 'JOIN temporary_workspaces w ON w.id = p.workspace_id '
            . 'JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
            . 'WHERE p.id = UNHEX(:project) AND s.session_hash = :hash AND p.expires_at > NOW() AND s.expires_at > NOW() '
            . 'ORDER BY m.created_at DESC, m.id DESC'
        );
        $statement->execute(['project' => $projectId, 'hash' => $sessionHash]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addForProject(
        string $projectId,
        string $sessionHash,
        array $storedFile,
        string $originalName,
        ?string $caption,
    ): string {
        $id = bin2hex(random_bytes(16));
        $this->db->beginTransaction();
        try {
            $owner = $this->db->prepare(
                'SELECT p.id FROM projects p JOIN temporary_workspaces w ON w.id = p.workspace_id '
                . 'JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
                . 'WHERE p.id = UNHEX(:project) AND s.session_hash = :hash AND p.expires_at > NOW() AND s.expires_at > NOW() FOR UPDATE'
            );
            $owner->execute(['project' => $projectId, 'hash' => $sessionHash]);
            if (!$owner->fetchColumn()) throw new ManualPhotoException('Proyek galeri tidak ditemukan atau sesi ini tidak memiliki akses.');

            $usage = $this->db->prepare('SELECT COUNT(*) AS photo_count, COALESCE(SUM(byte_size), 0) AS total_bytes FROM manual_photos WHERE project_id = UNHEX(:project)');
            $usage->execute(['project' => $projectId]);
            $current = $usage->fetch(PDO::FETCH_ASSOC) ?: ['photo_count' => 0, 'total_bytes' => 0];
            $fileSize = (int) ($storedFile['byte_size'] ?? 0);
            if ((int) $current['photo_count'] >= self::MAX_PHOTOS_PER_PROJECT) {
                throw new ManualPhotoException('Galeri ini sudah mencapai batas 30 foto.');
            }
            if ($fileSize < 1 || (int) $current['total_bytes'] + $fileSize > self::MAX_BYTES_PER_PROJECT) {
                throw new ManualPhotoException('Galeri ini memiliki batas total penyimpanan 100 MB. Hapus foto lama atau unggah file lebih kecil.');
            }
            $mime = $storedFile['mime_type'] ?? null;
            if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new ManualPhotoException('Jenis foto tidak diizinkan.');
            }
            $storageKey = $storedFile['storage_key'] ?? null;
            if (!is_string($storageKey) || !preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $storageKey)) {
                throw new ManualPhotoException('Kunci file foto tidak valid.');
            }

            $insert = $this->db->prepare(
                'INSERT INTO manual_photos (id, project_id, storage_key, original_name, mime_type, byte_size, caption) '
                . 'VALUES (UNHEX(:id), UNHEX(:project), :storage_key, :original_name, :mime_type, :byte_size, :caption)'
            );
            $insert->execute([
                'id' => $id,
                'project' => $projectId,
                'storage_key' => $storageKey,
                'original_name' => mb_substr($originalName, 0, 255, 'UTF-8'),
                'mime_type' => $mime,
                'byte_size' => $fileSize,
                'caption' => $caption,
            ]);
            $this->db->commit();
            return $id;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function findForSession(string $photoId, string $sessionHash): ?array
    {
        $statement = $this->db->prepare(
            'SELECT m.storage_key, m.mime_type, m.byte_size FROM manual_photos m '
            . 'JOIN projects p ON p.id = m.project_id JOIN temporary_workspaces w ON w.id = p.workspace_id '
            . 'JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
            . 'WHERE m.id = UNHEX(:photo) AND s.session_hash = :hash AND p.expires_at > NOW() AND s.expires_at > NOW() LIMIT 1'
        );
        $statement->execute(['photo' => $photoId, 'hash' => $sessionHash]);
        $photo = $statement->fetch(PDO::FETCH_ASSOC);
        return $photo ?: null;
    }

    public function deleteForProject(string $photoId, string $projectId, string $sessionHash): ?array
    {
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare(
                'SELECT m.storage_key FROM manual_photos m JOIN projects p ON p.id = m.project_id '
                . 'JOIN temporary_workspaces w ON w.id = p.workspace_id JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
                . 'WHERE m.id = UNHEX(:photo) AND p.id = UNHEX(:project) AND s.session_hash = :hash '
                . 'AND p.expires_at > NOW() AND s.expires_at > NOW() FOR UPDATE'
            );
            $find->execute(['photo' => $photoId, 'project' => $projectId, 'hash' => $sessionHash]);
            $row = $find->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $this->db->commit();
                return null;
            }
            $delete = $this->db->prepare('DELETE FROM manual_photos WHERE id = UNHEX(:photo) AND project_id = UNHEX(:project)');
            $delete->execute(['photo' => $photoId, 'project' => $projectId]);
            $this->db->commit();
            return $row;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}

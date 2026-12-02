<?php
declare(strict_types=1);

namespace Placefolio\Services;

use DateTimeImmutable;
use PDO;

final class MonthlyPlacesApiQuota
{
    public function __construct(private readonly PDO $db, private readonly int $limit) {}

    public function reserve(): bool
    {
        if ($this->limit < 1) return false;
        $month = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
        $this->db->beginTransaction();
        try {
            $create = $this->db->prepare(
                'INSERT INTO provider_monthly_usage (provider_code, month_start, requests_reserved) VALUES (\'google_places_api\', :month, 0) '
                . 'ON DUPLICATE KEY UPDATE provider_code = VALUES(provider_code)'
            );
            $create->execute(['month' => $month]);
            $read = $this->db->prepare('SELECT requests_reserved FROM provider_monthly_usage WHERE provider_code = \'google_places_api\' AND month_start = :month FOR UPDATE');
            $read->execute(['month' => $month]);
            $used = (int) $read->fetchColumn();
            if ($used >= $this->limit) {
                $this->db->commit();
                return false;
            }
            $update = $this->db->prepare('UPDATE provider_monthly_usage SET requests_reserved = requests_reserved + 1 WHERE provider_code = \'google_places_api\' AND month_start = :month');
            $update->execute(['month' => $month]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}

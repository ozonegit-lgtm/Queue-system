<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class QueueDisplay extends Database
{
    public function __construct()
    {
        parent::__construct();

        if (!isset($this->conn) || !$this->conn instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO');
        }
    }

    public function getAllowedServiceIds(int $staffPage): array
    {
        return match ($staffPage) {
            1 => [1, 2],
            2 => [3, 4, 5],
            default => [1, 2],
        };
    }

    public function getCurrentCallingQueues(int $staffPage): array
    {
        $serviceIds = $this->getAllowedServiceIds($staffPage);

        if (empty($serviceIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));

        $sql = "
            SELECT
                q.id,
                q.queue_number,
                q.cycle_no,
                q.service_id,
                q.counter_id,
                q.status,
                q.called_count,
                q.queue_date,
                q.created_at,
                q.updated_at,

                s.service_name,
                s.prefix,

                c.counter_name,
                c.room_id,
                c.counter_no,

                r.room_name
            FROM queues q
            INNER JOIN services s ON s.id = q.service_id
            LEFT JOIN counters c ON c.id = q.counter_id
            LEFT JOIN rooms r ON r.id = c.room_id
            WHERE q.queue_date = CURDATE()
              AND q.status IN ('calling', 'serving')
              AND q.service_id IN ($placeholders)
            ORDER BY 
                CASE q.status
                    WHEN 'calling' THEN 1
                    WHEN 'serving' THEN 2
                    ELSE 3
                END,
                q.updated_at DESC,
                q.id DESC
            LIMIT 10
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($serviceIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getWaitingQueues(int $staffPage): array
    {
        $serviceIds = $this->getAllowedServiceIds($staffPage);

        if (empty($serviceIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));

        $sql = "
            SELECT
                q.id,
                q.queue_number,
                q.cycle_no,
                q.service_id,
                q.status,
                q.called_count,
                q.queue_date,
                q.created_at,
                q.updated_at,

                s.service_name,
                s.prefix
            FROM queues q
            INNER JOIN services s ON s.id = q.service_id
            WHERE q.queue_date = CURDATE()
              AND q.status = 'waiting'
              AND q.service_id IN ($placeholders)
            ORDER BY q.created_at ASC, q.id ASC
            LIMIT 30
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($serviceIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
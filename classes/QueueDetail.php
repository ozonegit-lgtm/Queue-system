<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class QueueDetail extends Database
{
    public function __construct()
    {
        parent::__construct();

        if (!isset($this->conn) || !$this->conn instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function getServiceById(int $serviceId): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT 
                id,
                service_name,
                prefix
            FROM services
            WHERE id = :service_id
            LIMIT 1
        ");

        $stmt->execute([
            ':service_id' => $serviceId,
        ]);

        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        return $service ?: null;
    }

    public function getQueueSummaryByService(int $serviceId): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                COUNT(*) AS total_queue,

                COALESCE(SUM(
                    CASE WHEN queue_date = CURDATE()
                    THEN 1 ELSE 0 END
                ), 0) AS today_queue,

                COALESCE(SUM(
                    CASE WHEN status = 'waiting'
                    THEN 1 ELSE 0 END
                ), 0) AS waiting_queue,

                COALESCE(SUM(
                    CASE WHEN status = 'calling'
                    THEN 1 ELSE 0 END
                ), 0) AS calling_queue,

                COALESCE(SUM(
                    CASE WHEN status = 'serving'
                    THEN 1 ELSE 0 END
                ), 0) AS serving_queue,

                COALESCE(SUM(
                    CASE WHEN status = 'completed'
                    THEN 1 ELSE 0 END
                ), 0) AS completed_queue,

                COALESCE(SUM(
                    CASE WHEN status = 'cancelled'
                    THEN 1 ELSE 0 END
                ), 0) AS cancelled_queue
            FROM queues
            WHERE service_id = :service_id
        ");

        $stmt->execute([
            ':service_id' => $serviceId,
        ]);

        $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_queue' => (int)($summary['total_queue'] ?? 0),
            'today_queue' => (int)($summary['today_queue'] ?? 0),
            'waiting_queue' => (int)($summary['waiting_queue'] ?? 0),
            'calling_queue' => (int)($summary['calling_queue'] ?? 0),
            'serving_queue' => (int)($summary['serving_queue'] ?? 0),
            'completed_queue' => (int)($summary['completed_queue'] ?? 0),
            'cancelled_queue' => (int)($summary['cancelled_queue'] ?? 0),
        ];
    }

    public function getQueuesByService(int $serviceId): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                q.id,
                q.service_id,
                q.counter_id,
                q.queue_number,
                q.cycle_no,
                q.queue_date,
                q.priority_level,
                q.status,
                q.called_count,
                q.created_at,
                q.updated_at,
                s.service_name,
                s.prefix,
                c.counter_name,
                c.room_id,
                c.counter_no
            FROM queues q
            LEFT JOIN services s ON s.id = q.service_id
            LEFT JOIN counters c ON c.id = q.counter_id
            WHERE q.service_id = :service_id
            AND q.queue_date = CURDATE()
            AND q.status NOT IN ('completed', 'cancelled')
            ORDER BY q.queue_date ASC, q.created_at ASC, q.id ASC
            LIMIT 300
        ");

        $stmt->execute([
            ':service_id' => $serviceId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCountersByStaffRoom(int $serviceId): array
        {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            $roomId = (int)($_SESSION['staff_page'] ?? 1);

            $stmt = $this->conn->prepare("
                SELECT
                    id,
                    counter_name,
                    room_id,
                    counter_no,
                    service_id,
                    counter_status
                FROM counters
                WHERE counter_status = 'open'
                AND room_id = :room_id
                ORDER BY counter_no ASC, id ASC
            ");

            $stmt->execute([
                ':room_id' => $roomId,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

    public function getDetail(int $serviceId): array
    {
        $service = $this->getServiceById($serviceId);

        if (!$service) {
            throw new RuntimeException('ไม่พบบริการนี้ในระบบ');
        }

        return [
            'service' => $service,
            'summary' => $this->getQueueSummaryByService($serviceId),
            'queues' => $this->getQueuesByService($serviceId),
            'counters' => $this->getCountersByStaffRoom($serviceId),
        ];
    }
}
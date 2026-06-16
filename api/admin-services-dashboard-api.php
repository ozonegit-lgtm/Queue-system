<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';

function json_out(bool $success, string $message, array $data = [], int $status = 200): void
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (
    !isset($_SESSION['is_login']) ||
    $_SESSION['is_login'] !== true ||
    !isset($_SESSION['staff_id'])
) {
    json_out(false, 'กรุณาเข้าสู่ระบบก่อน', [], 401);
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    json_out(false, 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้', [], 403);
}

class AdminServicesDashboardApi extends Database
{
    public function getData(): array
    {
        $staffPage = (int)($_SESSION['staff_page'] ?? 1);
        $serviceIds = $this->getAllowedServiceIds($staffPage);

        if (empty($serviceIds)) {
            return [
                'staff_page' => $staffPage,
                'summary' => [
                    'service_count' => 0,
                    'queue_total' => 0,
                    'queue_today' => 0,
                    'queue_waiting' => 0,
                ],
                'services' => [],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));

        $sql = "
            SELECT
                s.id AS service_id,
                s.service_name,
                s.prefix,

                COUNT(q.id) AS queue_total,

                COALESCE(SUM(
                    CASE 
                        WHEN q.queue_date = CURDATE() 
                        THEN 1 ELSE 0 
                    END
                ), 0) AS queue_today,

                COALESCE(SUM(
                    CASE 
                        WHEN q.status = 'waiting' 
                        THEN 1 ELSE 0 
                    END
                ), 0) AS queue_waiting,

                COALESCE(SUM(
                    CASE 
                        WHEN q.status = 'calling' 
                        THEN 1 ELSE 0 
                    END
                ), 0) AS queue_calling,

                COALESCE(SUM(
                    CASE 
                        WHEN q.status = 'completed' 
                        THEN 1 ELSE 0 
                    END
                ), 0) AS queue_completed

            FROM services s
            LEFT JOIN queues q ON q.service_id = s.id
            WHERE s.id IN ($placeholders)
            GROUP BY s.id, s.service_name, s.prefix
            ORDER BY s.id ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($serviceIds);

        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $services = array_map(function (array $row): array {
            return [
                'service_id' => (int)$row['service_id'],
                'service_name' => (string)$row['service_name'],
                'prefix' => (string)$row['prefix'],
                'queue_total' => (int)$row['queue_total'],
                'queue_today' => (int)$row['queue_today'],
                'queue_waiting' => (int)$row['queue_waiting'],
                'queue_calling' => (int)$row['queue_calling'],
                'queue_completed' => (int)$row['queue_completed'],
            ];
        }, $services);

        return [
            'staff_page' => $staffPage,
            'summary' => $this->makeSummary($services),
            'services' => $services,
        ];
    }

    private function getAllowedServiceIds(int $staffPage): array
    {
        return match ($staffPage) {
            1 => [1, 2],
            2 => [3, 4, 5],
            default => [1, 2],
        };
    }

    private function makeSummary(array $services): array
    {
        $summary = [
            'service_count' => count($services),
            'queue_total' => 0,
            'queue_today' => 0,
            'queue_waiting' => 0,
        ];

        foreach ($services as $service) {
            $summary['queue_total'] += (int)$service['queue_total'];
            $summary['queue_today'] += (int)$service['queue_today'];
            $summary['queue_waiting'] += (int)$service['queue_waiting'];
        }

        return $summary;
    }
}

try {
    $api = new AdminServicesDashboardApi();

    json_out(true, 'โหลดข้อมูลสำเร็จ', $api->getData());

} catch (Throwable $e) {
    json_out(false, $e->getMessage(), [], 500);
}
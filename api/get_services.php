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
    json_out(false, 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลบริการ', [], 403);
}

final class GetServicesApi extends Database
{
    public function getServicesByStaffPage(): array
    {
        $staffPage = (int)($_SESSION['staff_page'] ?? 1);
        $serviceIds = $this->getAllowedServiceIds($staffPage);

        if (empty($serviceIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));

        $stmt = $this->conn->prepare("
            SELECT
                id,
                service_name,
                prefix
            FROM services
            WHERE id IN ($placeholders)
            ORDER BY FIELD(id, $placeholders)
        ");

        $params = array_merge($serviceIds, $serviceIds);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getAllowedServiceIds(int $staffPage): array
    {
        return match ($staffPage) {
            1 => [1, 2],
            2 => [3, 4, 5],
            default => [1, 2],
        };
    }
}

try {
    $api = new GetServicesApi();
    $services = $api->getServicesByStaffPage();

    json_out(true, 'โหลดข้อมูลบริการสำเร็จ', $services);

} catch (Throwable $e) {
    json_out(false, $e->getMessage(), [], 500);
}
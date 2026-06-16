<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/QueueDetail.php';

require_admin_json();

function json_out(bool $success, string $message, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE);

    exit;
}

$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT, [
    'options' => [
        'min_range' => 1,
    ],
]);

if (!$serviceId) {
    json_out(false, 'ไม่พบรหัสบริการ', [], 400);
}

$staffPage = (int)($_SESSION['staff_page'] ?? 1);

$allowedServiceIds = match ($staffPage) {
    1 => [1, 2],
    2 => [3, 4, 5],
    default => [1, 2],
};

if (!in_array((int)$serviceId, $allowedServiceIds, true)) {
    json_out(false, 'คุณไม่มีสิทธิ์ดูบริการนี้', [], 403);
}

try {
    $model = new QueueDetail();
    $detail = $model->getDetail((int)$serviceId);

    json_out(true, 'โหลดข้อมูลสำเร็จ', [
        'summary' => $detail['summary'] ?? [],
    ]);
} catch (Throwable $e) {
    json_out(false, 'โหลดข้อมูลไม่สำเร็จ', [], 500);
}
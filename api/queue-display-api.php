<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../classes/QueueDisplay.php';

function json_out(
    bool $success,
    string $message,
    array $data = [],
    int $status = 200
): void {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$staffPage = filter_input(INPUT_GET, 'staff_page', FILTER_VALIDATE_INT, [
    'options' => [
        'default' => 1,
        'min_range' => 1,
    ],
]);

$staffPage = (int)$staffPage;

if (!in_array($staffPage, [1, 2], true)) {
    $staffPage = 1;
}

try {
    $model = new QueueDisplay();

    json_out(true, 'โหลดข้อมูลสำเร็จ', [
        'staff_page' => $staffPage,
        'allowed_service_ids' => $model->getAllowedServiceIds($staffPage),
        'current' => $model->getCurrentCallingQueues($staffPage),
        'waiting' => $model->getWaitingQueues($staffPage),
        'server_time' => date('Y-m-d H:i:s'),
    ]);

} catch (Throwable $e) {
    json_out(false, $e->getMessage(), [], 500);
}
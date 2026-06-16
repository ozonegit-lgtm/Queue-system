<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/QueueDisplay.php';

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(bool $ok, string $message, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);

    echo json_encode([
        'ok' => $ok,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {
    $display = new QueueDisplay();
    $data = $display->getDisplayData();

    jsonResponse(true, 'โหลดข้อมูลสำเร็จ', $data);

} catch (Throwable $e) {
    jsonResponse(false, 'โหลดข้อมูลคิวไม่สำเร็จ: ' . $e->getMessage(), [], 500);
}
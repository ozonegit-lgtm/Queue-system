<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/Queue.php';

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../classes/Queue.php';

function jsonResponse(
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method ไม่ถูกต้อง', [], 405);
}
require_admin_json();
csrf_validate();


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, 'คุณไม่มีสิทธิ์ทำรายการนี้', [], 403);
}

$queue_id = (int)($_POST['queue_id'] ?? 0);
$action = trim((string)($_POST['action'] ?? ''));

if ($queue_id <= 0) {
    jsonResponse(false, 'ไม่พบรหัสคิว', [], 400);
}

try {
    $queue = new Queue();

        if ($action === 'call') {
            $counter_id = (int)($_POST['counter_id'] ?? 0);

            if ($counter_id <= 0) {
                jsonResponse(false, 'กรุณาเลือกช่องบริการก่อนเรียกคิว', [], 400);
            }

            $row = $queue->callQueue($queue_id, $counter_id);

            jsonResponse(true, 'เรียกคิวสำเร็จ', [
                'queue' => $row,
                'status_label' => 'กำลังเรียก',
            ]);
        }

        if ($action === 'complete') {
            $row = $queue->completeQueue($queue_id);

            jsonResponse(true, 'จบงานคิวสำเร็จ', [
                'queue' => $row,
                'status_label' => 'เสร็จสิ้น',
            ]);
        }

        if ($action === 'cancel') {
            $row = $queue->cancelQueue($queue_id);

            jsonResponse(true, 'ยกเลิกคิวสำเร็จ', [
                'queue' => $row,
                'status_label' => 'ยกเลิก',
            ]);
        }
        if ($action === 'restore') {
        $row = $queue->restoreCancelledQueue($queue_id);

        jsonResponse(true, 'เรียกคิวกลับเข้ารายการรอเรียกสำเร็จ', [
            'queue' => $row,
            'status_label' => 'รอเรียก',
        ]);
    }

    jsonResponse(false, 'ไม่พบคำสั่งที่ต้องการทำ: ' . $action, [
        'received_action' => $action,
    ], 400);

} catch (Throwable $e) {
    jsonResponse(false, $e->getMessage(), [], 500);
}
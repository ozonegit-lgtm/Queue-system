<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Queue.php';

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

$isAjax = ($_POST['ajax'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        json_out(false, 'Method ไม่ถูกต้อง', [], 405);
    }

    header('Location: ../admin/Stand-queue.php');
    exit;
}


require_admin_json();
csrf_validate();

$serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT, [
    'options' => [
        'min_range' => 1,
    ],
]);

if (!$serviceId) {
    if ($isAjax) {
        json_out(false, 'ไม่พบรหัสบริการ', [], 400);
    }

    $_SESSION['error'] = 'ไม่พบรหัสบริการ';
    header('Location: ../admin/Stand-queue.php');
    exit;
}

try {
    $queue = new Queue();

    $createdQueue = $queue->createSimpleQueue((int)$serviceId);

    if ($isAjax) {
        json_out(true, 'รับบัตรคิวสำเร็จ', [
            'queue' => $createdQueue,
        ]);
    }

    $_SESSION['last_queue'] = $createdQueue;
    header('Location: ../admin/Stand-queue.php');
    exit;

} catch (Throwable $e) {
    if ($isAjax) {
        json_out(false, 'รับบัตรคิวไม่สำเร็จ กรุณาลองใหม่อีกครั้ง', [], 500);
    }

    $_SESSION['error'] = 'รับบัตรคิวไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
    header('Location: ../admin/Stand-queue.php');
    exit;
}
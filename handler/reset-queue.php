<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/Queue.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['error'] = 'Method ไม่ถูกต้อง';
        header('Location: ../admin/admin.php');
        exit;
    }
    require_admin();
    csrf_validate();
    if (
        !isset($_SESSION['is_login']) ||
        $_SESSION['is_login'] !== true ||
        !isset($_SESSION['staff_id'])
    ) {
        $_SESSION['error'] = 'กรุณาเข้าสู่ระบบก่อน';
        header('Location: ../index.php');
        exit;
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = 'คุณไม่มีสิทธิ์รีเซ็ตคิว';
        header('Location: ../admin/admin.php');
        exit;
    }

    $confirm = (string)($_POST['confirm_reset'] ?? '');

    if ($confirm !== 'YES_RESET_QUEUE') {
        $_SESSION['error'] = 'คำยืนยันไม่ถูกต้อง';
        header('Location: ../admin/admin.php');
        exit;
    }

    try {
        $queue = new Queue();
        $result = $queue->resetAllQueues();

        $_SESSION['success'] = 'รีเซ็ตคิวสำเร็จ ล้างคิวทั้งหมด ' . number_format((int)$result['deleted_queues']) . ' รายการ และคิวใหม่จะเริ่มที่ 1';

    } catch (Throwable $e) {
        $_SESSION['error'] = $e->getMessage();
    }

    header('Location: ../admin/admin.php');
    exit;
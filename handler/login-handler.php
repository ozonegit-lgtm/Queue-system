<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/CRUDstaff.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

csrf_validate();


$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

try {
    $staffModel = new CRUDstaff();
    $result = $staffModel->authenticate($username, $password);

    if (!$result['success']) {
        $_SESSION['error'] = $result['message'];
        header('Location: ../index.php');
        exit;
    }

    $staff = $result['staff'];
    session_regenerate_id(true);

    $_SESSION['staff_id'] = (int)$staff['id'];
    $_SESSION['fullname'] = $staff['fullname'] ?? '';
    $_SESSION['username'] = $staff['username'];
    $_SESSION['role'] = $staff['role'];
    $_SESSION['staff_page'] = (int)($staff['staff_page'] ?? 1);
    $_SESSION['is_login'] = true;

    header('Location: ../admin/admin.php');
    exit;

} catch (Throwable $e) {
    // $_SESSION['error'] = 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง';

    // ใช้ตอน debug เท่านั้น
    // $_SESSION['error'] = $e->getMessage();
    $_SESSION['error'] = 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง';

    header('Location: ../index.php');
    exit;
}

?>
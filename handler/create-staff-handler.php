<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/CRUDstaff.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/create-staff.php");
    exit;
}

require_admin();
csrf_validate();

$fullname   = trim($_POST['fullname'] ?? '');
$username   = trim($_POST['username'] ?? '');
$password   = $_POST['password'] ?? '';
$c_password = $_POST['c_password'] ?? '';
$role       = trim($_POST['role'] ?? '');

try {
    $staffModel = new CRUDstaff();

    $result = $staffModel->createStaff(
        $fullname,
        $username,
        $password,
        $c_password,
        $role
    );

    if (!isset($result['success']) || $result ['success'] !== true) {
        $_SESSION['error'] = $result['message'] ?? 'เพิ่มข้อมูล Staff ไม่สำเร็จ';
        header("Location: ../admin/create-staff.php");
        exit;
    }

    $_SESSION['success'] = $result['message'] ?? 'เพิ่มข้อมูล Staff สำเร็จ';
    header("Location: ../admin/create-staff.php");
    exit;

} catch (Throwable $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในระบบ: " . $e->getMessage();
    header("Location: ../admin/create-staff.php");
    exit;
}
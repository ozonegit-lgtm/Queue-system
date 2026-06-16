<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security.php';
require_admin();
if (
    !isset($_SESSION['is_login']) ||
    $_SESSION['is_login'] !== true ||
    !isset($_SESSION['staff_id'])
) {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อน";
    header("Location: ../index.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าหน้านี้";
    header("Location: ../index.php");
    exit;
}
require_once __DIR__ . '/../layout/admin-layout.php';
function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>
    <link rel="stylesheet" href="../assets/css/create-staff.css">
    <link rel="stylesheet" href="../assets/css/nav.css">

    <div class="staff-container">
        <h1>Create Staff</h1>

        <?php if(isset($_SESSION['success'])) : ?>
            <div class="message success">
                <?= e((string)$_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])) : ?>
            <div class="message error">
                <?= e((string)$_SESSION['error']); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <form action = "../handler/create-staff-handler.php" method = "POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="fullname">Full Name:</label>
                <input type="text" id="fullname" name="fullname" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" class="form-control my-2" name="c_password" placeholder="Confirm Password" required>
            </div>
            <div class="form-group">
                <label for="Role">Role:</label>
                <select name = "role">
                    <option value= "admin" >Admin</option>
                    <option value = "officer" >Officer</option>
                    <option value = "supervisor" >Supervisor</option>
                </select>
            </div>
            <button type="submit" class="btn-submit" name="create_staff">Create Staff Member</button>
        </form>
    </div>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
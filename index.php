<?php
    require_once __DIR__ . '/includes/security.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>login-page</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <div class="container">
        <div class="logo">
            <h2>QUEUE SYSTEM</h2>
            <p>ระบบจัดการคิวอัตโนมัติ</p>
        </div>
        <div class="title">
            <h1>เข้าสู่ระบบ</h1>
            <span>สำหรับเจ้าหน้าที่และผู้ดูแลระบบ</span>
        </div>
        <?php if(isset($_SESSION['success'])) : ?>
            <div class="message success">
                <?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])) : ?>
            <div class="message error">
                <?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <form action="handler/login-handler.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-submit" name="login">Login</button>
        </form>
        <div class="footer">
            © 2026 Queue Management System
        </div>

    </div>

</body>
</html>
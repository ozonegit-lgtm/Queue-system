<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

require_admin();

require_once __DIR__ . '/../app/Controllers/AdminWelcomeController.php';

if (!function_exists('e')) {
    function e($text): string {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

$controller = new AdminWelcomeController();
$page = $controller->handle();

$username = $page['username'] ?? 'ผู้ดูแลระบบ';
$error = $page['error'] ?? null;
$staffPage = (int)($page['staff_page'] ?? 1);

$staffPageLabel = 'ชุดบริการเริ่มต้น';
if ($staffPage === 1) {
    $staffPageLabel = 'ชุดที่ 1 : บริการ 1, 2';
} elseif ($staffPage === 2) {
    $staffPageLabel = 'ชุดที่ 2 : บริการ 3, 4, 5';
}

$lastUpdateText = date('d/m/Y H:i');

require_once __DIR__ . '/../layout/admin-layout.php';
?>

<link rel="stylesheet" href="../assets/css/nav.css">
<link rel="stylesheet" href="../assets/css/admin-welcome.css?v=4">
<link rel="stylesheet" href="../assets/css/admin-services.css?v=4">

<main class="admin-welcome-page official-admin-page">

    <section class="welcome-panel official-shell">

        <div class="official-topbar">
            <div class="official-breadcrumb">
                <span>ระบบงานบริการประชาชน</span>
                <span class="breadcrumb-divider">/</span>
                <strong>หน้าหลักผู้ดูแลระบบ</strong>
            </div>

            <div class="official-update-badge" aria-label="เวลาที่เปิดหน้าจอ">
                <span class="live-dot"></span>
                เปิดใช้งานล่าสุด <?= e($lastUpdateText); ?> น.
            </div>
        </div>

        <div class="welcome-header official-hero">
            <div class="official-mark" aria-hidden="true">Q</div>

            <div class="welcome-title">
                <p class="system-label">QUEUE MANAGEMENT ADMINISTRATION</p>
                <h1>ระบบบริหารจัดการคิวสำหรับผู้ดูแล</h1>
                <p class="welcome-desc">
                    ศูนย์ควบคุมสำหรับติดตามจำนวนคิว จัดการบริการ ตรวจสอบคิวที่รอเรียก และเปิดหน้าจอประชาสัมพันธ์คิว
                </p>
            </div>

            <div class="official-hero-panel">
                <span>สถานะระบบ</span>
                <strong>พร้อมให้บริการ</strong>
                <small>ข้อมูลคิวอัปเดตอัตโนมัติ</small>
            </div>
        </div>

        <div class="official-section-title">
            <span class="section-number">01</span>
           <div class="center-title-text">
                <h2>ข้อมูลผู้ปฏิบัติงาน</h2>
                <p>รายละเอียดบัญชีผู้ใช้งานและชุดบริการที่รับผิดชอบ</p>
            </div>
        </div>

        <div class="admin-info-card official-info-grid">
            <div class="info-card info-card-user">
                <span class="info-label">ผู้ใช้งานปัจจุบัน</span>
                <strong><?= e($username); ?></strong>
                <small>บัญชีที่เข้าสู่ระบบในขณะนี้</small>
            </div>

            <div class="info-card info-card-role">
                <span class="info-label">สิทธิ์การใช้งาน</span>
                <strong>ผู้ดูแลระบบ</strong>
                <small>สามารถบริหารจัดการข้อมูลระบบคิว</small>
            </div>

            <div class="info-card info-card-service">
                <span class="info-label">ชุดบริการที่ดูแล</span>
                <strong id="adminStaffPageText"><?= e($staffPageLabel); ?></strong>
                <small>กำหนดตามสิทธิ์เจ้าหน้าที่</small>
            </div>

            <div class="info-card info-card-online">
                <span class="info-label">สถานะระบบ</span>
                <strong class="status-online">พร้อมใช้งาน</strong>
                <small>ระบบออนไลน์และสามารถรับคำสั่งได้</small>
            </div>
        </div>
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="notice-box success">
                <strong>สำเร็จ:</strong>
                <?= e($_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="notice-box danger">
                <strong>เกิดข้อผิดพลาด:</strong>
                <?= e($_SESSION['error']); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="notice-box danger official-alert">
                <strong>โหลดข้อมูลไม่สำเร็จ:</strong>
                <?= e($error); ?>
            </div>
        <?php endif; ?>

        <div class="official-section-title section-with-action">
            <span class="section-number">02</span>
            <div>
                <h2>ภาพรวมบริการและจำนวนคิว</h2>
                <!-- <p id="serviceAccessText">กำลังโหลดข้อมูลบริการตามสิทธิ์เจ้าหน้าที่...</p> -->
            </div>

            <div class="service-live-status">
                <span class="live-dot"></span>
                อัปเดตอัตโนมัติทุก 2 วินาที
            </div>
        </div>

        <!-- <div class="service-summary-grid official-summary-grid">
            <div class="service-summary-card summary-services">
                <span>บริการทั้งหมด</span>
                <strong id="sumServiceCount">0</strong>
                <small>รายการบริการที่เปิดให้จัดการ</small>
            </div>

            <div class="service-summary-card summary-total">
                <span>คิวทั้งหมด</span>
                <strong id="sumQueueTotal">0</strong>
                <small>จำนวนคิวรวมในระบบ</small>
            </div>

            <div class="service-summary-card summary-today">
                <span>คิววันนี้</span>
                <strong id="sumQueueToday">0</strong>
                <small>จำนวนคิวที่สร้างในวันปัจจุบัน</small>
            </div>

            <div class="service-summary-card summary-waiting">
                <span>คิวรอเรียก</span>
                <strong id="sumQueueWaiting">0</strong>
                <small>รายการที่ยังรอเจ้าหน้าที่เรียก</small>
            </div>
        </div> -->
        <div class="queue-reset-panel">
            <div class="queue-reset-content">
                <span class="queue-reset-kicker">ระบบจัดการคิว</span>
                <h3>รีเซ็ตคิวทั้งหมดให้เริ่มใหม่</h3>
                <p>
                    ใช้เมื่อต้องการเริ่มรอบบริการใหม่ ระบบจะล้างคิวทั้งหมดในปัจจุบัน
                    และเลขคิวถัดไปจะเริ่มที่ 1 อีกครั้ง
                </p>
            </div>

            <form
                method="post"
                action="../handler/reset-queue.php"
                onsubmit="return confirm('ยืนยันรีเซ็ตคิวทั้งหมดใช่ไหม?\n\nระบบจะล้างคิวทั้งหมด และคิวใหม่จะเริ่มที่ 1');"
            >
                <input type="hidden" name="confirm_reset" value="YES_RESET_QUEUE">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="queue-reset-btn">
                    รีเซ็ตคิวทั้งหมด
                </button>
            </form>
        </div>


        <section class="service-type-block official-service-block">
            <div class="service-type-head">
                <div>
                    <h3>บริการตามสิทธิ์เจ้าหน้าที่</h3>
                    <p id="serviceCountText">กำลังโหลดบริการ...</p>
                </div>

                <div class="type-stat official-pill-stat">
                    <span class="stat-total">คิวทั้งหมด <b id="typeQueueTotal">0</b></span>
                    <span class="stat-today">วันนี้ <b id="typeQueueToday">0</b></span>
                    <span class="stat-waiting">รอเรียก <b id="typeQueueWaiting">0</b></span>
                </div>
            </div>

            <div id="adminServiceCards" class="service-card-grid official-service-grid">
                <div class="empty-service-box">
                    กำลังโหลดข้อมูลบริการ...
                </div>
            </div>
        </section>


        <div class="official-section-title menu-heading">
            <span class="section-number">03</span>
            <div class="center-title-text">
                <h2>หน้าจอประชาสัมพันธ์คิว</h2>
                <p>เปิดหน้าจอแสดงคิวสำหรับประชาชนหรือจอมอนิเตอร์ส่วนกลาง</p>
            </div>
        </div>

        <div class="admin-menu-grid single-menu-grid display-shortcut-wrap">
            <a href="../web/queue-display.php?staff_page=<?= urlencode((string)($staffPage ?? 1)); ?>" target="_blank" class="admin-menu-card queue-display-shortcut menu-card-display">
                <div class="menu-icon">จอ</div>
                <div class="menu-content">
                    <h3>หน้าจอแสดงคิว</h3>
                    <p>เปิดหน้าจอสำหรับให้ประชาชนดูคิวที่กำลังเรียกและคิวรอเรียก</p>
                </div>
                <span class="menu-arrow">›</span>
            </a>
        </div>

        <div class="notice-box official-note">
            <strong>หมายเหตุ:</strong>
            ระบบจะโหลดข้อมูลบริการและจำนวนคิวใหม่อัตโนมัติทุก 2 วินาที เพื่อให้เจ้าหน้าที่เห็นข้อมูลล่าสุดตลอดเวลา
        </div>

    </section>

</main>
<script>
    window.ADMIN_STAFF_PAGE = <?= json_encode((string)$staffPage, JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="../assets/js/admin-services-live.js?v=6"></script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

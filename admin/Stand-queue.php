<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

require_admin();

$staffPage = (int)($_SESSION['staff_page'] ?? 1);

require_once __DIR__ . '/../layout/admin-layout.php';
?>

<link rel="stylesheet" href="../assets/css/getServices.css?v=7">

<main class="container admin-queue-create-page official-queue-page">
    <section class="service-panel official-service-panel">

        <div class="page-header official-page-header">
            <div class="logo-mark official-logo-mark">Q</div>

            <div class="official-page-title">
                <span class="official-eyebrow">ระบบออกบัตรคิวสำหรับเจ้าหน้าที่</span>
                <h1>เลือกบริการรับคิว</h1>
                <p>กดเลือกบริการที่ต้องการ ระบบจะออกบัตรคิวทันทีหลังยืนยันรายการ</p>
            </div>
        </div>

        <div class="official-section-head section-blue">
            <!-- <div class="section-no">01</div> -->
            <div>
                <h2>รายการบริการที่เปิดให้รับคิว</h2>
                <p>แสดงเฉพาะบริการตามสิทธิ์ของเจ้าหน้าที่ เลือกบริการเพื่อเข้าสู่ขั้นตอนยืนยันการออกบัตรคิว</p>
            </div>
        </div>

        <div id="queue-result" class="queue-result official-queue-result" hidden></div>

        <div class="service-wrapper official-service-wrapper">
            <div class="service-list official-service-list" id="service-list">
                <div class="empty-state official-empty-state">
                    กำลังโหลดบริการตามสิทธิ์เจ้าหน้าที่...
                </div>
            </div>
        </div>

    </section>
</main>

<div id="queueConfirmModal" class="queue-modal official-queue-modal" hidden>
    <div class="queue-modal-backdrop"></div>

    <div class="queue-modal-card official-queue-modal-card">
        <button type="button" class="queue-modal-close" id="queueModalClose">×</button>

        <div class="queue-modal-icon official-queue-modal-icon">Q</div>

        <span class="modal-eyebrow">ยืนยันรายการ</span>
        <h2>ยืนยันการรับบัตรคิว</h2>

        <p>
            คุณต้องการรับบัตรคิวสำหรับบริการ
            <strong id="confirmServiceName">-</strong>
            ใช่หรือไม่?
        </p>

        <div class="queue-modal-actions">
            <button type="button" class="modal-cancel-btn" id="queueModalCancel">
                ยกเลิก
            </button>

            <button type="button" class="modal-confirm-btn" id="queueModalConfirm">
                ยืนยันรับบัตรคิว
            </button>
        </div>
    </div>
</div>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<script src="../assets/js/getServices.js"></script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

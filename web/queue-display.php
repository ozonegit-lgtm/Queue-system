<?php
declare(strict_types=1);

$staffPage = filter_input(INPUT_GET, 'staff_page', FILTER_VALIDATE_INT, [
    'options' => [
        'default' => 1,
        'min_range' => 1,
    ],
]);

$staffPage = (int)$staffPage;

if (!in_array($staffPage, [1, 2], true)) {
    $staffPage = 1;
}

function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>หน้าจอแสดงคิว</title>

    <link rel="stylesheet" href="../assets/css/queue-display.css?v=6">
</head>

<body>

<main class="queue-display-page" data-staff-page="<?= e($staffPage); ?>">

    <header class="display-header">
        <div class="display-brand">
            <div class="display-logo">Q</div>

            <div>
                <p class="display-label">QUEUE MANAGEMENT SYSTEM</p>

                <h1>หน้าจอแสดงคิวรับบริการ</h1>

                <p class="display-desc">
                    กรุณารอสัญญาณเรียกคิว และเข้ารับบริการตามห้อง / ช่องบริการที่แสดงบนหน้าจอ
                    <br>


                </p>
            </div>
        </div>

        <button type="button" id="enableSoundBtn" class="sound-enable-btn">
            🔊 เปิดเสียงแจ้งคิว
        </button>
    </header>

    <section class="display-section current-call-section">
        <div class="section-title-row">
            <div>
                <span class="section-kicker">NOW CALLING</span>
                <h2>คิวที่กำลังเรียก</h2>
            </div>

            <span class="live-badge">
                <span></span>
                อัปเดตอัตโนมัติ
            </span>
        </div>

        <div id="currentQueueList" class="current-queue-grid">
            <div class="display-empty">
                กำลังโหลดข้อมูลคิว...
            </div>
        </div>
    </section>

    <section class="display-section waiting-section">
        <div class="section-title-row">
            <div>
                <span class="section-kicker">WAITING LIST</span>
                <h2>คิวรอเรียก</h2>
            </div>
        </div>

        <div id="waitingQueueList" class="waiting-queue-list">
            <div class="display-empty">
                กำลังโหลดข้อมูล...
            </div>
        </div>
    </section>

    <footer class="display-footer">
        <span>กรุณาตรวจสอบหมายเลขคิวของท่านบนหน้าจอ</span>
        <span>ระบบจะแสดงข้อมูลแบบเรียลไทม์</span>
    </footer>

</main>

<script src="../assets/js/queue-display.js?v=5"></script>

</body>
</html>

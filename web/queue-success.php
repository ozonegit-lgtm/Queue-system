<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/../classes/Queue.php";

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_GET['id']) || (int)$_GET['id'] <= 0) {
    die("ไม่พบข้อมูลคิว");
}

$queue_id = (int)$_GET['id'];

$queueClass = new Queue();
$queue = $queueClass->getQueueById($queue_id);

if (!$queue) {
    die("ไม่พบรายการคิวนี้");
}

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

$statusText = [
    'waiting' => 'รอเรียกคิว',
    'calling' => 'กำลังเรียกคิว',
    'serving' => 'กำลังให้บริการ',
    'completed' => 'เสร็จสิ้น',
    'cancelled' => 'ยกเลิก'
];

$status = $queue['status'] ?? 'waiting';
$statusLabel = $statusText[$status] ?? $status;

$createdAt = !empty($queue['created_at'])
    ? date('d/m/Y H:i', strtotime((string)$queue['created_at']))
    : '-';

$queueDate = !empty($queue['queue_date'])
    ? date('d/m/Y', strtotime((string)$queue['queue_date']))
    : '-';
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รับบัตรคิวสำเร็จ</title>
    <link rel="stylesheet" href="../assets/css/queue-success.css">
</head>

<body>

    <main class="page">
        <section class="ticket-panel" id="ticketCapture" data-queue-number="<?= h($queue['queue_number']); ?>" >

            <div class="success-header">
                <div class="success-icon">✓</div>
                <h1>รับบัตรคิวสำเร็จ</h1>
                <p>กรุณารอเจ้าหน้าที่เรียกหมายเลขคิวของท่าน</p>
            </div>

            <?php if ($success !== ''): ?>
                <div class="alert-success">
                    <?= h($success); ?>
                </div>
            <?php endif; ?>

            <div class="queue-box">
                <p class="queue-label">หมายเลขคิวของคุณ</p>

                <h2 class="queue-number">
                    <?= h($queue['queue_number']); ?>
                </h2>

                <p class="service-name">
                    <?= h($queue['service_name'] ?? '-'); ?>
                </p>

                <span class="status-pill">
                    <?= h($statusLabel); ?>
                </span>
            </div>

            <div class="info-grid">

                <div class="info-card full">
                    <span class="info-label">ชื่อ - นามสกุล</span>
                    <span class="info-value"><?= h($queue['fullname']); ?></span>
                </div>

                <div class="info-card">
                    <span class="info-label">Passport Number</span>
                    <span class="info-value"><?= h($queue['passport_no']); ?></span>
                </div>

                <div class="info-card">
                    <span class="info-label">Prefix</span>
                    <span class="info-value"><?= h($queue['prefix'] ?? '-'); ?></span>
                </div>

                <div class="info-card">
                    <span class="info-label">วันที่รับคิว</span>
                    <span class="info-value"><?= h($queueDate); ?></span>
                </div>

                <div class="info-card">
                    <span class="info-label">เวลารับคิว</span>
                    <span class="info-value"><?= h($createdAt); ?></span>
                </div>

            </div>

            <div class="note">
                โปรดตรวจสอบหมายเลขคิวของท่าน และรอฟังประกาศเรียกคิวจากเจ้าหน้าที่
            </div>

            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="saveTicketAsImage('png')">
                    บันทึกเป็น PNG
                </button>

                <button type="button" class="btn btn-primary" onclick="saveTicketAsImage('jpg')">
                    บันทึกเป็น JPG
                </button>

                <a href="Waiting-queue.php" class="btn btn-secondary">
                    กลับหน้าเลือกบริการ
                </a>
            </div>

        </section>
    </main>
<script src="../assets/js/html2canvas.min.js"></script>
<script src="../assets/js/Queue-record.js"></script>
</body>
</html>
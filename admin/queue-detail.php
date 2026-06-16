<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security.php';
require_admin();

require_once __DIR__ . '/../app/Controllers/QueueDetailController.php';

if (!function_exists('e')) {
    function e($text): string {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

function queue_status_text(string $status): string
{
    return match ($status) {
        'waiting' => 'รอเรียก',
        'calling' => 'กำลังเรียก',
        'serving' => 'กำลังให้บริการ',
        'completed' => 'เสร็จสิ้น',
        'cancelled' => 'ยกเลิก',
        default => $status !== '' ? $status : '-',
    };
}

function queue_status_class(string $status): string
{
    return match ($status) {
        'waiting' => 'status-waiting',
        'calling' => 'status-calling',
        'serving' => 'status-serving',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        default => 'status-default',
    };
}

$controller = new QueueDetailController();
$page = $controller->handle();

$service = $page['service'];
$summary = $page['summary'];
$queues = $page['queues'];
$counters = $page['counters'] ?? [];
$error = $page['error'];


require_once __DIR__ . '/../layout/admin-layout.php';
?>

<link rel="stylesheet" href="../assets/css/nav.css">
<link rel="stylesheet" href="../assets/css/queue-detail-official.css">
<!-- <link rel="stylesheet" href="../assets/css/admin-welcome.css">
<link rel="stylesheet" href="../assets/css/admin-services.css"> -->

<main class="admin-welcome-page">

    <section class="welcome-panel">

        <div class="queue-detail-top">
            <div>
                <p class="system-label">รายละเอียดคิวตามบริการ</p>
                <h1>รายการคิวของบริการ</h1>
                <p class="welcome-desc">
                    ตรวจสอบคิวทั้งหมดที่ถูกสร้างภายใต้บริการที่เลือก
                </p>
            </div>

            <a href="admin.php" class="back-mini-btn">
                ← กลับหน้า Admin
            </a>
        </div>

        <?php if ($error): ?>

            <div class="notice-box danger">
                <strong>โหลดข้อมูลไม่สำเร็จ:</strong>
                <?= e($error); ?>
            </div>

        <?php else: ?>

            <div class="queue-service-head">
                <div class="service-code big">
                    <?= e($service['prefix'] ?? '-'); ?>
                </div>

                <div>
                    <span class="info-label">บริการที่เลือก</span>
                    <h2><?= e($service['service_name'] ?? '-'); ?></h2>
                    <p>
                        Service ID:
                        <strong><?= e($service['id'] ?? '-'); ?></strong>
                    </p>
                </div>
            </div>

            <div class="service-summary-grid">
                <div class="service-summary-card">
                    <span>คิวทั้งหมด</span>
                    <strong id="summary-total-queue"><?= (int)($summary['total_queue'] ?? 0) ?></strong>
                </div>

                <div class="service-summary-card">
                    <span>คิววันนี้</span>
                    <strong id="summary-today-queue"><?= (int)($summary['today_queue'] ?? 0) ?></strong>
                </div>

                <div class="service-summary-card">
                    <span>รอเรียก</span>
                    <strong id="summary-waiting-queue"><?= (int)($summary['waiting_queue'] ?? 0) ?></strong>
                </div>

            </div>

            <div class="queue-mini-summary">
                <div>
                    <span>จบงาน</span>
                    <strong id="summary-completed-queue"><?= (int)($summary['completed_queue'] ?? 0) ?></strong>
                </div>


                <div>
                    <span>ยกเลิก</span>
                    <strong id="summary-cancelled-queue"><?= (int)($summary['cancelled_queue'] ?? 0) ?></strong>
                </div>
            </div>

            <div class="queue-table-card">
                <div class="queue-table-head">
                    <div>
                        <h3>รายการคิว</h3>
                        <p>เรียงจากคิวที่มาก่อนอยู่บนสุด สูงสุด 300 รายการ</p>
                    </div>
                </div>

                <?php if (empty($queues)): ?>

                    <div class="empty-service-box">
                        ยังไม่มีรายการคิวของบริการนี้
                    </div>

                <?php else: ?>

                    <div class="queue-table-wrap">
                        <table class="queue-detail-table">
                            <thead>
                                <tr>
                                    <th>เลขคิว</th>
                                    <th>วันที่คิว</th>
                                    <th>สถานะ</th>
                                    <th>เรียกแล้ว</th>
                                    <th>ช่องบริการ</th>
                                    <th>สร้างเมื่อ</th>
                                    <th>จัดการ</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($queues as $row): ?>
                                        <?php
                                            $status = (string)($row['status'] ?? '');
                                            $isLocked = in_array($status, ['completed', 'cancelled'], true);
                                            $canComplete = in_array($status, ['calling', 'serving'], true);
                                        ?>
                                        <tr data-row-id="<?= e($row['id'] ?? 0); ?>">
                                            
                                        <td>
                                            <strong><?= e($row['queue_number'] ?? '-'); ?></strong>
                                        </td>
                                        <td><?= e($row['queue_date'] ?? '-'); ?></td>
                                        <td>
                                            <span class="queue-status status-pill js-status <?= e(queue_status_class($status)); ?>">
                                                <?= e(queue_status_text($status)); ?>
                                            </span>
                                        </td>
                                        <td class="js-called-count">
                                                <?= number_format((int)($row['called_count'] ?? 0)); ?> ครั้ง
                                            </td>

                                            <td>
                                                <?php if (empty($counters)): ?>
                                                    <div class="counter-empty-text">
                                                        ไม่พบช่องบริการในห้องนี้
                                                    </div>
                                                <?php else: ?>
                                                    <select class="queue-counter-select js-counter-select" <?= $isLocked ? 'disabled' : ''; ?>>
                                                        <option value="">เลือกช่องบริการ</option>

                                                        <?php foreach ($counters as $counter): ?>
                                                            <option
                                                                value="<?= e($counter['id'] ?? ''); ?>"
                                                                <?= ((int)($row['counter_id'] ?? 0) === (int)($counter['id'] ?? 0)) ? 'selected' : ''; ?>
                                                            >
                                                                <?= e($counter['counter_name'] ?? '-'); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>

                                                    <div class="current-counter-text">
                                                        ช่องปัจจุบัน:
                                                        <span class="js-counter-name">
                                                            <?= e($row['counter_name'] ?? '-'); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <td><?= e($row['created_at'] ?? '-'); ?></td>

                                            <td>
                                                <div class="queue-actions">
                                                    <button
                                                        type="button"
                                                        class="queue-action-btn call-btn js-call-queue"
                                                        data-id="<?= e($row['id'] ?? 0); ?>"
                                                        data-queue-number="<?= e($row['queue_number'] ?? '-'); ?>"
                                                        <?= ($isLocked || empty($counters)) ? 'disabled' : ''; ?>
                                                    >
                                                        เรียกคิว
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="queue-action-btn complete-btn js-complete-queue"
                                                        data-id="<?= e($row['id'] ?? 0); ?>"
                                                        data-queue-number="<?= e($row['queue_number'] ?? '-'); ?>"
                                                        <?= !$canComplete ? 'disabled' : ''; ?>
                                                    >
                                                        จบงาน
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="queue-action-btn cancel-btn js-cancel-queue"
                                                        data-id="<?= e($row['id'] ?? 0); ?>"
                                                        data-queue-number="<?= e($row['queue_number'] ?? '-'); ?>"
                                                        <?= $isLocked ? 'disabled' : ''; ?>
                                                    >
                                                        ยกเลิก
                                                    </button>
                                                </div>
                                            </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>
            </div>

        <?php endif; ?>

    </section>

</main>

<meta name="csrf-token" content="<?= e(csrf_token()) ?>">

<script src="../assets/js/admin-queue-actions.js"></script>
<script src="../assets/js/queue-detail-live.js"></script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
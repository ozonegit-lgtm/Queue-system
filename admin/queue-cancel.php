<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_admin();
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
    $_SESSION['error'] = 'คุณไม่มีสิทธิ์เข้าหน้านี้';
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../classes/Queue.php';

if (!function_exists('e')) {
    function e($text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

function cancelled_queue_date(?string $value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp ? date('d/m/Y', $timestamp) : (string)$value;
}

function cancelled_queue_datetime(?string $value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp ? date('d/m/Y H:i', $timestamp) : (string)$value;
}

$error = null;
$queues = [];
$services = [];
$summary = [
    'total_queue' => 0,
    'cancelled_queue' => 0,
];

$date = (string)($_GET['date'] ?? '');
$serviceId = (string)($_GET['service_id'] ?? '');
$keyword = trim((string)($_GET['keyword'] ?? ''));

if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = '';
}

$serviceIdFilter = $serviceId !== '' ? (int)$serviceId : '';

try {
    $queueClass = new Queue();
    $services = $queueClass->getAllServices();

    $queues = $queueClass->getAdminQueues([
        'date' => $date,
        'status' => 'cancelled',
        'service_id' => $serviceIdFilter,
        'keyword' => $keyword,
    ]);

    $summary = $queueClass->getAdminQueueSummary($date);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

require_once __DIR__ . '/../layout/admin-layout.php';
?>

<link rel="stylesheet" href="../assets/css/nav.css">
<link rel="stylesheet" href="../assets/css/admin-welcome.css">
<link rel="stylesheet" href="../assets/css/queue-cancel.css">

<main class="admin-welcome-page">
    <section class="welcome-panel">
        <div class="queue-detail-top">
            <div>
                <p class="system-label">รายการคิวที่ถูกยกเลิก</p>
                <h1>เรียกคิวที่ยกเลิกกลับมาใหม่</h1>
                <p class="welcome-desc">
                    หน้านี้แสดงเฉพาะคิวที่มีสถานะ “ยกเลิก” เมื่อต้องการใช้งานอีกครั้งให้กด “เรียกกลับเข้าคิว” ระบบจะเปลี่ยนกลับเป็น “รอเรียก”
                </p>
            </div>

            <a href="admin.php" class="back-mini-btn">← กลับหน้า Admin</a>
        </div>

        <?php if ($error): ?>
            <div class="notice-box danger">
                <strong>โหลดข้อมูลไม่สำเร็จ:</strong>
                <?= e($error); ?>
            </div>
        <?php else: ?>

            <div class="service-summary-grid">
                <div class="service-summary-card">
                    <span><?= $date !== '' ? 'คิวทั้งหมดตามวันที่เลือก' : 'คิวทั้งหมด'; ?></span>
                    <strong><?= number_format((int)($summary['total_queue'] ?? 0)); ?></strong>
                </div>

                <div class="service-summary-card">
                    <span>คิวที่ถูกยกเลิก</span>
                    <strong><?= number_format((int)($summary['cancelled_queue'] ?? 0)); ?></strong>
                </div>

                <div class="service-summary-card">
                    <span>รายการที่แสดง</span>
                    <strong><?= number_format(count($queues)); ?></strong>
                </div>
            </div>

            <div class="queue-cancel-filter-card">
                <div class="queue-cancel-filter-head">
                    <div>
                        <h2 class="queue-cancel-filter-title">ตัวกรองคิวที่ถูกยกเลิก</h2>
                        <p class="queue-cancel-filter-desc">
                            เลือกวันที่ บริการ หรือค้นหาเลขคิว เพื่อดึงรายการที่ต้องการกลับเข้าคิว
                        </p>
                    </div>
                    <span class="queue-cancel-filter-badge">
                        แสดงเฉพาะคิวที่ยกเลิก
                    </span>
                </div>

                <form method="GET" class="queue-cancel-filter-form">
                    <div class="queue-cancel-field">
                        <label for="date">วันที่คิว</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                            value="<?= e($date); ?>"
                        >
                    </div>

                    <div class="queue-cancel-field">
                        <label for="service_id">บริการ</label>
                        <select id="service_id" name="service_id">
                            <option value="">ทุกบริการ</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= e($service['id'] ?? ''); ?>" <?= (string)$serviceIdFilter === (string)($service['id'] ?? '') ? 'selected' : ''; ?>>
                                    <?= e($service['service_name'] ?? '-'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="queue-cancel-field">
                        <label for="keyword">ค้นหา</label>
                        <input
                            type="text"
                            id="keyword"
                            name="keyword"
                            placeholder="เลขคิว / ชื่อบริการ / ช่องบริการ"
                            value="<?= e($keyword); ?>"
                        >
                    </div>

                    <div class="queue-cancel-filter-actions">
                        <button type="submit" class="filter-btn">ค้นหา</button>
                        <a href="queue-cancel.php" class="filter-reset-btn">ล้างตัวกรอง</a>
                    </div>
                </form>
            </div>

            <div class="queue-table-card">
                <div class="queue-table-head">
                    <div>
                        <h3>คิวที่ถูกยกเลิก</h3>
                        <p>กดเรียกกลับแล้วคิวจะออกจากหน้านี้ และกลับไปอยู่สถานะรอเรียก</p>
                    </div>
                </div>

                <?php if (empty($queues)): ?>
                    <div class="empty-service-box">
                        ไม่พบคิวที่ถูกยกเลิกตามเงื่อนไขที่เลือก
                    </div>
                <?php else: ?>
                    <div class="queue-table-wrap">
                        <table class="queue-detail-table">
                            <thead>
                                <tr>
                                    <th>เลขคิว</th>
                                    <th>บริการ</th>
                                    <th>วันที่คิว</th>
                                    <th>สถานะ</th>
                                    <th>เรียกแล้ว</th>
                                    <th>ช่องเดิม</th>
                                    <th>ถูกยกเลิก/อัปเดตล่าสุด</th>
                                    <th>จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($queues as $row): ?>
                                    <tr data-row-id="<?= e($row['id'] ?? 0); ?>">
                                        <td><strong><?= e($row['queue_number'] ?? '-'); ?></strong></td>
                                        <td><?= e($row['service_name'] ?? '-'); ?></td>
                                        <td><?= e(cancelled_queue_date($row['queue_date'] ?? null)); ?></td>
                                        <td>
                                            <span class="queue-status status-pill js-status status-cancelled">ยกเลิก</span>
                                        </td>
                                        <td class="js-called-count"><?= number_format((int)($row['called_count'] ?? 0)); ?> ครั้ง</td>
                                        <td>
                                            <span class="js-counter-name"><?= e($row['counter_name'] ?? '-'); ?></span>
                                        </td>
                                        <td><?= e(cancelled_queue_datetime($row['updated_at'] ?? $row['created_at'] ?? null)); ?></td>
                                        <td>
                                            <div class="queue-actions">
                                                <button
                                                    type="button"
                                                    class="queue-action-btn return-btn js-return-queue"
                                                    data-id="<?= e($row['id'] ?? 0); ?>"
                                                    data-queue-number="<?= e($row['queue_number'] ?? '-'); ?>"
                                                >
                                                    เรียกกลับเข้าคิว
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
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

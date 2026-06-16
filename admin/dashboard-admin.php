<?php
declare(strict_types=1);

session_start();

/*
|--------------------------------------------------------------------------
| Auth Check
|--------------------------------------------------------------------------
*/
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

/*
|--------------------------------------------------------------------------
| Require Files
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/../classes/Queue.php";

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/*
|--------------------------------------------------------------------------
| Status
|--------------------------------------------------------------------------
*/
$statusText = [
    'waiting'   => 'รอเรียกคิว',
    'calling'   => 'กำลังเรียก',
    'serving'   => 'กำลังให้บริการ',
    'completed' => 'เสร็จสิ้น',
    'cancelled' => 'ยกเลิก'
];

function statusLabel(string $status, array $statusText): string
{
    return $statusText[$status] ?? $status;
}

function statusClass(string $status): string
{
    return match ($status) {
        'waiting'   => 'status-waiting',
        'calling'   => 'status-calling',
        'serving'   => 'status-serving',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        default     => 'status-default'
    };
}

/*
|--------------------------------------------------------------------------
| Query Data
|--------------------------------------------------------------------------
*/
$queueClass = new Queue();

if (
    !method_exists($queueClass, 'getAdminQueues') ||
    !method_exists($queueClass, 'getAdminQueueSummary')
) {
    die("ยังไม่ได้เพิ่ม function getAdminQueues() หรือ getAdminQueueSummary() ใน classes/Queue.php");
}

$date = $_GET['date'] ?? '';
$status     = $_GET['status'] ?? '';
$service_id = $_GET['service_id'] ?? '';
$keyword    = trim($_GET['keyword'] ?? '');

if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date)) {
    $date = '';
}

if ($status !== '' && !array_key_exists((string)$status, $statusText)) {
    $status = '';
}

$service_id = $service_id !== '' ? (int)$service_id : '';
$services = $queueClass->getAllServices();
$queues = $queueClass->getAdminQueues([
    'date'       => $date,
    'status'     => $status,
    'service_id' => $service_id,
    'keyword'    => $keyword
]);

$summary = $queueClass->getAdminQueueSummary($date);

/*
|--------------------------------------------------------------------------
| Layout
|--------------------------------------------------------------------------
| ถ้า admin-layout.php มี navbar อยู่แล้ว ไม่ต้อง require navbar-admin.php ซ้ำ
|--------------------------------------------------------------------------
*/
require_once __DIR__ . '/../layout/admin-layout.php';
?>

<link rel="stylesheet" href="../assets/css/dashboard-admin.css">

<main class="page">
    <section class="dashboard">
        <div class="page-header">
            <div class="title-box">
                <div class="logo-mark">Q</div>
                <div>
                    <h1>Admin Dashboard</h1>
                    <p>รายการคิวทั้งหมดจากระบบ แยกตามบริการและสถานะ</p>
                </div>
            </div>
            <a href="admin.php" class="back-link">
                กลับหน้าเลือกบริการ
            </a>
        </div>
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">
                    <?= $date !== '' ? 'คิวทั้งหมดตามวันที่เลือก' : 'คิวทั้งหมด'; ?>
                </div>
                <div class="summary-value"><?= h($summary['total_queue'] ?? 0); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">รอเรียกคิว</div>
                <div class="summary-value"><?= h($summary['waiting_queue'] ?? 0); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">กำลังเรียก</div>
                <div class="summary-value"><?= h($summary['calling_queue'] ?? 0); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">กำลังให้บริการ</div>
                <div class="summary-value"><?= h($summary['serving_queue'] ?? 0); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">เสร็จสิ้น</div>
                <div class="summary-value"><?= h($summary['completed_queue'] ?? 0); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">ยกเลิก</div>
                <div class="summary-value"><?= h($summary['cancelled_queue'] ?? 0); ?></div>
            </div>
        </div>
        <div class="filter-panel">
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label>วันที่</label>
                    <input type="date" name="date" class="form-control" value="<?= h($date); ?>" >
                </div>
                <div class="form-group">
                    <label>สถานะ</label>
                    <select name="status" class="form-control">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($statusText as $key => $label): ?>
                            <option value="<?= h($key); ?>" <?= $status === $key ? 'selected' : ''; ?>>
                                <?= h($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>บริการ</label>
                    <select name="service_id" class="form-control">
                        <option value="">ทุกบริการ</option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?= h($service['id']); ?>"
                                <?= (string)$service_id === (string)$service['id'] ? 'selected' : ''; ?> >
                                <?= h($service['service_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>ค้นหา</label>
                    <input type="text" name="keyword" class="form-control" placeholder="เลขคิว / ชื่อ / Passport / บริการ" value="<?= h($keyword); ?>" >
                </div>

                <button type="submit" class="filter-btn">
                    ค้นหา
                </button>

            </form>
        </div>

        <div class="table-panel">
            <div class="table-header">
                <h2>รายการคิว</h2>
                <div class="table-count">
                    พบทั้งหมด <?= number_format(count($queues)); ?> รายการ
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>เลขคิว</th>
                            <th>ผู้รับบริการ</th>
                            <th>บริการ</th>
                            <th>สถานะ</th>
                            <th>จำนวนเรียก</th>
                            <th>วันที่คิว</th>
                            <th>เวลาสร้าง</th>
                            <th>อัปเดตล่าสุด</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($queues) > 0): ?>
                            <?php foreach ($queues as $row): ?>
                                <?php
                                    $rowStatus = (string)($row['status'] ?? '');

                                    $createdAt = !empty($row['created_at'])
                                        ? date('d/m/Y H:i', strtotime((string)$row['created_at']))
                                        : '-';

                                    $updatedAt = !empty($row['updated_at'])
                                        ? date('d/m/Y H:i', strtotime((string)$row['updated_at']))
                                        : '-';

                                    $queueDate = !empty($row['queue_date'])
                                        ? date('d/m/Y', strtotime((string)$row['queue_date']))
                                        : '-';
                                ?>

                                <tr data-row-id="<?= h($row['id']); ?>">
                                    <td>
                                        <div class="queue-no">
                                            <?= h($row['queue_number'] ?? '-'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="person-name">
                                            <?= h($row['fullname'] ?? '-'); ?>
                                        </div>
                                        <div class="passport">
                                            Passport: <?= h($row['passport_no'] ?? '-'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="service-name">
                                            <?= h($row['service_name'] ?? '-'); ?>
                                        </div>
                                        <span class="prefix">
                                            Prefix: <?= h($row['prefix'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-pill js-status <?= h(statusClass($rowStatus)); ?>">
                                            <?= h(statusLabel($rowStatus, $statusText)); ?>
                                        </span>
                                    </td>
                                     <td class="js-called-count">
                                        <?= h($row['called_count'] ?? 0); ?> ครั้ง
                                    </td>
                                    <td>
                                        <div class="date-text"><?= h($queueDate); ?></div>
                                    </td>
                                    <td>
                                        <div class="time-text"><?= h($createdAt); ?></div>
                                    </td>
                                    <td>
                                        <div class="time-text"><?= h($updatedAt); ?></div>
                                    </td>
                                    <td>
                                        <div class="queue-actions">
                                            <button type="button" class="queue-action-btn call-btn js-call-queue" data-id="<?= h($row['id']); ?>" data-queue-number="<?= h($row['queue_number']); ?>" 
                                                <?= in_array($row['status'], ['completed', 'cancelled'], true) ? 'disabled' : ''; ?> >
                                                เรียกคิว
                                            </button>

                                            <button type="button" class="queue-action-btn cancel-btn js-cancel-queue" data-id="<?= h($row['id']); ?>" data-queue-number="<?= h($row['queue_number']); ?>"
                                                <?= in_array($row['status'], ['completed', 'cancelled'], true) ? 'disabled' : ''; ?> >
                                                ยกเลิกคิว
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        ไม่พบข้อมูลคิวตามเงื่อนไขที่เลือก
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </section>
</main>

<script src="../assets/js/admin-queue-actions.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
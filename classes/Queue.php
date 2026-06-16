<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class Queue extends Database
{
    private const QUEUE_LIMIT_PER_CYCLE = 30;

    public function __construct()
    {
        parent::__construct();

        if (!isset($this->conn) || !$this->conn instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function getAllServices(): array
    {
        $stmt = $this->conn->prepare("
            SELECT id, service_name, prefix
            FROM services
            ORDER BY id ASC
        ");
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServiceById($service_id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT id, service_name, prefix
            FROM services
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([(int)$service_id]);

        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        return $service ?: null;
    }

    /*
     * ใช้สำหรับหน้า Stand-queue.php
     * กดบริการแล้วสร้างคิวทันที
     * ไม่เก็บ fullname / passport_no
     * จำกัดเลขคิว 30 ใบต่อรอบ:
     * A001 ... A030 แล้ววนกลับเป็น A001 รอบใหม่ โดยแยกด้วย cycle_no
     */
    public function createSimpleQueue(int $serviceId): array
    {
        if ($serviceId <= 0) {
            throw new RuntimeException('ไม่พบบริการที่เลือก');
        }

        $this->conn->beginTransaction();

        try {
            $service = $this->getServiceById($serviceId);

            if (!$service) {
                throw new RuntimeException('ไม่พบบริการนี้ในระบบ');
            }

            $prefix = strtoupper(trim((string)($service['prefix'] ?? '')));

            if ($prefix === '') {
                throw new RuntimeException('บริการนี้ยังไม่ได้กำหนด Prefix');
            }

            $queueData = $this->generateQueueNumberLimited(
                $serviceId,
                $prefix,
                self::QUEUE_LIMIT_PER_CYCLE
            );

            $queueNumber = (string)$queueData['queue_number'];
            $cycleNo = (int)$queueData['cycle_no'];

            $stmt = $this->conn->prepare("
                INSERT INTO queues
                (
                    service_id,
                    counter_id,
                    queue_number,
                    cycle_no,
                    queue_date,
                    priority_level,
                    status,
                    called_count,
                    created_at,
                    updated_at
                )
                VALUES
                (
                    :service_id,
                    NULL,
                    :queue_number,
                    :cycle_no,
                    CURDATE(),
                    0,
                    'waiting',
                    0,
                    NOW(),
                    NOW()
                )
            ");

            $stmt->execute([
                ':service_id' => $serviceId,
                ':queue_number' => $queueNumber,
                ':cycle_no' => $cycleNo,
            ]);

            $queueId = (int)$this->conn->lastInsertId();

            $this->conn->commit();

            $queue = $this->getQueueById($queueId);

            if (!$queue) {
                throw new RuntimeException('สร้างคิวสำเร็จ แต่โหลดข้อมูลคิวไม่สำเร็จ');
            }

            return $queue;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    /*
     * ถ้าโค้ดเก่ายังเรียก createQueue()
     * ให้โยนไปใช้ createSimpleQueue() แทน
     */
    public function createQueue($service_id, $fullname = null, $passport_no = null): array
    {
        return $this->createSimpleQueue((int)$service_id);
    }

    private function generateQueueNumberLimited(
        int $serviceId,
        string $prefix,
        int $limit = self::QUEUE_LIMIT_PER_CYCLE
    ): array {
        $prefix = strtoupper(trim($prefix));

        if ($prefix === '') {
            throw new RuntimeException('ไม่พบ Prefix สำหรับออกเลขคิว');
        }

        if ($limit <= 0) {
            $limit = self::QUEUE_LIMIT_PER_CYCLE;
        }

        $stmt = $this->conn->prepare("
            SELECT
                queue_number,
                cycle_no
            FROM queues
            WHERE service_id = :service_id
              AND queue_date = CURDATE()
              AND queue_number LIKE :prefix_like
            ORDER BY cycle_no DESC, id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            ':service_id' => $serviceId,
            ':prefix_like' => $prefix . '%',
        ]);

        $last = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$last) {
            return [
                'queue_number' => $prefix . '001',
                'cycle_no' => 1,
            ];
        }

        $lastQueueNumber = (string)($last['queue_number'] ?? '');
        $lastCycleNo = (int)($last['cycle_no'] ?? 1);

        $numberPart = preg_replace(
            '/^' . preg_quote($prefix, '/') . '/',
            '',
            $lastQueueNumber
        );

        $lastNumber = (int)$numberPart;

        if ($lastNumber >= $limit) {
            $nextNumber = 1;
            $nextCycleNo = $lastCycleNo + 1;
        } else {
            $nextNumber = $lastNumber + 1;
            $nextCycleNo = $lastCycleNo;
        }

        return [
            'queue_number' => $prefix . str_pad((string)$nextNumber, 3, '0', STR_PAD_LEFT),
            'cycle_no' => $nextCycleNo,
        ];
    }

    public function getQueueById($queue_id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                q.id,
                q.service_id,
                q.counter_id,
                q.queue_number,
                q.cycle_no,
                q.queue_date,
                q.priority_level,
                q.status,
                q.called_count,
                q.created_at,
                q.updated_at,
                s.service_name,
                s.prefix,
                c.counter_name,
                c.room_id,
                c.counter_no,
                r.room_name
            FROM queues q
            LEFT JOIN services s ON s.id = q.service_id
            LEFT JOIN counters c ON c.id = q.counter_id
            LEFT JOIN rooms r ON r.id = c.room_id
            WHERE q.id = ?
            LIMIT 1
        ");

        $stmt->execute([(int)$queue_id]);

        $queue = $stmt->fetch(PDO::FETCH_ASSOC);

        return $queue ?: null;
    }

    public function getAdminQueues(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['date'])) {
            $where[] = "q.queue_date = :queue_date";
            $params[':queue_date'] = $filters['date'];
        }

        if (!empty($filters['status'])) {
            $where[] = "q.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['service_id'])) {
            $where[] = "q.service_id = :service_id";
            $params[':service_id'] = (int)$filters['service_id'];
        }

        if (!empty($filters['keyword'])) {
            $where[] = "(
                q.queue_number LIKE :keyword
                OR s.service_name LIKE :keyword
                OR s.prefix LIKE :keyword
                OR c.counter_name LIKE :keyword
                OR r.room_name LIKE :keyword
            )";
            $params[':keyword'] = '%' . $filters['keyword'] . '%';
        }

        $whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

        $stmt = $this->conn->prepare("
            SELECT
                q.id,
                q.service_id,
                q.counter_id,
                q.queue_number,
                q.cycle_no,
                q.queue_date,
                q.priority_level,
                q.status,
                q.called_count,
                q.created_at,
                q.updated_at,
                s.service_name,
                s.prefix,
                c.counter_name,
                c.room_id,
                c.counter_no,
                r.room_name
            FROM queues q
            LEFT JOIN services s ON s.id = q.service_id
            LEFT JOIN counters c ON c.id = q.counter_id
            LEFT JOIN rooms r ON r.id = c.room_id
            {$whereSql}
            ORDER BY q.created_at DESC, q.id DESC
        ");

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAdminQueueSummary(string $date = ''): array
    {
        $whereSql = '';
        $params = [];

        if ($date !== '') {
            $whereSql = "WHERE queue_date = :queue_date";
            $params[':queue_date'] = $date;
        }

        $stmt = $this->conn->prepare("
            SELECT
                COUNT(*) AS total_queue,
                COALESCE(SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END), 0) AS waiting_queue,
                COALESCE(SUM(CASE WHEN status = 'calling' THEN 1 ELSE 0 END), 0) AS calling_queue,
                COALESCE(SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END), 0) AS serving_queue,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_queue,
                COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_queue
            FROM queues
            {$whereSql}
        ");

        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_queue' => (int)($row['total_queue'] ?? 0),
            'waiting_queue' => (int)($row['waiting_queue'] ?? 0),
            'calling_queue' => (int)($row['calling_queue'] ?? 0),
            'serving_queue' => (int)($row['serving_queue'] ?? 0),
            'completed_queue' => (int)($row['completed_queue'] ?? 0),
            'cancelled_queue' => (int)($row['cancelled_queue'] ?? 0),
        ];
    }

    /*
     * เรียกคิว พร้อมระบุช่องบริการ
     */
public function callQueue(int $queue_id, int $counter_id = 0): array
{
    if ($queue_id <= 0) {
        throw new RuntimeException('ไม่พบคิวที่เลือก');
    }

    if ($counter_id <= 0) {
        throw new RuntimeException('กรุณาเลือกช่องบริการก่อนเรียกคิว');
    }

    $this->conn->beginTransaction();

    try {
        $stmt = $this->conn->prepare("
            SELECT
                id,
                service_id,
                status
            FROM queues
            WHERE id = :queue_id
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            ':queue_id' => $queue_id,
        ]);

        $queue = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$queue) {
            throw new RuntimeException('ไม่พบข้อมูลคิว');
        }

        if (in_array((string)$queue['status'], ['completed', 'cancelled'], true)) {
            throw new RuntimeException('คิวนี้จบรายการแล้ว ไม่สามารถเรียกซ้ำได้');
        }

        $stmt = $this->conn->prepare("
            SELECT
                id,
                counter_name,
                room_id,
                counter_no,
                service_id,
                counter_status
            FROM counters
            WHERE id = :counter_id
              AND counter_status = 'open'
              AND (
                    service_id = :service_id
                    OR service_id IS NULL
              )
            LIMIT 1
        ");

        $stmt->execute([
            ':counter_id' => $counter_id,
            ':service_id' => (int)$queue['service_id'],
        ]);

        $counter = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$counter) {
            throw new RuntimeException('ช่องบริการนี้ไม่ตรงกับประเภทบริการ หรือไม่ได้เปิดใช้งาน');
        }

        /*
         * สำคัญ:
         * เคลียร์คิวเก่าที่กำลังแสดงอยู่ในช่องบริการเดียวกัน
         * เพื่อให้หน้า queue-display.php แสดงเฉพาะคิวล่าสุด
         */
        $stmt = $this->conn->prepare("
            UPDATE queues
            SET
                status = 'completed',
                updated_at = NOW()
            WHERE queue_date = CURDATE()
              AND counter_id = :counter_id
              AND id <> :queue_id
              AND status IN ('calling', 'serving')
        ");

        $stmt->execute([
            ':counter_id' => $counter_id,
            ':queue_id' => $queue_id,
        ]);

        /*
         * เรียกคิวใหม่
         */
        $stmt = $this->conn->prepare("
            UPDATE queues
            SET
                status = 'calling',
                counter_id = :counter_id,
                called_count = called_count + 1,
                updated_at = NOW()
            WHERE id = :queue_id
              AND status NOT IN ('completed', 'cancelled')
        ");

        $stmt->execute([
            ':counter_id' => $counter_id,
            ':queue_id' => $queue_id,
        ]);

        $stmt = $this->conn->prepare("
            SELECT
                q.id,
                q.service_id,
                q.counter_id,
                q.queue_number,
                q.cycle_no,
                q.queue_date,
                q.priority_level,
                q.status,
                q.called_count,
                q.created_at,
                q.updated_at,
                s.service_name,
                s.prefix,
                c.counter_name,
                c.room_id,
                c.counter_no,
                r.room_name
            FROM queues q
            LEFT JOIN services s ON s.id = q.service_id
            LEFT JOIN counters c ON c.id = q.counter_id
            LEFT JOIN rooms r ON r.id = c.room_id
            WHERE q.id = :queue_id
            LIMIT 1
        ");

        $stmt->execute([
            ':queue_id' => $queue_id,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException('ไม่พบข้อมูลคิวหลังเรียก');
        }

        $this->conn->commit();

        return $row;

    } catch (Throwable $e) {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}

    /*
     * ยกเลิกคิว:
     * 1) Lock คิวเก่า
     * 2) สำรองข้อมูลลง queue_cancel_backups
     * 3) เปลี่ยนสถานะเป็น cancelled
     */
    public function cancelQueue(int $queue_id): array
    {
        if ($queue_id <= 0) {
            throw new RuntimeException('ไม่พบรหัสคิว');
        }

        $this->conn->beginTransaction();

        try {
            $stmt = $this->conn->prepare("
                SELECT
                    id,
                    service_id,
                    counter_id,
                    queue_number,
                    cycle_no,
                    queue_date,
                    status,
                    called_count
                FROM queues
                WHERE id = :queue_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $oldQueue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldQueue) {
                throw new RuntimeException('ไม่พบข้อมูลคิว');
            }

            if ((string)$oldQueue['status'] === 'cancelled') {
                throw new RuntimeException('คิวนี้ถูกยกเลิกไปแล้ว');
            }

            if ((string)$oldQueue['status'] === 'completed') {
                throw new RuntimeException('คิวนี้จบงานแล้ว ไม่สามารถยกเลิกได้');
            }

            $stmt = $this->conn->prepare("
                INSERT INTO queue_cancel_backups
                (
                    queue_id,
                    service_id,
                    counter_id,
                    queue_number,
                    cycle_no,
                    queue_date,
                    old_status,
                    called_count,
                    cancelled_by,
                    cancelled_at,
                    note
                )
                VALUES
                (
                    :queue_id,
                    :service_id,
                    :counter_id,
                    :queue_number,
                    :cycle_no,
                    :queue_date,
                    :old_status,
                    :called_count,
                    :cancelled_by,
                    NOW(),
                    :note
                )
            ");

            $stmt->execute([
                ':queue_id' => (int)$oldQueue['id'],
                ':service_id' => (int)$oldQueue['service_id'],
                ':counter_id' => $oldQueue['counter_id'] !== null ? (int)$oldQueue['counter_id'] : null,
                ':queue_number' => (string)$oldQueue['queue_number'],
                ':cycle_no' => (int)($oldQueue['cycle_no'] ?? 1),
                ':queue_date' => (string)$oldQueue['queue_date'],
                ':old_status' => (string)$oldQueue['status'],
                ':called_count' => (int)$oldQueue['called_count'],
                ':cancelled_by' => $this->currentStaffId(),
                ':note' => 'สำรองข้อมูลก่อนยกเลิกคิว',
            ]);

            $stmt = $this->conn->prepare("
                UPDATE queues
                SET
                    status = 'cancelled',
                    updated_at = NOW()
                WHERE id = :queue_id
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $queue = $this->getQueueById($queue_id);

            if (!$queue) {
                throw new RuntimeException('ยกเลิกคิวสำเร็จ แต่โหลดข้อมูลคิวไม่สำเร็จ');
            }

            $this->conn->commit();

            return $queue;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    public function restoreCancelledQueue(int $queue_id): array
    {
        if ($queue_id <= 0) {
            throw new RuntimeException('ไม่พบรหัสคิว');
        }

        $this->conn->beginTransaction();

        try {
            $stmt = $this->conn->prepare("
                SELECT id, status
                FROM queues
                WHERE id = :queue_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $queue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$queue) {
                throw new RuntimeException('ไม่พบข้อมูลคิว');
            }

            if ((string)$queue['status'] !== 'cancelled') {
                throw new RuntimeException('เรียกกลับได้เฉพาะคิวที่ถูกยกเลิกเท่านั้น');
            }

            $stmt = $this->conn->prepare("
                UPDATE queues
                SET
                    status = 'waiting',
                    counter_id = NULL,
                    updated_at = NOW()
                WHERE id = :queue_id
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $row = $this->getQueueById($queue_id);

            if (!$row) {
                throw new RuntimeException('เรียกคืนคิวสำเร็จ แต่โหลดข้อมูลคิวไม่สำเร็จ');
            }

            $this->conn->commit();

            return $row;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    public function completeQueue(int $queue_id): array
    {
        if ($queue_id <= 0) {
            throw new RuntimeException('ไม่พบรหัสคิว');
        }

        $this->conn->beginTransaction();

        try {
            $stmt = $this->conn->prepare("
                SELECT id, status
                FROM queues
                WHERE id = :queue_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $queue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$queue) {
                throw new RuntimeException('ไม่พบข้อมูลคิว');
            }

            if (in_array((string)$queue['status'], ['completed', 'cancelled'], true)) {
                throw new RuntimeException('คิวนี้จบรายการแล้ว');
            }

            if (!in_array((string)$queue['status'], ['calling', 'serving'], true)) {
                throw new RuntimeException('ต้องเรียกคิวก่อน ถึงจะจบงานได้');
            }

            $stmt = $this->conn->prepare("
                UPDATE queues
                SET
                    status = 'completed',
                    updated_at = NOW()
                WHERE id = :queue_id
            ");

            $stmt->execute([
                ':queue_id' => $queue_id,
            ]);

            $row = $this->getQueueById($queue_id);

            if (!$row) {
                throw new RuntimeException('จบงานสำเร็จ แต่โหลดข้อมูลคิวไม่สำเร็จ');
            }

            $this->conn->commit();

            return $row;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    private function currentStaffId(): ?int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (!isset($_SESSION['staff_id'])) {
            return null;
        }

        $staffId = (int)$_SESSION['staff_id'];

        return $staffId > 0 ? $staffId : null;
    }
    public function resetAllQueues(): array
    {
        /*
         * ใช้ connection หลักของ class นี้โดยตรง
         * ไม่อ้าง $this->pdo / $this->db เพื่อเลี่ยง error จาก Intelephense/IDE
         */
        $pdo = $this->conn;

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO');
        }

        $tableExists = static function (PDO $pdo, string $table): bool {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :table_name
            ");
            $stmt->execute([
                ':table_name' => $table,
            ]);

            return (int)$stmt->fetchColumn() > 0;
        };

        if (!$tableExists($pdo, 'queues')) {
            throw new RuntimeException('ไม่พบตาราง queues');
        }

        $deletedQueues = 0;
        $deletedChildren = [];
        $childTables = [];

        try {
            $pdo->beginTransaction();

            /*
             * หา table ลูกที่มี FK อ้างอิงมาที่ queues
             * แล้วลบ table ลูกก่อน เพื่อกัน Foreign key error
             */
            $childStmt = $pdo->prepare("
                SELECT DISTINCT TABLE_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
                  AND REFERENCED_TABLE_NAME = 'queues'
                  AND TABLE_NAME <> 'queues'
            ");
            $childStmt->execute();

            $childTables = $childStmt->fetchAll(PDO::FETCH_COLUMN);
            $childTables = is_array($childTables) ? $childTables : [];

            foreach ($childTables as $childTable) {
                $childTable = (string)$childTable;

                if ($childTable === '' || !$tableExists($pdo, $childTable)) {
                    continue;
                }

                $safeTable = '`' . str_replace('`', '``', $childTable) . '`';
                $deletedChildren[$childTable] = (int)$pdo->exec("DELETE FROM {$safeTable}");
            }

            $deletedQueues = (int)$pdo->exec("DELETE FROM `queues`");

            $pdo->commit();

            /*
             * รีเซ็ตเลข AUTO_INCREMENT หลังลบข้อมูลสำเร็จ
             */
            $pdo->exec("ALTER TABLE `queues` AUTO_INCREMENT = 1");

            foreach ($childTables as $childTable) {
                $childTable = (string)$childTable;

                if ($childTable === '' || !$tableExists($pdo, $childTable)) {
                    continue;
                }

                $safeTable = '`' . str_replace('`', '``', $childTable) . '`';

                try {
                    $pdo->exec("ALTER TABLE {$safeTable} AUTO_INCREMENT = 1");
                } catch (Throwable $e) {
                    /*
                     * บางตารางอาจไม่มี AUTO_INCREMENT
                     * ให้ข้ามไป ไม่ถือว่า reset queue ล้มเหลว
                     */
                }
            }

            return [
                'deleted_queues' => $deletedQueues,
                'deleted_children' => $deletedChildren,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw new RuntimeException('รีเซ็ตคิวไม่สำเร็จ: ' . $e->getMessage(), 0, $e);
        }
    }
}

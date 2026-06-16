<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class ServiceDashboard extends Database
{
    private array $queueTableCandidates = [
        'queues',
        'queue',
        'queue_list',
        'queue_items',
        'queue_tickets',
    ];

    public function __construct()
    {
        parent::__construct();

        if (!isset($this->conn) || !$this->conn instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO จาก config/config.php');
        }
    }

    public function getData(): array
    {
        if (!$this->tableExists('services')) {
            throw new RuntimeException('ไม่พบตาราง services');
        }

        $serviceCols = $this->tableColumns('services');

        $serviceIdCol = $this->pickColumn($serviceCols, ['id', 'service_id']);
        $serviceNameCol = $this->pickColumn($serviceCols, ['service_name', 'name', 'title']);
        $serviceTypeCol = $this->pickColumn($serviceCols, ['service_type', 'type', 'category_name', 'category', 'group_name']);
        $serviceCodeCol = $this->pickColumn($serviceCols, ['prefix', 'service_code', 'code']);
        $serviceDescCol = $this->pickColumn($serviceCols, ['description', 'detail', 'details']);
        $serviceActiveCol = $this->pickColumn($serviceCols, ['is_active', 'active', 'status']);

        if (!$serviceIdCol || !$serviceNameCol) {
            throw new RuntimeException('ตาราง services ต้องมี id/service_id และ service_name/name');
        }

        $services = $this->getServices(
            $serviceIdCol,
            $serviceNameCol,
            $serviceTypeCol,
            $serviceCodeCol,
            $serviceDescCol,
            $serviceActiveCol
        );

        $queueMeta = $this->detectQueueTable();

        if ($queueMeta) {
            $services = $this->mergeQueueCounts($services, $queueMeta);
        } else {
            foreach ($services as &$service) {
                $service['queue_total'] = 0;
                $service['queue_today'] = 0;
                $service['queue_waiting'] = 0;
            }
            unset($service);
        }

        $result = $this->groupByType($services);
        $result['queue_table'] = $queueMeta['table'] ?? null;

        return $result;
    }

    private function getServices(
        string $idCol,
        string $nameCol,
        ?string $typeCol,
        ?string $codeCol,
        ?string $descCol,
        ?string $activeCol
    ): array {
        $id = $this->q($idCol);
        $name = $this->q($nameCol);

        $typeSql = $typeCol
            ? "COALESCE(NULLIF(TRIM(s." . $this->q($typeCol) . "), ''), 'บริการทั่วไป') AS service_type"
            : "'บริการทั่วไป' AS service_type";

        $codeSql = $codeCol
            ? "s." . $this->q($codeCol) . " AS service_code"
            : "NULL AS service_code";

        $descSql = $descCol
            ? "s." . $this->q($descCol) . " AS service_desc"
            : "NULL AS service_desc";

        $where = "WHERE 1=1";

        if ($activeCol) {
            $active = $this->q($activeCol);

            if (in_array($activeCol, ['is_active', 'active'], true)) {
                $where .= " AND COALESCE(s.$active, 1) = 1";
            }

            if ($activeCol === 'status') {
                $where .= " AND COALESCE(s.$active, 'active') NOT IN (
                    'inactive',
                    'disabled',
                    'delete',
                    'deleted',
                    'ปิดใช้งาน'
                )";
            }
        }

        $sql = "
            SELECT
                s.$id AS service_id,
                s.$name AS service_name,
                $typeSql,
                $codeSql,
                $descSql
            FROM services s
            $where
            ORDER BY service_type ASC, s.$name ASC
        ";

        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function detectQueueTable(): ?array
    {
        foreach ($this->queueTableCandidates as $table) {
            if (!$this->tableExists($table)) {
                continue;
            }

            $cols = $this->tableColumns($table);

            $serviceCol = $this->pickColumn($cols, [
                'service_id',
                'service_type_id',
                'service',
                'service_name',
            ]);

            if (!$serviceCol) {
                continue;
            }

            return [
                'table' => $table,
                'service_col' => $serviceCol,
                'status_col' => $this->pickColumn($cols, ['status', 'queue_status']),
                'created_col' => $this->pickColumn($cols, ['queue_date', 'created_at', 'created_date', 'date']),
            ];
        }

        return null;
    }

    private function mergeQueueCounts(array $services, array $queueMeta): array
    {
        $table = $this->q($queueMeta['table']);
        $serviceCol = $this->q($queueMeta['service_col']);

        $createdCol = $queueMeta['created_col']
            ? $this->q($queueMeta['created_col'])
            : null;

        $statusCol = $queueMeta['status_col']
            ? $this->q($queueMeta['status_col'])
            : null;

        $todaySql = $createdCol
            ? "SUM(CASE WHEN DATE(q.$createdCol) = CURDATE() THEN 1 ELSE 0 END) AS queue_today"
            : "0 AS queue_today";

        $params = [];

        if ($statusCol) {
            $waitingStatuses = [
                'waiting',
                'WAITING',
                'pending',
                'PENDING',
                'รอเรียก',
                'รอดำเนินการ',
            ];

            $placeholders = implode(',', array_fill(0, count($waitingStatuses), '?'));

            $waitingSql = "
                SUM(
                    CASE
                        WHEN q.$statusCol IN ($placeholders)
                        THEN 1 ELSE 0
                    END
                ) AS queue_waiting
            ";

            $params = $waitingStatuses;
        } else {
            $waitingSql = "0 AS queue_waiting";
        }

        $sql = "
            SELECT
                q.$serviceCol AS service_key,
                COUNT(*) AS queue_total,
                $todaySql,
                $waitingSql
            FROM $table q
            GROUP BY q.$serviceCol
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        $countMap = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string)$row['service_key'];

            $countMap[$key] = [
                'queue_total' => (int)($row['queue_total'] ?? 0),
                'queue_today' => (int)($row['queue_today'] ?? 0),
                'queue_waiting' => (int)($row['queue_waiting'] ?? 0),
            ];
        }

        $matchByName = in_array($queueMeta['service_col'], ['service', 'service_name'], true);

        foreach ($services as &$service) {
            $key = $matchByName
                ? (string)$service['service_name']
                : (string)$service['service_id'];

            $counts = $countMap[$key] ?? [
                'queue_total' => 0,
                'queue_today' => 0,
                'queue_waiting' => 0,
            ];

            $service['queue_total'] = $counts['queue_total'];
            $service['queue_today'] = $counts['queue_today'];
            $service['queue_waiting'] = $counts['queue_waiting'];
        }

        unset($service);

        return $services;
    }

    private function groupByType(array $services): array
    {
        $groups = [];

        $summary = [
            'service_count' => 0,
            'queue_total' => 0,
            'queue_today' => 0,
            'queue_waiting' => 0,
        ];

        foreach ($services as $service) {
            $type = trim((string)($service['service_type'] ?? ''));

            if ($type === '') {
                $type = 'บริการทั่วไป';
            }

            $service['queue_total'] = (int)($service['queue_total'] ?? 0);
            $service['queue_today'] = (int)($service['queue_today'] ?? 0);
            $service['queue_waiting'] = (int)($service['queue_waiting'] ?? 0);

            $groups[$type][] = $service;

            $summary['service_count']++;
            $summary['queue_total'] += $service['queue_total'];
            $summary['queue_today'] += $service['queue_today'];
            $summary['queue_waiting'] += $service['queue_waiting'];
        }

        return [
            'summary' => $summary,
            'groups' => $groups,
        ];
    }

    private function tableExists(string $table): bool{
            $sql = "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':table' => $table
            ]);

            return (int)$stmt->fetchColumn() > 0;
        }

        private function tableColumns(string $table): array {
            $sql = " SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table ORDER BY ORDINAL_POSITION ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':table' => $table
            ]);

            $columns = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $columns[] = (string)$row['COLUMN_NAME'];
            }

            return $columns;
        }

    private function pickColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function q(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
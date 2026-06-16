<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';

final class ServiceDashboardModel extends Database
{
    private PDO $pdo;

    private array $queueTableCandidates = [
        'queues',
        'queue',
        'queue_list',
        'queue_items',
        'queue_tickets',
    ];

    public function __construct(){

        parent::__construct();
        if (!isset($this->conn) || !$this->conn instanceof PDO) {
            throw new RuntimeException('ไม่พบการเชื่อมต่อฐานข้อมูล PDO จาก config/config.php');
        }
        $this->pdo = $this->conn;
    }

    public function getDashboardData(): array
    {
        if (!$this->tableExists('services')) {
            throw new RuntimeException('ไม่พบตาราง services');
        }

        $serviceCols = $this->tableColumns('services');

        $serviceIdCol = $this->pickColumn($serviceCols, ['id', 'service_id']);
        $serviceNameCol = $this->pickColumn($serviceCols, ['service_name', 'name', 'title']);
        $serviceTypeCol = $this->pickColumn($serviceCols, ['service_type', 'type', 'category_name', 'category', 'group_name']);
        $serviceCodeCol = $this->pickColumn($serviceCols, ['service_code', 'code']);
        $serviceDescCol = $this->pickColumn($serviceCols, ['description', 'detail', 'details']);
        $serviceActiveCol = $this->pickColumn($serviceCols, ['is_active', 'active', 'status']);

        if (!$serviceIdCol || !$serviceNameCol) {
            throw new RuntimeException('ตาราง services ต้องมีคอลัมน์ id/service_id และ name/service_name');
        }

        $services = $this->fetchServices(
            $serviceIdCol,
            $serviceNameCol,
            $serviceTypeCol,
            $serviceCodeCol,
            $serviceDescCol,
            $serviceActiveCol
        );

        $queueMeta = $this->detectQueueTable();

        if ($queueMeta !== null && !empty($services)) {
            $services = $this->attachQueueCounts($services, $queueMeta);
        } else {
            foreach ($services as &$service) {
                $service['queue_total'] = 0;
                $service['queue_today'] = 0;
                $service['queue_waiting'] = 0;
            }
            unset($service);
        }

        return $this->groupServices($services, $queueMeta['table'] ?? null);
    }

    private function fetchServices(
        string $idCol,
        string $nameCol,
        ?string $typeCol,
        ?string $codeCol,
        ?string $descCol,
        ?string $activeCol
    ): array {
        $id = $this->q($idCol);
        $name = $this->q($nameCol);

        $typeSelect = $typeCol
            ? "COALESCE(NULLIF(TRIM(s." . $this->q($typeCol) . "), ''), 'บริการทั่วไป') AS service_type"
            : "'บริการทั่วไป' AS service_type";

        $codeSelect = $codeCol
            ? "s." . $this->q($codeCol) . " AS service_code"
            : "NULL AS service_code";

        $descSelect = $descCol
            ? "s." . $this->q($descCol) . " AS service_desc"
            : "NULL AS service_desc";

        $where = "WHERE 1=1";

        if ($activeCol) {
            $active = $this->q($activeCol);

            if (in_array($activeCol, ['is_active', 'active'], true)) {
                $where .= " AND COALESCE(s.$active, 1) = 1";
            }

            if ($activeCol === 'status') {
                $where .= " AND COALESCE(s.$active, 'active') NOT IN ('inactive', 'disabled', 'delete', 'deleted', 'ปิดใช้งาน')";
            }
        }

        $sql = "
            SELECT
                s.$id AS service_id,
                s.$name AS service_name,
                $typeSelect,
                $codeSelect,
                $descSelect
            FROM services s
            $where
            ORDER BY service_type ASC, s.$name ASC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    private function detectQueueTable(): ?array
    {
        foreach ($this->queueTableCandidates as $table) {
            if (!$this->tableExists($table)) {
                continue;
            }

            $cols = $this->tableColumns($table);

            $idCol = $this->pickColumn($cols, ['id', 'queue_id']);
            $serviceCol = $this->pickColumn($cols, ['service_id', 'service', 'service_type_id']);
            $statusCol = $this->pickColumn($cols, ['status', 'queue_status']);
            $createdCol = $this->pickColumn($cols, ['created_at', 'queue_date', 'created_date', 'date']);

            if ($serviceCol) {
                return [
                    'table' => $table,
                    'id_col' => $idCol,
                    'service_col' => $serviceCol,
                    'status_col' => $statusCol,
                    'created_col' => $createdCol,
                ];
            }
        }

        return null;
    }

    private function attachQueueCounts(array $services, array $queueMeta): array
    {
        $serviceIds = array_column($services, 'service_id');

        if (empty($serviceIds)) {
            return $services;
        }

        $table = $this->q($queueMeta['table']);
        $serviceCol = $this->q($queueMeta['service_col']);
        $statusCol = $queueMeta['status_col'] ? $this->q($queueMeta['status_col']) : null;
        $createdCol = $queueMeta['created_col'] ? $this->q($queueMeta['created_col']) : null;

        $servicePlaceholders = implode(',', array_fill(0, count($serviceIds), '?'));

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

            $statusPlaceholders = implode(',', array_fill(0, count($waitingStatuses), '?'));

            $waitingSql = "
                SUM(
                    CASE 
                        WHEN q.$statusCol IN ($statusPlaceholders)
                        THEN 1 ELSE 0
                    END
                ) AS queue_waiting
            ";

            $params = array_merge($params, $waitingStatuses);
        } else {
            $waitingSql = "0 AS queue_waiting";
        }

        $sql = "
            SELECT
                q.$serviceCol AS service_id,
                COUNT(*) AS queue_total,
                $todaySql,
                $waitingSql
            FROM $table q
            WHERE q.$serviceCol IN ($servicePlaceholders)
            GROUP BY q.$serviceCol
        ";

        $stmt = $this->pdo->prepare($sql);
        $params = array_merge($params, $serviceIds);
        $stmt->execute($params);

        $countMap = [];

        foreach ($stmt->fetchAll() as $row) {
            $countMap[(string)$row['service_id']] = [
                'queue_total' => (int)$row['queue_total'],
                'queue_today' => (int)$row['queue_today'],
                'queue_waiting' => (int)$row['queue_waiting'],
            ];
        }

        foreach ($services as &$service) {
            $id = (string)$service['service_id'];
            $counts = $countMap[$id] ?? [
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

    private function groupServices(array $services, ?string $queueTable): array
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
            'queue_table' => $queueTable,
        ];
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->query("SHOW TABLES LIKE " . $this->pdo->quote($table));
        return (bool)$stmt->fetchColumn();
    }

    private function tableColumns(string $table): array
    {
        $stmt = $this->pdo->query("DESCRIBE " . $this->q($table));
        return array_map(
            static fn(array $row): string => (string)$row['Field'],
            $stmt->fetchAll()
        );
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
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../classes/ServiceDashboard.php';

final class AdminWelcomeController
{
    public function handle(): array
    {
        $this->requireAdmin();

        $staffPage = $this->getStaffPage();
        $allowedServiceIds = $this->getAllowedServiceIds($staffPage);

        $data = [
            'username' => $_SESSION['username'] ?? 'ผู้ดูแลระบบ',
            'staff_page' => $staffPage,
            'allowed_service_ids' => $allowedServiceIds,
            'summary' => [
                'service_count' => 0,
                'queue_total' => 0,
                'queue_today' => 0,
                'queue_waiting' => 0,
            ],
            'groups' => [],
            'queue_table' => null,
            'error' => null,
        ];

        try {
            $model = new ServiceDashboard();
            $dashboard = $model->getData();

            $groups = $dashboard['groups'] ?? [];
            $queueTable = $dashboard['queue_table'] ?? null;

            $filteredGroups = $this->filterGroupsByServiceIds($groups, $allowedServiceIds);
            $filteredQueueTable = $this->filterQueueTableByServiceIds($queueTable, $allowedServiceIds);

            $data['groups'] = $filteredGroups;
            $data['queue_table'] = $filteredQueueTable;

            $data['summary'] = $dashboard['summary'] ?? $data['summary'];
            $data['summary']['service_count'] = $this->countServicesFromGroups($filteredGroups);

        } catch (Throwable $e) {
            $data['error'] = $e->getMessage();
        }

        return $data;
    }

    private function requireAdmin(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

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
    }

    private function getStaffPage(): int
    {
        $staffPage = (int)($_SESSION['staff_page'] ?? 1);

        if ($staffPage <= 0) {
            return 1;
        }

        return $staffPage;
    }

    private function getAllowedServiceIds(int $staffPage): array
    {
        return match ($staffPage) {
            1 => [1, 2],
            2 => [3, 4, 5],
            default => [1, 2],
        };
    }

    private function filterGroupsByServiceIds(array $groups, array $allowedServiceIds): array
    {
        $allowedMap = array_flip(array_map('intval', $allowedServiceIds));
        $filteredGroups = [];

        foreach ($groups as $group) {
            if (!is_array($group)) {
                continue;
            }

            /*
             * กรณีที่ groups เป็นรายการ service ตรง ๆ
             * เช่น $group['service_id'] หรือ $group['id']
             */
            $serviceId = $this->extractServiceId($group);

            if ($serviceId !== null) {
                if (isset($allowedMap[$serviceId])) {
                    $filteredGroups[] = $group;
                }

                continue;
            }

            /*
             * กรณีที่ groups มี services ซ้อนอยู่ข้างใน
             * เช่น $group['services'] = [...]
             */
            if (isset($group['services']) && is_array($group['services'])) {
                $services = [];

                foreach ($group['services'] as $service) {
                    if (!is_array($service)) {
                        continue;
                    }

                    $nestedServiceId = $this->extractServiceId($service);

                    if ($nestedServiceId !== null && isset($allowedMap[$nestedServiceId])) {
                        $services[] = $service;
                    }
                }

                if (!empty($services)) {
                    $group['services'] = $services;
                    $filteredGroups[] = $group;
                }

                continue;
            }

            /*
             * กรณีโครงสร้างไม่ตรง ให้เก็บไว้ก่อนเพื่อไม่ให้หน้าแตก
             */
            $filteredGroups[] = $group;
        }

        return $filteredGroups;
    }

    private function filterQueueTableByServiceIds($queueTable, array $allowedServiceIds)
    {
        if (!is_array($queueTable)) {
            return $queueTable;
        }

        $allowedMap = array_flip(array_map('intval', $allowedServiceIds));

        /*
         * กรณี queue_table เป็น array ของรายการคิว
         */
        if (array_is_list($queueTable)) {
            return array_values(array_filter($queueTable, function ($row) use ($allowedMap): bool {
                if (!is_array($row)) {
                    return false;
                }

                $serviceId = $this->extractServiceId($row);

                return $serviceId !== null && isset($allowedMap[$serviceId]);
            }));
        }

        /*
         * กรณี queue_table มี rows ข้างใน
         */
        if (isset($queueTable['rows']) && is_array($queueTable['rows'])) {
            $queueTable['rows'] = array_values(array_filter($queueTable['rows'], function ($row) use ($allowedMap): bool {
                if (!is_array($row)) {
                    return false;
                }

                $serviceId = $this->extractServiceId($row);

                return $serviceId !== null && isset($allowedMap[$serviceId]);
            }));
        }

        return $queueTable;
    }

    private function extractServiceId(array $row): ?int
    {
        if (isset($row['service_id'])) {
            return (int)$row['service_id'];
        }

        if (isset($row['id'])) {
            return (int)$row['id'];
        }

        return null;
    }

    private function countServicesFromGroups(array $groups): int
    {
        $serviceIds = [];

        foreach ($groups as $group) {
            if (!is_array($group)) {
                continue;
            }

            $serviceId = $this->extractServiceId($group);

            if ($serviceId !== null) {
                $serviceIds[$serviceId] = true;
                continue;
            }

            if (isset($group['services']) && is_array($group['services'])) {
                foreach ($group['services'] as $service) {
                    if (!is_array($service)) {
                        continue;
                    }

                    $nestedServiceId = $this->extractServiceId($service);

                    if ($nestedServiceId !== null) {
                        $serviceIds[$nestedServiceId] = true;
                    }
                }
            }
        }

        return count($serviceIds);
    }
}
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../classes/QueueDetail.php';

final class QueueDetailController
{
    public function handle(): array
    {
        $this->requireAdmin();

        $data = [
            'service' => null,
            'summary' => [
                'total_queue' => 0,
                'today_queue' => 0,
                'waiting_queue' => 0,
                'calling_queue' => 0,
                'serving_queue' => 0,
                'completed_queue' => 0,
                'cancelled_queue' => 0,
            ],
            'queues' => [],
            'counters' => [],
            'error' => null,
        ];

        $serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
            ],
        ]);

        if (!$serviceId) {
            $data['error'] = 'ไม่พบรหัสบริการ';
            return $data;
        }

        $staffPage = (int)($_SESSION['staff_page'] ?? 1);
        $allowedServiceIds = $this->getAllowedServiceIds($staffPage);

        if (!in_array((int)$serviceId, $allowedServiceIds, true)) {
            $data['error'] = 'คุณไม่มีสิทธิ์ดูบริการนี้';
            return $data;
        }

        try {
            $model = new QueueDetail();
            $detail = $model->getDetail((int)$serviceId);

            $data['service'] = $detail['service'] ?? null;
            $data['summary'] = $detail['summary'] ?? $data['summary'];
            $data['queues'] = $detail['queues'] ?? [];
            $data['counters'] = $detail['counters'] ?? [];

            // ล็อกการเรียงซ้ำอีกชั้น: คิวที่มาก่อนอยู่บนสุด แล้วไล่ลงมาตามลำดับ
            usort($data['queues'], static function (array $a, array $b): int {
                $dateA = strtotime((string)($a['queue_date'] ?? '')) ?: 0;
                $dateB = strtotime((string)($b['queue_date'] ?? '')) ?: 0;

                if ($dateA !== $dateB) {
                    return $dateA <=> $dateB;
                }

                $createdA = strtotime((string)($a['created_at'] ?? '')) ?: 0;
                $createdB = strtotime((string)($b['created_at'] ?? '')) ?: 0;

                if ($createdA !== $createdB) {
                    return $createdA <=> $createdB;
                }

                $idA = (int)($a['id'] ?? $a['queue_id'] ?? 0);
                $idB = (int)($b['id'] ?? $b['queue_id'] ?? 0);

                if ($idA !== $idB) {
                    return $idA <=> $idB;
                }

                return strnatcasecmp(
                    (string)($a['queue_number'] ?? ''),
                    (string)($b['queue_number'] ?? '')
                );
            });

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

    private function getAllowedServiceIds(int $staffPage): array
    {
        return match ($staffPage) {
            1 => [1, 2],
            2 => [3, 4, 5],
            default => [1, 2],
        };
    }
}

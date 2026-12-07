<?php
declare(strict_types=1);

/**
 * ApiController
 * Serves structured JSON responses for client-side fetch() interactions.
 */
class ApiController
{
    public function availableSlots(): void
    {
        $techId = isset($_GET['technician_id']) && ctype_digit((string) $_GET['technician_id'])
            ? (int) $_GET['technician_id']
            : 0;
        $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
        $duration = isset($_GET['duration']) && ctype_digit((string) $_GET['duration'])
            ? (int) $_GET['duration']
            : 90;

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($techId <= 0 || !$dt || $dt->format('Y-m-d') !== $date) {
            json_response(['success' => false, 'error' => 'Valid technician_id and date (YYYY-MM-DD) are required.'], 400);
        }

        $tech = Technician::findById($techId);
        if (!$tech) {
            json_response(['success' => false, 'error' => 'Technician not found.'], 404);
        }

        $data = SchedulingService::getTechnicianSlotsForDate($techId, $date, $duration);
        json_response([
            'success'    => true,
            'technician' => [
                'id'                  => (int) $tech['id'],
                'full_name'           => $tech['full_name'],
                'availability_status' => $tech['availability_status'],
                'max_daily_jobs'      => (int) $tech['max_daily_jobs'],
            ],
            'schedule'   => $data,
        ]);
    }

    public function technicianMatching(): void
    {
        $requestId = isset($_GET['request_id']) && ctype_digit((string) $_GET['request_id'])
            ? (int) $_GET['request_id']
            : 0;
        $req = $requestId > 0 ? RequestModel::findDetailedById($requestId) : null;
        if (!$req) {
            json_response(['success' => false, 'error' => 'Request not found.'], 404);
        }

        $date = trim((string) ($_GET['date'] ?? $req['preferred_date']));
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            json_response(['success' => false, 'error' => 'Invalid date format.'], 400);
        }

        $period = in_array(($_GET['period'] ?? ''), ['morning', 'afternoon'], true)
            ? (string) $_GET['period']
            : (string) $req['preferred_period'];

        $ranking = MatchingService::rankForRequest($req, $date, $period);
        json_response([
            'success' => true,
            'request' => [
                'id'             => (int) $req['id'],
                'reference_code' => $req['reference_code'],
                'service_name'   => $req['service_name'],
                'city'           => $req['property_city'],
            ],
            'ranking' => $ranking,
        ]);
    }

    public function updateRequestStatus(): void
    {
        $csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        if ($expected === '' || !hash_equals($expected, $csrf)) {
            json_response(['success' => false, 'error' => 'Invalid CSRF token.'], 403);
        }

        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '', true);
        if (!is_array($body)) {
            json_response(['success' => false, 'error' => 'Invalid JSON payload.'], 400);
        }

        $requestId = (int) ($body['request_id'] ?? 0);
        $newStatus = trim((string) ($body['status'] ?? ''));
        $user = current_user();

        if ($requestId <= 0 || $newStatus === '') {
            json_response(['success' => false, 'error' => 'request_id and status are required.'], 400);
        }

        if ($user['role'] === 'technician') {
            $tech = Technician::findByUserId((int) $user['id']);
            $req = $tech ? RequestModel::findDetailedForTechnician($requestId, (int) $tech['id']) : null;
            if (!$req) {
                json_response(['success' => false, 'error' => 'Request not found or not assigned to you.'], 403);
            }

            $allowedMap = [
                'assigned'  => ['confirmed'],
                'confirmed' => ['in_progress'],
            ];
            $allowedNext = $allowedMap[$req['status']] ?? [];
            if (!in_array($newStatus, $allowedNext, true)) {
                json_response(['success' => false, 'error' => 'Status transition not allowed from ' . $req['status'] . '.'], 422);
            }

            RequestModel::updateStatus($requestId, $newStatus);
            if ($newStatus === 'confirmed') {
                Database::execute(
                    'UPDATE appointments SET status = "confirmed" WHERE request_id = :req_id AND technician_id = :tech_id AND status = "proposed"',
                    ['req_id' => $requestId, 'tech_id' => (int) $tech['id']]
                );
            }

            json_response([
                'success'     => true,
                'request_id'  => $requestId,
                'status'      => $newStatus,
                'status_label'=> status_label($newStatus),
                'badge_class' => status_badge_class($newStatus),
            ]);
        }

        if ($user['role'] === 'admin') {
            $req = RequestModel::findDetailedById($requestId);
            if (!$req) {
                json_response(['success' => false, 'error' => 'Request not found.'], 404);
            }
            if (!array_key_exists($newStatus, request_statuses())) {
                json_response(['success' => false, 'error' => 'Invalid status value.'], 422);
            }

            RequestModel::updateStatus($requestId, $newStatus);
            if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
                Appointment::cancelActiveByRequest($requestId);
            }

            json_response([
                'success'      => true,
                'request_id'   => $requestId,
                'status'       => $newStatus,
                'status_label' => status_label($newStatus),
                'badge_class'  => status_badge_class($newStatus),
            ]);
        }

        json_response(['success' => false, 'error' => 'Role not authorized.'], 403);
    }

    public function dashboardStats(): void
    {
        $user = current_user();
        if ($user['role'] === 'admin') {
            json_response([
                'success'      => true,
                'role'         => 'admin',
                'stats'        => RequestModel::getAdminStats(),
                'monthly'      => RequestModel::getMonthlyCounts(6),
                'top_services' => RequestModel::getTopRequestedServices(6),
            ]);
        }

        if ($user['role'] === 'technician') {
            $tech = Technician::findByUserId((int) $user['id']);
            if (!$tech) {
                json_response(['success' => false, 'error' => 'Technician profile not found.'], 404);
            }
            json_response([
                'success' => true,
                'role'    => 'technician',
                'stats'   => RequestModel::getTechnicianStats((int) $tech['id']),
            ]);
        }

        json_response([
            'success' => true,
            'role'    => 'customer',
            'stats'   => RequestModel::getCustomerStats((int) $user['id']),
        ]);
    }
}

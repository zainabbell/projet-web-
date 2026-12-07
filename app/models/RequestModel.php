<?php
declare(strict_types=1);

class RequestModel
{
    public static function generateReferenceCode(): string
    {
        $year = date('Y');
        $row = Database::fetchOne('SELECT MAX(id) AS max_id FROM requests');
        $next = ((int) ($row['max_id'] ?? 0)) + 1;
        return sprintf('HC-%s-%04d', $year, $next);
    }

    public static function create(int $customerId, array $data): array
    {
        $ref = self::generateReferenceCode();
        Database::execute(
            'INSERT INTO requests (
                reference_code, customer_id, property_id, service_id,
                description, additional_notes, priority, preferred_date, preferred_period, status
             ) VALUES (
                :reference_code, :customer_id, :property_id, :service_id,
                :description, :additional_notes, :priority, :preferred_date, :preferred_period, :status
             )',
            [
                'reference_code'   => $ref,
                'customer_id'      => $customerId,
                'property_id'      => (int) $data['property_id'],
                'service_id'       => (int) $data['service_id'],
                'description'      => $data['description'],
                'additional_notes' => $data['additional_notes'] !== '' ? $data['additional_notes'] : null,
                'priority'         => $data['priority'],
                'preferred_date'   => $data['preferred_date'],
                'preferred_period' => $data['preferred_period'],
                'status'           => 'pending',
            ]
        );
        return [
            'id'             => Database::lastInsertId(),
            'reference_code' => $ref,
        ];
    }

    public static function getByCustomer(int $customerId, string $status = '', string $search = ''): array
    {
        $sql = 'SELECT r.*,
                       p.label AS property_label, p.city AS property_city, p.address AS property_address,
                       s.name AS service_name, s.base_price, c.name AS category_name,
                       tu.full_name AS technician_name, tu.phone AS technician_phone,
                       a.id AS appointment_id, a.scheduled_date, a.time_period, a.start_time, a.end_time,
                       a.status AS appointment_status, a.customer_confirmed
                FROM requests r
                INNER JOIN properties p ON p.id = r.property_id
                INNER JOIN services s ON s.id = r.service_id
                INNER JOIN service_categories c ON c.id = s.category_id
                LEFT JOIN technicians t ON t.id = r.assigned_technician_id
                LEFT JOIN users tu ON tu.id = t.user_id
                LEFT JOIN appointments a ON a.id = (
                    SELECT a2.id FROM appointments a2
                    WHERE a2.request_id = r.id AND a2.status != "cancelled"
                    ORDER BY a2.id DESC LIMIT 1
                )
                WHERE r.customer_id = :customer_id';
        $params = ['customer_id' => $customerId];

        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND r.status = :status';
            $params['status'] = $status;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (r.reference_code LIKE :s1 OR s.name LIKE :s2 OR p.label LIKE :s3 OR r.description LIKE :s4)';
            $params['s1'] = $term;
            $params['s2'] = $term;
            $params['s3'] = $term;
            $params['s4'] = $term;
        }

        $sql .= ' ORDER BY r.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    public static function findDetailedForCustomer(int $id, int $customerId): ?array
    {
        return Database::fetchOne(
            'SELECT r.*,
                    p.label AS property_label, p.property_type, p.address AS property_address, p.city AS property_city,
                    s.name AS service_name, s.base_price, s.estimated_duration_min, c.name AS category_name,
                    t.specialty AS technician_specialty, tu.full_name AS technician_name, tu.phone AS technician_phone, tu.email AS technician_email,
                    ir.work_performed, ir.materials_used, ir.final_cost AS report_final_cost, ir.completion_date, ir.observations,
                    rv.rating AS review_rating, rv.comment AS review_comment, rv.created_at AS review_created_at
             FROM requests r
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN technicians t ON t.id = r.assigned_technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN intervention_reports ir ON ir.request_id = r.id
             LEFT JOIN reviews rv ON rv.request_id = r.id
             WHERE r.id = :id AND r.customer_id = :customer_id LIMIT 1',
            ['id' => $id, 'customer_id' => $customerId]
        );
    }

    public static function getByTechnician(int $technicianId, string $status = ''): array
    {
        $sql = 'SELECT r.*,
                       cu.full_name AS customer_name, cu.phone AS customer_phone,
                       p.label AS property_label, p.property_type, p.address AS property_address, p.city AS property_city, p.notes AS property_notes,
                       s.name AS service_name, s.estimated_duration_min, c.name AS category_name,
                       a.id AS appointment_id, a.scheduled_date, a.time_period, a.start_time, a.end_time, a.status AS appointment_status,
                       ir.id AS report_id
                FROM requests r
                INNER JOIN users cu ON cu.id = r.customer_id
                INNER JOIN properties p ON p.id = r.property_id
                INNER JOIN services s ON s.id = r.service_id
                INNER JOIN service_categories c ON c.id = s.category_id
                LEFT JOIN appointments a ON a.id = (
                    SELECT a2.id FROM appointments a2
                    WHERE a2.request_id = r.id AND a2.status != "cancelled"
                    ORDER BY a2.id DESC LIMIT 1
                )
                LEFT JOIN intervention_reports ir ON ir.request_id = r.id
                WHERE r.assigned_technician_id = :tech_id';
        $params = ['tech_id' => $technicianId];

        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND r.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY FIELD(r.status, "assigned", "confirmed", "in_progress", "completed"), r.preferred_date ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function findDetailedForTechnician(int $id, int $technicianId): ?array
    {
        return Database::fetchOne(
            'SELECT r.*,
                    cu.full_name AS customer_name, cu.phone AS customer_phone, cu.email AS customer_email,
                    p.label AS property_label, p.property_type, p.address AS property_address, p.city AS property_city, p.notes AS property_notes,
                    s.name AS service_name, s.base_price, s.estimated_duration_min, c.name AS category_name,
                    ir.id AS report_id, ir.work_performed, ir.materials_used, ir.final_cost AS report_final_cost, ir.completion_date, ir.observations
             FROM requests r
             INNER JOIN users cu ON cu.id = r.customer_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN intervention_reports ir ON ir.request_id = r.id
             WHERE r.id = :id AND r.assigned_technician_id = :tech_id LIMIT 1',
            ['id' => $id, 'tech_id' => $technicianId]
        );
    }

    public static function getAllFiltered(string $status = '', string $search = '', string $priority = ''): array
    {
        $sql = 'SELECT r.*,
                       cu.full_name AS customer_name, cu.phone AS customer_phone,
                       p.label AS property_label, p.city AS property_city,
                       s.name AS service_name, s.base_price, c.name AS category_name,
                       tu.full_name AS technician_name,
                       a.scheduled_date, a.time_period, a.status AS appointment_status
                FROM requests r
                INNER JOIN users cu ON cu.id = r.customer_id
                INNER JOIN properties p ON p.id = r.property_id
                INNER JOIN services s ON s.id = r.service_id
                INNER JOIN service_categories c ON c.id = s.category_id
                LEFT JOIN technicians t ON t.id = r.assigned_technician_id
                LEFT JOIN users tu ON tu.id = t.user_id
                LEFT JOIN appointments a ON a.id = (
                    SELECT a2.id FROM appointments a2
                    WHERE a2.request_id = r.id AND a2.status != "cancelled"
                    ORDER BY a2.id DESC LIMIT 1
                )
                WHERE 1 = 1';
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND r.status = :status';
            $params['status'] = $status;
        }
        if ($priority !== '' && $priority !== 'all') {
            $sql .= ' AND r.priority = :priority';
            $params['priority'] = $priority;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (r.reference_code LIKE :s1 OR cu.full_name LIKE :s2 OR s.name LIKE :s3 OR p.city LIKE :s4)';
            $params['s1'] = $term;
            $params['s2'] = $term;
            $params['s3'] = $term;
            $params['s4'] = $term;
        }

        $sql .= ' ORDER BY r.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    public static function findDetailedById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT r.*,
                    cu.full_name AS customer_name, cu.phone AS customer_phone, cu.email AS customer_email,
                    p.label AS property_label, p.property_type, p.address AS property_address, p.city AS property_city, p.notes AS property_notes,
                    s.id AS service_id, s.name AS service_name, s.base_price, s.estimated_duration_min, c.name AS category_name,
                    t.id AS technician_id, t.specialty AS technician_specialty, tu.full_name AS technician_name, tu.phone AS technician_phone,
                    ir.work_performed, ir.materials_used, ir.final_cost AS report_final_cost, ir.completion_date, ir.observations,
                    rv.rating AS review_rating, rv.comment AS review_comment
             FROM requests r
             INNER JOIN users cu ON cu.id = r.customer_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN technicians t ON t.id = r.assigned_technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN intervention_reports ir ON ir.request_id = r.id
             LEFT JOIN reviews rv ON rv.request_id = r.id
             WHERE r.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function updateAdminFields(int $id, string $status, ?float $estimatedCost, ?float $finalCost, ?string $adminNotes): void
    {
        Database::execute(
            'UPDATE requests
             SET status = :status,
                 estimated_cost = :estimated_cost,
                 final_cost = :final_cost,
                 admin_notes = :admin_notes
             WHERE id = :id',
            [
                'id'             => $id,
                'status'         => $status,
                'estimated_cost' => $estimatedCost,
                'final_cost'     => $finalCost,
                'admin_notes'    => $adminNotes !== '' ? $adminNotes : null,
            ]
        );
    }

    public static function assignTechnician(int $requestId, int $technicianId, string $status = 'assigned'): void
    {
        Database::execute(
            'UPDATE requests SET assigned_technician_id = :tech_id, status = :status WHERE id = :id',
            [
                'id'      => $requestId,
                'tech_id' => $technicianId,
                'status'  => $status,
            ]
        );
    }

    public static function clearAssignment(int $requestId, string $newStatus = 'under_review'): void
    {
        Database::execute(
            'UPDATE requests SET assigned_technician_id = NULL, status = :status WHERE id = :id',
            [
                'id'     => $requestId,
                'status' => $newStatus,
            ]
        );
    }

    public static function updateStatus(int $requestId, string $status): void
    {
        Database::execute(
            'UPDATE requests SET status = :status WHERE id = :id',
            ['id' => $requestId, 'status' => $status]
        );
    }

    public static function getCustomerStats(int $customerId): array
    {
        return Database::fetchOne(
            'SELECT
                COUNT(*) AS total_requests,
                SUM(CASE WHEN status IN ("pending", "under_review") THEN 1 ELSE 0 END) AS pending_requests,
                SUM(CASE WHEN status IN ("assigned", "confirmed", "in_progress") THEN 1 ELSE 0 END) AS active_requests,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_requests
             FROM requests
             WHERE customer_id = :customer_id',
            ['customer_id' => $customerId]
        ) ?? [];
    }

    public static function getTechnicianStats(int $technicianId): array
    {
        return Database::fetchOne(
            'SELECT
                COUNT(*) AS total_assigned,
                SUM(CASE WHEN status = "assigned" THEN 1 ELSE 0 END) AS pending_acceptance,
                SUM(CASE WHEN status = "confirmed" THEN 1 ELSE 0 END) AS confirmed_jobs,
                SUM(CASE WHEN status = "in_progress" THEN 1 ELSE 0 END) AS in_progress_jobs,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_jobs
             FROM requests
             WHERE assigned_technician_id = :tech_id',
            ['tech_id' => $technicianId]
        ) ?? [];
    }

    public static function getAdminStats(): array
    {
        $reqStats = Database::fetchOne(
            'SELECT
                COUNT(*) AS total_requests,
                SUM(CASE WHEN status IN ("pending", "under_review") THEN 1 ELSE 0 END) AS pending_requests,
                SUM(CASE WHEN status IN ("assigned", "confirmed", "in_progress") THEN 1 ELSE 0 END) AS ongoing_interventions,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_interventions,
                COALESCE(SUM(CASE WHEN status = "completed" THEN final_cost ELSE 0 END), 0) AS total_revenue
             FROM requests'
        ) ?? [];

        return [
            'total_customers'        => User::countByRole('customer'),
            'total_technicians'      => Technician::countAll(),
            'total_properties'       => Property::countAll(),
            'total_requests'         => (int) ($reqStats['total_requests'] ?? 0),
            'pending_requests'       => (int) ($reqStats['pending_requests'] ?? 0),
            'ongoing_interventions'  => (int) ($reqStats['ongoing_interventions'] ?? 0),
            'completed_interventions'=> (int) ($reqStats['completed_interventions'] ?? 0),
            'total_revenue'          => (float) ($reqStats['total_revenue'] ?? 0),
        ];
    }

    public static function getMonthlyCounts(int $months = 6): array
    {
        return Database::fetchAll(
            'SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym,
                    DATE_FORMAT(created_at, "%b %Y") AS label,
                    COUNT(*) AS total_count,
                    SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_count
             FROM requests
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
             GROUP BY ym, label
             ORDER BY ym ASC',
            ['months' => $months]
        );
    }

    public static function getTopRequestedServices(int $limit = 6): array
    {
        return Database::fetchAll(
            'SELECT s.name AS service_name, c.name AS category_name,
                    COUNT(r.id) AS request_count,
                    COALESCE(SUM(CASE WHEN r.status = "completed" THEN r.final_cost ELSE 0 END), 0) AS revenue
             FROM services s
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN requests r ON r.service_id = s.id
             GROUP BY s.id
             ORDER BY request_count DESC, s.name ASC
             LIMIT :lim',
            ['lim' => $limit]
        );
    }
}

<?php
declare(strict_types=1);

class Appointment
{
    public static function getByCustomer(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT a.*, r.reference_code, r.status AS request_status, r.description,
                    p.label AS property_label, p.address AS property_address, p.city AS property_city,
                    s.name AS service_name,
                    tu.full_name AS technician_name, tu.phone AS technician_phone, t.specialty
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN technicians t ON t.id = a.technician_id
             INNER JOIN users tu ON tu.id = t.user_id
             WHERE r.customer_id = :customer_id
             ORDER BY a.scheduled_date ASC, a.start_time ASC',
            ['customer_id' => $customerId]
        );
    }

    public static function getUpcomingForCustomer(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT a.*, r.reference_code, s.name AS service_name, p.label AS property_label,
                    tu.full_name AS technician_name
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN technicians t ON t.id = a.technician_id
             INNER JOIN users tu ON tu.id = t.user_id
             WHERE r.customer_id = :customer_id
               AND a.status IN ("proposed", "confirmed", "reschedule_requested")
               AND a.scheduled_date >= CURDATE()
             ORDER BY a.scheduled_date ASC, a.start_time ASC',
            ['customer_id' => $customerId]
        );
    }

    public static function findByIdAndCustomer(int $id, int $customerId): ?array
    {
        return Database::fetchOne(
            'SELECT a.*, r.customer_id, r.status AS request_status
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             WHERE a.id = :id AND r.customer_id = :customer_id LIMIT 1',
            ['id' => $id, 'customer_id' => $customerId]
        );
    }

    public static function getByTechnician(int $technicianId): array
    {
        return Database::fetchAll(
            'SELECT a.*, r.reference_code, r.status AS request_status, r.priority,
                    cu.full_name AS customer_name, cu.phone AS customer_phone,
                    p.label AS property_label, p.address AS property_address, p.city AS property_city,
                    s.name AS service_name
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             INNER JOIN users cu ON cu.id = r.customer_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             WHERE a.technician_id = :tech_id
             ORDER BY a.scheduled_date ASC, a.start_time ASC',
            ['tech_id' => $technicianId]
        );
    }

    public static function getAllDetailed(): array
    {
        return Database::fetchAll(
            'SELECT a.*, r.reference_code, r.status AS request_status, r.priority,
                    cu.full_name AS customer_name,
                    p.label AS property_label, p.city AS property_city,
                    s.name AS service_name,
                    tu.full_name AS technician_name, t.specialty
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             INNER JOIN users cu ON cu.id = r.customer_id
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN technicians t ON t.id = a.technician_id
             INNER JOIN users tu ON tu.id = t.user_id
             ORDER BY a.scheduled_date DESC, a.start_time ASC'
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM appointments WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public static function getByRequest(int $requestId): array
    {
        return Database::fetchAll(
            'SELECT a.*, tu.full_name AS technician_name
             FROM appointments a
             INNER JOIN technicians t ON t.id = a.technician_id
             INNER JOIN users tu ON tu.id = t.user_id
             WHERE a.request_id = :request_id
             ORDER BY a.id DESC',
            ['request_id' => $requestId]
        );
    }

    public static function customerConfirm(int $appointmentId, int $requestId): void
    {
        Database::execute(
            'UPDATE appointments SET status = "confirmed", customer_confirmed = 1 WHERE id = :id',
            ['id' => $appointmentId]
        );
        Database::execute(
            'UPDATE requests SET status = "confirmed" WHERE id = :req_id AND status IN ("assigned", "under_review")',
            ['req_id' => $requestId]
        );
    }

    public static function customerRequestReschedule(int $appointmentId, string $note): void
    {
        Database::execute(
            'UPDATE appointments SET status = "reschedule_requested", customer_confirmed = 0, notes = :notes WHERE id = :id',
            ['id' => $appointmentId, 'notes' => $note]
        );
    }

    public static function updateStatus(int $appointmentId, string $status): void
    {
        Database::execute(
            'UPDATE appointments SET status = :status WHERE id = :id',
            ['id' => $appointmentId, 'status' => $status]
        );
    }

    public static function completeByRequest(int $requestId): void
    {
        Database::execute(
            'UPDATE appointments SET status = "completed" WHERE request_id = :req_id AND status IN ("proposed", "confirmed")',
            ['req_id' => $requestId]
        );
    }

    public static function cancelActiveByRequest(int $requestId): void
    {
        Database::execute(
            'UPDATE appointments SET status = "cancelled" WHERE request_id = :req_id AND status IN ("proposed", "confirmed", "reschedule_requested")',
            ['req_id' => $requestId]
        );
    }
}

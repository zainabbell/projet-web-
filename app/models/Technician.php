<?php
declare(strict_types=1);

class Technician
{
    public static function findByUserId(int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT t.*, u.full_name, u.email, u.phone, u.is_active
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.user_id = :user_id LIMIT 1',
            ['user_id' => $userId]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT t.*, u.full_name, u.email, u.phone, u.is_active
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function getAllWithUsers(): array
    {
        $rows = Database::fetchAll(
            'SELECT t.*, u.full_name, u.email, u.phone, u.is_active,
                    COUNT(DISTINCT CASE WHEN r.status IN ("assigned","confirmed","in_progress") THEN r.id END) AS active_jobs,
                    COUNT(DISTINCT CASE WHEN r.status = "completed" THEN r.id END) AS completed_jobs,
                    ROUND(AVG(rv.rating), 1) AS avg_rating
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             LEFT JOIN requests r ON r.assigned_technician_id = t.id
             LEFT JOIN reviews rv ON rv.technician_id = t.id
             GROUP BY t.id
             ORDER BY u.full_name ASC'
        );

        foreach ($rows as &$row) {
            $row['services'] = self::getServicesForTechnician((int) $row['id']);
        }
        return $rows;
    }

    public static function getServicesForTechnician(int $technicianId): array
    {
        return Database::fetchAll(
            'SELECT s.id, s.name, s.category_id, c.name AS category_name, ts.skill_level
             FROM technician_services ts
             INNER JOIN services s ON s.id = ts.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             WHERE ts.technician_id = :tech_id
             ORDER BY ts.skill_level ASC, s.name ASC',
            ['tech_id' => $technicianId]
        );
    }

    public static function create(int $userId, array $data): int
    {
        Database::execute(
            'INSERT INTO technicians (user_id, specialty, bio, primary_city, service_cities, availability_status, available_days, available_periods, max_daily_jobs)
             VALUES (:user_id, :specialty, :bio, :primary_city, :service_cities, :availability_status, :available_days, :available_periods, :max_daily_jobs)',
            [
                'user_id'             => $userId,
                'specialty'           => $data['specialty'],
                'bio'                 => $data['bio'] ?? '',
                'primary_city'        => $data['primary_city'],
                'service_cities'      => $data['service_cities'],
                'availability_status' => $data['availability_status'] ?? 'available',
                'available_days'      => $data['available_days'] ?? 'Mon,Tue,Wed,Thu,Fri,Sat',
                'available_periods'   => $data['available_periods'] ?? 'both',
                'max_daily_jobs'      => (int) ($data['max_daily_jobs'] ?? 4),
            ]
        );
        return Database::lastInsertId();
    }

    public static function update(int $technicianId, array $data): void
    {
        Database::execute(
            'UPDATE technicians
             SET specialty = :specialty,
                 bio = :bio,
                 primary_city = :primary_city,
                 service_cities = :service_cities,
                 availability_status = :availability_status,
                 available_days = :available_days,
                 available_periods = :available_periods,
                 max_daily_jobs = :max_daily_jobs
             WHERE id = :id',
            [
                'id'                  => $technicianId,
                'specialty'           => $data['specialty'],
                'bio'                 => $data['bio'] ?? '',
                'primary_city'        => $data['primary_city'],
                'service_cities'      => $data['service_cities'],
                'availability_status' => $data['availability_status'],
                'available_days'      => $data['available_days'],
                'available_periods'   => $data['available_periods'],
                'max_daily_jobs'      => (int) $data['max_daily_jobs'],
            ]
        );
    }

    public static function updateAvailability(int $technicianId, string $status, string $days, string $periods, int $maxDailyJobs): void
    {
        Database::execute(
            'UPDATE technicians
             SET availability_status = :status,
                 available_days = :days,
                 available_periods = :periods,
                 max_daily_jobs = :max_jobs
             WHERE id = :id',
            [
                'id'       => $technicianId,
                'status'   => $status,
                'days'     => $days,
                'periods'  => $periods,
                'max_jobs' => $maxDailyJobs,
            ]
        );
    }

    public static function syncServices(int $technicianId, array $primaryServiceIds, array $secondaryServiceIds = []): void
    {
        Database::execute('DELETE FROM technician_services WHERE technician_id = :id', ['id' => $technicianId]);

        $inserted = [];
        foreach ($primaryServiceIds as $sid) {
            $sid = (int) $sid;
            if ($sid > 0 && !isset($inserted[$sid])) {
                Database::execute(
                    'INSERT INTO technician_services (technician_id, service_id, skill_level) VALUES (:tid, :sid, :lvl)',
                    ['tid' => $technicianId, 'sid' => $sid, 'lvl' => 'primary']
                );
                $inserted[$sid] = true;
            }
        }
        foreach ($secondaryServiceIds as $sid) {
            $sid = (int) $sid;
            if ($sid > 0 && !isset($inserted[$sid])) {
                Database::execute(
                    'INSERT INTO technician_services (technician_id, service_id, skill_level) VALUES (:tid, :sid, :lvl)',
                    ['tid' => $technicianId, 'sid' => $sid, 'lvl' => 'secondary']
                );
                $inserted[$sid] = true;
            }
        }
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM technicians');
        return (int) ($row['cnt'] ?? 0);
    }
}

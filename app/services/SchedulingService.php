<?php
declare(strict_types=1);

/**
 * SchedulingService — Central Mechanism 2: Smart Appointment Scheduling & Conflict Detection
 */
class SchedulingService
{
    public static function periodWindow(string $period, int $durationMinutes = 90): array
    {
        $durationMinutes = max(30, min(240, $durationMinutes));
        if ($period === 'afternoon') {
            $start = '13:30:00';
            $endTs = strtotime('13:30:00') + ($durationMinutes * 60);
            $maxEnd = strtotime('17:30:00');
            return [$start, date('H:i:s', min($endTs, $maxEnd))];
        }

        $start = '08:30:00';
        $endTs = strtotime('08:30:00') + ($durationMinutes * 60);
        $maxEnd = strtotime('12:30:00');
        return [$start, date('H:i:s', min($endTs, $maxEnd))];
    }

    public static function countJobsOnDate(int $technicianId, string $date, ?int $excludeAppointmentId = null): int
    {
        $sql = 'SELECT COUNT(*) AS cnt
                FROM appointments
                WHERE technician_id = :tech_id
                  AND scheduled_date = :sdate
                  AND status IN ("proposed", "confirmed", "reschedule_requested")';
        $params = [
            'tech_id' => $technicianId,
            'sdate'   => $date,
        ];
        if ($excludeAppointmentId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeAppointmentId;
        }
        $row = Database::fetchOne($sql, $params);
        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Checks whether [newStart, newEnd) overlaps any active appointment for technician on date.
     * Interval overlap rule: existing.start_time < newEnd AND existing.end_time > newStart
     */
    public static function detectConflict(
        int $technicianId,
        string $date,
        string $newStartTime,
        string $newEndTime,
        ?int $excludeAppointmentId = null
    ): ?array {
        $sql = 'SELECT a.id, a.start_time, a.end_time, a.status, r.reference_code
                FROM appointments a
                INNER JOIN requests r ON r.id = a.request_id
                WHERE a.technician_id = :tech_id
                  AND a.scheduled_date = :sdate
                  AND a.status IN ("proposed", "confirmed", "reschedule_requested")
                  AND a.start_time < :new_end
                  AND a.end_time > :new_start';

        $params = [
            'tech_id'   => $technicianId,
            'sdate'     => $date,
            'new_start' => $newStartTime,
            'new_end'   => $newEndTime,
        ];

        if ($excludeAppointmentId !== null) {
            $sql .= ' AND a.id != :exclude_id';
            $params['exclude_id'] = $excludeAppointmentId;
        }

        $sql .= ' LIMIT 1';
        return Database::fetchOne($sql, $params);
    }

    public static function getTechnicianSlotsForDate(int $technicianId, string $date, int $durationMinutes = 90): array
    {
        $appointments = Database::fetchAll(
            'SELECT a.id, a.time_period, a.start_time, a.end_time, a.status, r.reference_code
             FROM appointments a
             INNER JOIN requests r ON r.id = a.request_id
             WHERE a.technician_id = :tech_id
               AND a.scheduled_date = :sdate
               AND a.status IN ("proposed", "confirmed", "reschedule_requested")
             ORDER BY a.start_time ASC',
            ['tech_id' => $technicianId, 'sdate' => $date]
        );

        $slots = [];
        foreach (['morning', 'afternoon'] as $period) {
            [$start, $end] = self::periodWindow($period, $durationMinutes);
            $conflict = self::detectConflict($technicianId, $date, $start, $end);
            $slots[] = [
                'period'     => $period,
                'label'      => period_label($period),
                'start_time' => substr($start, 0, 5),
                'end_time'   => substr($end, 0, 5),
                'available'  => $conflict === null,
                'conflict'   => $conflict ? ($conflict['reference_code'] . ' (' . substr($conflict['start_time'], 0, 5) . '–' . substr($conflict['end_time'], 0, 5) . ')') : null,
            ];
        }

        return [
            'date'         => $date,
            'slots'        => $slots,
            'appointments' => $appointments,
        ];
    }

    /**
     * Server-side validated booking inside a PDO transaction.
     * Returns ['ok' => true, 'appointment_id' => int] or ['ok' => false, 'error' => string, 'code' => int]
     */
    public static function scheduleAssignment(
        int $requestId,
        int $technicianId,
        string $date,
        string $period,
        string $startTime,
        string $endTime,
        string $notes = '',
        ?float $estimatedCost = null
    ): array {
        $tech = Technician::findById($technicianId);
        if (!$tech || (int) $tech['is_active'] !== 1) {
            return ['ok' => false, 'code' => 422, 'error' => 'Selected technician is not active.'];
        }
        if ($tech['availability_status'] === 'unavailable') {
            return ['ok' => false, 'code' => 422, 'error' => 'Selected technician is currently unavailable.'];
        }
        if ($date < date('Y-m-d')) {
            return ['ok' => false, 'code' => 422, 'error' => 'Appointment date cannot be in the past.'];
        }
        if ($startTime >= $endTime) {
            return ['ok' => false, 'code' => 422, 'error' => 'End time must be later than start time.'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            // Re-check conflict inside transaction
            $conflict = self::detectConflict($technicianId, $date, $startTime, $endTime);
            if ($conflict !== null) {
                $pdo->rollBack();
                return [
                    'ok'    => false,
                    'code'  => 409,
                    'error' => sprintf(
                        'Scheduling conflict: Technician already has %s booked from %s to %s on %s.',
                        $conflict['reference_code'],
                        substr($conflict['start_time'], 0, 5),
                        substr($conflict['end_time'], 0, 5),
                        $date
                    ),
                ];
            }

            $dailyCount = self::countJobsOnDate($technicianId, $date);
            if ($dailyCount >= max(1, (int) $tech['max_daily_jobs'])) {
                $pdo->rollBack();
                return [
                    'ok'    => false,
                    'code'  => 409,
                    'error' => 'Technician has reached maximum daily appointments for ' . $date . '.',
                ];
            }

            // Cancel any previous open/rescheduled appointment for this request
            Appointment::cancelActiveByRequest($requestId);

            Database::execute(
                'INSERT INTO appointments (request_id, technician_id, scheduled_date, time_period, start_time, end_time, status, customer_confirmed, notes)
                 VALUES (:req_id, :tech_id, :sdate, :period, :start_time, :end_time, "proposed", 0, :notes)',
                [
                    'req_id'     => $requestId,
                    'tech_id'    => $technicianId,
                    'sdate'      => $date,
                    'period'     => $period,
                    'start_time' => $startTime,
                    'end_time'   => $endTime,
                    'notes'      => $notes !== '' ? $notes : null,
                ]
            );
            $appointmentId = Database::lastInsertId();

            // Assign technician and move request status to assigned
            $sqlReq = 'UPDATE requests SET assigned_technician_id = :tech_id, status = "assigned"';
            $params = ['id' => $requestId, 'tech_id' => $technicianId];
            if ($estimatedCost !== null) {
                $sqlReq .= ', estimated_cost = :est';
                $params['est'] = $estimatedCost;
            }
            $sqlReq .= ' WHERE id = :id';
            Database::execute($sqlReq, $params);

            $pdo->commit();
            return ['ok' => true, 'appointment_id' => $appointmentId];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

<?php
declare(strict_types=1);

class InterventionReport
{
    public static function findByRequest(int $requestId): ?array
    {
        return Database::fetchOne(
            'SELECT ir.*, tu.full_name AS technician_name
             FROM intervention_reports ir
             INNER JOIN technicians t ON t.id = ir.technician_id
             INNER JOIN users tu ON tu.id = t.user_id
             WHERE ir.request_id = :request_id LIMIT 1',
            ['request_id' => $requestId]
        );
    }

    public static function upsertAndCompleteRequest(int $requestId, int $technicianId, array $data): void
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $existing = self::findByRequest($requestId);
            if ($existing) {
                Database::execute(
                    'UPDATE intervention_reports
                     SET work_performed = :work, materials_used = :materials, final_cost = :cost,
                         completion_date = :cdate, observations = :obs
                     WHERE request_id = :req_id',
                    [
                        'req_id'    => $requestId,
                        'work'      => $data['work_performed'],
                        'materials' => $data['materials_used'] !== '' ? $data['materials_used'] : null,
                        'cost'      => (float) $data['final_cost'],
                        'cdate'     => $data['completion_date'],
                        'obs'       => $data['observations'] !== '' ? $data['observations'] : null,
                    ]
                );
            } else {
                Database::execute(
                    'INSERT INTO intervention_reports (request_id, technician_id, work_performed, materials_used, final_cost, completion_date, observations)
                     VALUES (:req_id, :tech_id, :work, :materials, :cost, :cdate, :obs)',
                    [
                        'req_id'    => $requestId,
                        'tech_id'   => $technicianId,
                        'work'      => $data['work_performed'],
                        'materials' => $data['materials_used'] !== '' ? $data['materials_used'] : null,
                        'cost'      => (float) $data['final_cost'],
                        'cdate'     => $data['completion_date'],
                        'obs'       => $data['observations'] !== '' ? $data['observations'] : null,
                    ]
                );
            }

            Database::execute(
                'UPDATE requests SET status = "completed", final_cost = :cost WHERE id = :req_id',
                ['req_id' => $requestId, 'cost' => (float) $data['final_cost']]
            );

            Appointment::completeByRequest($requestId);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

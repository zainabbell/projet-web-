<?php
declare(strict_types=1);

class MaintenancePlan
{
    public static function getByCustomer(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT mp.*,
                    p.label AS property_label, p.city AS property_city,
                    s.name AS service_name, c.name AS category_name
             FROM maintenance_plans mp
             INNER JOIN properties p ON p.id = mp.property_id
             INNER JOIN services s ON s.id = mp.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             WHERE mp.customer_id = :customer_id
             ORDER BY mp.next_due_date ASC',
            ['customer_id' => $customerId]
        );
    }

    public static function findByIdAndCustomer(int $id, int $customerId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM maintenance_plans WHERE id = :id AND customer_id = :customer_id LIMIT 1',
            ['id' => $id, 'customer_id' => $customerId]
        );
    }

    public static function create(int $customerId, array $data): int
    {
        $nextDue = (new DateTimeImmutable($data['last_done_date']))
            ->modify('+' . (int) $data['interval_months'] . ' months')
            ->format('Y-m-d');

        Database::execute(
            'INSERT INTO maintenance_plans (customer_id, property_id, service_id, title, interval_months, last_done_date, next_due_date, status, notes)
             VALUES (:customer_id, :property_id, :service_id, :title, :interval_months, :last_done_date, :next_due_date, "active", :notes)',
            [
                'customer_id'     => $customerId,
                'property_id'     => (int) $data['property_id'],
                'service_id'      => (int) $data['service_id'],
                'title'           => $data['title'],
                'interval_months' => (int) $data['interval_months'],
                'last_done_date'  => $data['last_done_date'],
                'next_due_date'   => $nextDue,
                'notes'           => $data['notes'] !== '' ? $data['notes'] : null,
            ]
        );
        return Database::lastInsertId();
    }

    public static function markCompletedCycle(int $id, int $customerId): void
    {
        $plan = self::findByIdAndCustomer($id, $customerId);
        if (!$plan) {
            return;
        }
        $today = date('Y-m-d');
        $nextDue = (new DateTimeImmutable($today))
            ->modify('+' . (int) $plan['interval_months'] . ' months')
            ->format('Y-m-d');

        Database::execute(
            'UPDATE maintenance_plans
             SET last_done_date = :last_done, next_due_date = :next_due, status = "active"
             WHERE id = :id AND customer_id = :customer_id',
            [
                'id'          => $id,
                'customer_id' => $customerId,
                'last_done'   => $today,
                'next_due'    => $nextDue,
            ]
        );
    }

    public static function deleteForCustomer(int $id, int $customerId): void
    {
        Database::execute(
            'DELETE FROM maintenance_plans WHERE id = :id AND customer_id = :customer_id',
            ['id' => $id, 'customer_id' => $customerId]
        );
    }
}

<?php
declare(strict_types=1);

class Property
{
    public static function getByUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT p.*,
                    COUNT(r.id) AS request_count
             FROM properties p
             LEFT JOIN requests r ON r.property_id = p.id
             WHERE p.user_id = :user_id
             GROUP BY p.id
             ORDER BY p.created_at DESC',
            ['user_id' => $userId]
        );
    }

    public static function findByIdAndUser(int $id, int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM properties WHERE id = :id AND user_id = :user_id LIMIT 1',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public static function create(int $userId, array $data): int
    {
        Database::execute(
            'INSERT INTO properties (user_id, label, property_type, address, city, notes)
             VALUES (:user_id, :label, :property_type, :address, :city, :notes)',
            [
                'user_id'       => $userId,
                'label'         => $data['label'],
                'property_type' => $data['property_type'],
                'address'       => $data['address'],
                'city'          => $data['city'],
                'notes'         => $data['notes'] !== '' ? $data['notes'] : null,
            ]
        );
        return Database::lastInsertId();
    }

    public static function updateForUser(int $id, int $userId, array $data): int
    {
        return Database::execute(
            'UPDATE properties
             SET label = :label, property_type = :property_type, address = :address, city = :city, notes = :notes
             WHERE id = :id AND user_id = :user_id',
            [
                'id'            => $id,
                'user_id'       => $userId,
                'label'         => $data['label'],
                'property_type' => $data['property_type'],
                'address'       => $data['address'],
                'city'          => $data['city'],
                'notes'         => $data['notes'] !== '' ? $data['notes'] : null,
            ]
        );
    }

    public static function hasDependentRecords(int $id): bool
    {
        $reqRow = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM requests WHERE property_id = :id',
            ['id' => $id]
        );
        $planRow = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM maintenance_plans WHERE property_id = :id',
            ['id' => $id]
        );
        return ((int) ($reqRow['cnt'] ?? 0) > 0) || ((int) ($planRow['cnt'] ?? 0) > 0);
    }

    public static function deleteForUser(int $id, int $userId): int
    {
        return Database::execute(
            'DELETE FROM properties WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM properties');
        return (int) ($row['cnt'] ?? 0);
    }
}

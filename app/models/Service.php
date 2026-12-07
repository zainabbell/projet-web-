<?php
declare(strict_types=1);

class Service
{
    public static function getAllCategories(): array
    {
        return Database::fetchAll(
            'SELECT c.*, COUNT(s.id) AS service_count
             FROM service_categories c
             LEFT JOIN services s ON s.category_id = c.id AND s.is_available = 1
             GROUP BY c.id
             ORDER BY c.id ASC'
        );
    }

    public static function getAllWithCategories(bool $onlyAvailable = false, ?int $categoryId = null): array
    {
        $sql = 'SELECT s.*, c.name AS category_name, c.slug AS category_slug, c.icon_name
                FROM services s
                INNER JOIN service_categories c ON c.id = s.category_id
                WHERE 1 = 1';
        $params = [];

        if ($onlyAvailable) {
            $sql .= ' AND s.is_available = 1';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND s.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $sql .= ' ORDER BY c.id ASC, s.name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT s.*, c.name AS category_name
             FROM services s
             INNER JOIN service_categories c ON c.id = s.category_id
             WHERE s.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO services (category_id, name, description, base_price, estimated_duration_min, is_available)
             VALUES (:category_id, :name, :description, :base_price, :estimated_duration_min, :is_available)',
            [
                'category_id'            => (int) $data['category_id'],
                'name'                   => $data['name'],
                'description'            => $data['description'],
                'base_price'             => (float) $data['base_price'],
                'estimated_duration_min' => (int) $data['estimated_duration_min'],
                'is_available'           => !empty($data['is_available']) ? 1 : 0,
            ]
        );
        return Database::lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        Database::execute(
            'UPDATE services
             SET category_id = :category_id,
                 name = :name,
                 description = :description,
                 base_price = :base_price,
                 estimated_duration_min = :estimated_duration_min,
                 is_available = :is_available
             WHERE id = :id',
            [
                'id'                     => $id,
                'category_id'            => (int) $data['category_id'],
                'name'                   => $data['name'],
                'description'            => $data['description'],
                'base_price'             => (float) $data['base_price'],
                'estimated_duration_min' => (int) $data['estimated_duration_min'],
                'is_available'           => !empty($data['is_available']) ? 1 : 0,
            ]
        );
    }

    public static function hasDependentRequests(int $id): bool
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM requests WHERE service_id = :id',
            ['id' => $id]
        );
        return (int) ($row['cnt'] ?? 0) > 0;
    }

    public static function deleteOrDeactivate(int $id): string
    {
        if (self::hasDependentRequests($id)) {
            Database::execute('UPDATE services SET is_available = 0 WHERE id = :id', ['id' => $id]);
            return 'deactivated';
        }
        Database::execute('DELETE FROM services WHERE id = :id', ['id' => $id]);
        return 'deleted';
    }
}

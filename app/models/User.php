<?php
declare(strict_types=1);

class User
{
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, full_name, email, password_hash, phone, role, is_active, created_at, updated_at
             FROM users WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT id, full_name, email, password_hash, phone, role, is_active, created_at
             FROM users WHERE email = :email LIMIT 1',
            ['email' => strtolower(trim($email))]
        );
    }

    public static function createCustomer(string $fullName, string $email, string $password, string $phone): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::execute(
            'INSERT INTO users (full_name, email, password_hash, phone, role, is_active)
             VALUES (:full_name, :email, :password_hash, :phone, :role, 1)',
            [
                'full_name'     => $fullName,
                'email'         => strtolower(trim($email)),
                'password_hash' => $hash,
                'phone'         => $phone,
                'role'          => 'customer', // Role enforced server-side
            ]
        );
        return Database::lastInsertId();
    }

    public static function createWithRole(string $fullName, string $email, string $password, string $phone, string $role): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::execute(
            'INSERT INTO users (full_name, email, password_hash, phone, role, is_active)
             VALUES (:full_name, :email, :password_hash, :phone, :role, 1)',
            [
                'full_name'     => $fullName,
                'email'         => strtolower(trim($email)),
                'password_hash' => $hash,
                'phone'         => $phone,
                'role'          => $role,
            ]
        );
        return Database::lastInsertId();
    }

    public static function updateProfile(int $userId, string $fullName, string $phone): void
    {
        Database::execute(
            'UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id',
            [
                'full_name' => $fullName,
                'phone'     => $phone,
                'id'        => $userId,
            ]
        );
    }

    public static function updatePassword(int $userId, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
            [
                'password_hash' => $hash,
                'id'            => $userId,
            ]
        );
    }

    public static function setActiveStatus(int $userId, int $isActive): void
    {
        Database::execute(
            'UPDATE users SET is_active = :is_active WHERE id = :id',
            [
                'is_active' => $isActive ? 1 : 0,
                'id'        => $userId,
            ]
        );
    }

    public static function getCustomersFiltered(string $search = '', string $statusFilter = ''): array
    {
        $sql = 'SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
                       COUNT(DISTINCT p.id) AS property_count,
                       COUNT(DISTINCT r.id) AS request_count
                FROM users u
                LEFT JOIN properties p ON p.user_id = u.id
                LEFT JOIN requests r ON r.customer_id = u.id
                WHERE u.role = :role';
        $params = ['role' => 'customer'];

        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE :search_name OR u.email LIKE :search_email OR u.phone LIKE :search_phone)';
            $term = '%' . $search . '%';
            $params['search_name'] = $term;
            $params['search_email'] = $term;
            $params['search_phone'] = $term;
        }

        if ($statusFilter === 'active') {
            $sql .= ' AND u.is_active = 1';
        } elseif ($statusFilter === 'inactive') {
            $sql .= ' AND u.is_active = 0';
        }

        $sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    public static function countByRole(string $role): int
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM users WHERE role = :role',
            ['role' => $role]
        );
        return (int) ($row['cnt'] ?? 0);
    }
}

<?php
declare(strict_types=1);

class Review
{
    public static function create(int $requestId, int $customerId, int $technicianId, int $rating, string $comment): void
    {
        Database::execute(
            'INSERT INTO reviews (request_id, customer_id, technician_id, rating, comment)
             VALUES (:request_id, :customer_id, :technician_id, :rating, :comment)',
            [
                'request_id'    => $requestId,
                'customer_id'   => $customerId,
                'technician_id' => $technicianId,
                'rating'        => $rating,
                'comment'       => $comment,
            ]
        );
    }

    public static function findByRequest(int $requestId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM reviews WHERE request_id = :request_id LIMIT 1',
            ['request_id' => $requestId]
        );
    }

    public static function getRecentPublic(int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT rv.rating, rv.comment, rv.created_at,
                    cu.full_name AS customer_name,
                    s.name AS service_name,
                    p.city AS property_city
             FROM reviews rv
             INNER JOIN users cu ON cu.id = rv.customer_id
             INNER JOIN requests r ON r.id = rv.request_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN properties p ON p.id = r.property_id
             ORDER BY rv.created_at DESC
             LIMIT :lim',
            ['lim' => $limit]
        );
    }
}

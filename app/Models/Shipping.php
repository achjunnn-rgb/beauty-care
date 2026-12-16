<?php
namespace App\Models;

class Shipping extends BaseModel
{
    public function all(): array
    {
        return $this->db->query("
            SELECT
                sr.*,
                c.type AS city_type,
                c.name AS city_name,
                CONCAT(c.type, ' ', c.name) AS city,
                p.name AS province_name
            FROM shipping_rates sr
            JOIN cities c ON c.id = sr.city_id
            JOIN provinces p ON p.id = c.province_id
            ORDER BY p.name ASC, c.name ASC, sr.label ASC
        ")->fetchAll();
    }

    public function allActive(): array
    {
        return $this->db->query("
            SELECT
                sr.id,
                sr.city_id,
                sr.label,
                sr.cost,
                sr.estimated_days,
                CONCAT(c.type, ' ', c.name) AS city,
                p.name AS province_name
            FROM shipping_rates sr
            JOIN cities c ON c.id = sr.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE sr.is_active = 1
            ORDER BY c.name ASC, sr.cost ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT sr.*, CONCAT(c.type, ' ', c.name) AS city, p.name AS province_name
            FROM shipping_rates sr
            JOIN cities c ON c.id = sr.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE sr.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function byCity(int $cityId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM shipping_rates WHERE city_id = ? AND is_active = 1 ORDER BY cost ASC');
        $stmt->execute([$cityId]);
        return $stmt->fetchAll();
    }

    public function create(int $cityId, string $label, float $cost, string $estimatedDays = '2-3 hari'): void
    {
        $stmt = $this->db->prepare('INSERT INTO shipping_rates(city_id, label, cost, estimated_days, is_active) VALUES(?,?,?,?,1)');
        $stmt->execute([$cityId, $label, $cost, $estimatedDays]);
    }

    public function update(int $id, int $cityId, string $label, float $cost, string $estimatedDays, int $isActive): void
    {
        $stmt = $this->db->prepare('UPDATE shipping_rates SET city_id=?, label=?, cost=?, estimated_days=?, is_active=? WHERE id=?');
        $stmt->execute([$cityId, $label, $cost, $estimatedDays, $isActive, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM shipping_rates WHERE id=?');
        $stmt->execute([$id]);
    }
}

<?php
namespace App\Models;

class Region extends BaseModel
{
    public function provinces(): array
    {
        return $this->db->query('SELECT id, code, name FROM provinces ORDER BY name ASC')->fetchAll();
    }

    public function citiesWithProvince(): array
    {
        return $this->db->query("
            SELECT
                c.id,
                c.province_id,
                c.type,
                c.name,
                CONCAT(c.type, ' ', c.name) AS full_name,
                p.name AS province_name
            FROM cities c
            JOIN provinces p ON p.id = c.province_id
            ORDER BY p.name ASC, c.type ASC, c.name ASC
        ")->fetchAll();
    }

    public function citiesByProvince(int $provinceId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, province_id, type, name, CONCAT(type, ' ', name) AS full_name
            FROM cities
            WHERE province_id = ?
            ORDER BY type ASC, name ASC
        ");
        $stmt->execute([$provinceId]);
        return $stmt->fetchAll();
    }

    public function districtsAll(): array
    {
        return $this->db->query("
            SELECT
                d.id,
                d.city_id,
                d.name,
                d.postal_code,
                c.province_id,
                CONCAT(c.type, ' ', c.name) AS city_full_name,
                p.name AS province_name
            FROM districts d
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            ORDER BY p.name ASC, c.name ASC, d.name ASC
        ")->fetchAll();
    }

    public function findDistrictDetail(int $districtId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                d.id AS district_id,
                d.name AS district_name,
                d.postal_code,
                c.id AS city_id,
                c.type AS city_type,
                c.name AS city_name,
                CONCAT(c.type, ' ', c.name) AS city_full_name,
                p.id AS province_id,
                p.name AS province_name
            FROM districts d
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$districtId]);
        return $stmt->fetch() ?: null;
    }

    public function findByPostalCode(string $postalCode): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                d.id AS district_id,
                d.name AS district_name,
                d.postal_code,
                c.id AS city_id,
                c.type AS city_type,
                c.name AS city_name,
                CONCAT(c.type, ' ', c.name) AS city_full_name,
                p.id AS province_id,
                p.name AS province_name
            FROM districts d
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE d.postal_code = ?
            LIMIT 1
        ");
        $stmt->execute([$postalCode]);
        return $stmt->fetch() ?: null;
    }

    public function frontendTree(): array
    {
        return [
            'provinces' => $this->provinces(),
            'cities' => $this->citiesWithProvince(),
            'districts' => $this->districtsAll(),
        ];
    }
}

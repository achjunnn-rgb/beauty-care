<?php
namespace App\Models;

class Address extends BaseModel
{
    public function byUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                a.*,
                d.name AS district_name,
                d.postal_code,
                c.id AS city_id,
                c.type AS city_type,
                c.name AS city_name,
                CONCAT(c.type, ' ', c.name) AS city,
                p.id AS province_id,
                p.name AS province
            FROM addresses a
            JOIN districts d ON d.id = a.district_id
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE a.user_id = ?
            ORDER BY a.is_default DESC, a.id DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                a.*,
                d.name AS district_name,
                d.postal_code,
                c.id AS city_id,
                c.type AS city_type,
                c.name AS city_name,
                CONCAT(c.type, ' ', c.name) AS city,
                p.id AS province_id,
                p.name AS province
            FROM addresses a
            JOIN districts d ON d.id = a.district_id
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE a.id = ? AND a.user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function allForAdmin(): array
    {
        return $this->db->query("
            SELECT
                a.*,
                u.name AS user_name,
                u.email AS user_email,
                d.name AS district_name,
                d.postal_code,
                CONCAT(c.type, ' ', c.name) AS city,
                p.name AS province
            FROM addresses a
            JOIN users u ON u.id = a.user_id
            JOIN districts d ON d.id = a.district_id
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            ORDER BY FIELD(a.verification_status, 'pending', 'rejected', 'verified'), a.id DESC
        ")->fetchAll();
    }

    public function create(array $data): int
    {
        if (!empty($data['is_default'])) {
            $this->db->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')
                ->execute([$data['user_id']]);
        }

        $stmt = $this->db->prepare("
            INSERT INTO addresses(
                user_id, label, recipient_name, phone, district_id,
                address_line, landmark, notes, is_default,
                verification_status, is_verified, verification_note, verified_at
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $data['user_id'],
            $data['label'] ?? 'Rumah',
            $data['recipient_name'],
            $data['phone'],
            $data['district_id'],
            $data['address_line'],
            $data['landmark'] ?? '',
            $data['notes'] ?? '',
            $data['is_default'] ?? 0,
            $data['verification_status'] ?? 'verified',
            $data['is_verified'] ?? 1,
            $data['verification_note'] ?? null,
            $data['verified_at'] ?? date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateForUser(int $id, int $userId, array $data): void
    {
        if (!empty($data['is_default'])) {
            $this->db->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')
                ->execute([$userId]);
        }

        $stmt = $this->db->prepare("
            UPDATE addresses
            SET
                label = ?,
                recipient_name = ?,
                phone = ?,
                district_id = ?,
                address_line = ?,
                landmark = ?,
                notes = ?,
                is_default = ?,
                verification_status = ?,
                is_verified = ?,
                verification_note = ?,
                verified_at = ?,
                verified_by = NULL
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([
            $data['label'] ?? 'Rumah',
            $data['recipient_name'],
            $data['phone'],
            $data['district_id'],
            $data['address_line'],
            $data['landmark'] ?? '',
            $data['notes'] ?? '',
            $data['is_default'] ?? 0,
            $data['verification_status'] ?? 'verified',
            $data['is_verified'] ?? 1,
            $data['verification_note'] ?? null,
            $data['verified_at'] ?? date('Y-m-d H:i:s'),
            $id,
            $userId,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
    }
}

<?php
namespace App\Models;

use PDO;
use QueryValidator;
use Validator;

class Order extends BaseModel
{
    public function byUser(int $userId): array
    {
        $userId = Validator::positiveInt($userId, 'User');
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $id = Validator::positiveInt($id, 'Order');
        $userId = Validator::positiveInt($userId, 'User');
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function detail(int $id): ?array
    {
        $id = Validator::positiveInt($id, 'Order');
        $stmt = $this->db->prepare("
            SELECT o.*,
                   u.name AS user_name,
                   u.email,
                   COALESCE(o.recipient_name_snapshot, a.recipient_name) AS recipient_name,
                   COALESCE(o.phone_snapshot, a.phone) AS phone,
                   COALESCE(o.address_line_snapshot, a.address_line) AS address_line,
                   COALESCE(o.district_snapshot, d.name) AS district_name,
                   COALESCE(o.city_snapshot, CONCAT(c.type, ' ', c.name)) AS city,
                   COALESCE(o.province_snapshot, p.name) AS province,
                   COALESCE(o.postal_code_snapshot, d.postal_code) AS postal_code
            FROM orders o
            JOIN users u ON u.id = o.user_id
            LEFT JOIN addresses a ON a.id = o.address_id
            LEFT JOIN districts d ON d.id = a.district_id
            LEFT JOIN cities c ON c.id = d.city_id
            LEFT JOIN provinces p ON p.id = c.province_id
            WHERE o.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function paginate(string $status = '', int $page = 1, int $limit = 10): array
    {
        $pg = QueryValidator::boundedPagination($page, $limit, 50);
        $allowed = ['', 'new', 'processed', 'shipped', 'in_transit', 'completed', 'cancelled'];
        $status = Validator::enum($status, $allowed, 'Status Order');

        $where = $status ? ' WHERE o.order_status = ? ' : '';
        $params = $status ? [$status] : [];

        $countStmt = $this->db->prepare("SELECT COUNT(*) total FROM orders o $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetch()['total'];

        $stmt = $this->db->prepare("
            SELECT o.*, u.name AS user_name
            FROM orders o
            JOIN users u ON u.id = o.user_id
            $where
            ORDER BY o.id DESC
            LIMIT ? OFFSET ?
        ");
        $idx = 1;
        foreach ($params as $val) {
            $stmt->bindValue($idx++, $val);
        }
        $stmt->bindValue($idx++, $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $pg['limit'])),
        ];
    }

    public function find($id)
    {
        $id = Validator::positiveInt($id, 'Order');
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateStatus($id, $status)
    {
        $id = Validator::positiveInt($id, 'Order');
        $status = Validator::enum($status, ['new', 'processed', 'shipped', 'in_transit', 'completed', 'cancelled'], 'Status Order');
        $stmt = $this->db->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }
}

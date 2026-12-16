<?php
namespace App\Models;

class Brand extends BaseModel
{
    public function all(): array
    {
        return $this->db->query('SELECT * FROM brands ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM brands WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $description = ''): void
    {
        $stmt = $this->db->prepare('INSERT INTO brands(name, description) VALUES(?, ?)');
        $stmt->execute([$name, $description]);
    }

    public function update(int $id, string $name, string $description = ''): void
    {
        $stmt = $this->db->prepare('UPDATE brands SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$name, $description, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM brands WHERE id = ?');
        $stmt->execute([$id]);
    }
}

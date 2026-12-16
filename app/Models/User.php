<?php
namespace App\Models;

class User extends BaseModel
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmailOrUsername(string $identifier): ?array
    {
        $clean = strtolower(trim($identifier));
        $stmt = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1');
        $stmt->execute([$clean, $clean]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users(name, username, email, phone, gender, birth_date, skin_type, password, role) VALUES(?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $data['name'],
            $data['username'] ?? null,
            strtolower($data['email']),
            $data['phone'] ?? null,
            $data['gender'] ?? null,
            $data['birth_date'] ?? null,
            $data['skin_type'] ?? null,
            $data['password'],
            $data['role'] ?? 'user',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET name = ?, username = ?, email = ?, phone = ?, gender = ?, birth_date = ?, skin_type = ? WHERE id = ? LIMIT 1'
        );
        return $stmt->execute([
            $data['name'],
            $data['username'],
            strtolower($data['email']),
            $data['phone'],
            $data['gender'],
            $data['birth_date'],
            $data['skin_type'],
            $id,
        ]);
    }

    public function allUsers(): array
    {
        return $this->db->query("SELECT * FROM users WHERE role = 'user' ORDER BY id DESC")->fetchAll();
    }

    public function saveResetToken(string $email, string $tokenHash, string $expiresAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE email = ? LIMIT 1'
        );
        return $stmt->execute([$tokenHash, $expiresAt, strtolower(trim($email))]);
    }

    public function findByValidResetToken(string $token): ?array
    {
        $tokenHash = hash('sha256', $token);
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE reset_token = ? AND reset_expires_at >= NOW() LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        return $stmt->fetch() ?: null;
    }

    public function updatePassword(int $id, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ? LIMIT 1'
        );
        return $stmt->execute([$hashedPassword, $id]);
    }
}

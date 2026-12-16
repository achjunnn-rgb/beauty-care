<?php
namespace App\Controllers;

use App\Models\User;
use ValidationException;
use Validator;

class AuthController
{
    private User $users;

    public function __construct($pdo)
    {
        $this->users = new User($pdo);
    }

    public function attemptLogin(string $identifier, string $password, string $requiredRole = 'user'): array
    {
        try {
            $cleanId = Validator::requiredString($identifier, 'Email/Username', 3, 100);
            $cleanPass = Validator::requiredString($password, 'Password', 1, 255);
        } catch (ValidationException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        if ($requiredRole === 'admin') {
            $user = $this->users->findByEmail($cleanId);
        } else {
            $user = $this->users->findByEmailOrUsername($cleanId);
        }

        if (!$user || !password_verify($cleanPass, $user['password'])) {
            return ['ok' => false, 'error' => 'Email/username atau password salah.'];
        }

        if (($user['role'] ?? 'user') !== $requiredRole) {
            if ($requiredRole === 'user') {
                return ['ok' => false, 'error' => 'Akun admin tidak dapat login di halaman pelanggan.'];
            }
            return ['ok' => false, 'error' => 'Akun ini tidak memiliki akses administrator.'];
        }

        session_regenerate_id(true);
        unset($user['password'], $user['reset_token'], $user['reset_expires_at']);
        $_SESSION['user'] = $user;

        return ['ok' => true, 'error' => null];
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $cleanEmail = Validator::email($email);
        $user = $this->users->findByEmail($cleanEmail);
        if (!$user || ($user['role'] ?? '') !== 'user') {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        return $this->users->saveResetToken($cleanEmail, $tokenHash, $expiresAt) ? $token : null;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $cleanToken = Validator::token($token, 'Token reset password');
        Validator::password($newPassword, 8);

        $user = $this->users->findByValidResetToken($cleanToken);
        if (!$user || ($user['role'] ?? '') !== 'user') {
            return false;
        }

        return $this->users->updatePassword(
            (int) $user['id'],
            password_hash($newPassword, PASSWORD_DEFAULT)
        );
    }
}

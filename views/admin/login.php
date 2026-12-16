<?php
use App\Controllers\AuthController;

admin_guest_only();
$title = 'Login Administrator';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    flash_old(['email' => $email]);

    try {
        $cleanEmail = Validator::email($email, 'Email Admin');
        $auth = new AuthController($pdo);
        $result = $auth->attemptLogin($cleanEmail, $password, 'admin');

        if ($result['ok']) {
            consume_old();
            admin_log('Login administrator', ['email' => $cleanEmail]);
            flash('success', 'Login administrator berhasil.');
            redirect('/admin/dashboard');
        }

        flash('error', $result['error'] ?? 'Email atau password admin salah.');
    } catch (ValidationException $e) {
        flash('error', $e->getMessage());
    }

    redirect('/admin/login');
}

require BASE_PATH . '/views/layouts/header.php';
?>
<section class="auth-page">
    <div class="auth-card auth-card-wide">
        <div class="auth-visual" style="background:linear-gradient(135deg,#182136 0%,#312e81 60%,#ec148c 100%);">
            <span class="auth-badge"><i class="fa-solid fa-shield-halved"></i> Portal Khusus Administrator</span>
            <h1>Admin <span>Portal</span></h1>
            <p>
                Halaman masuk terpisah khusus pengelola Beauty Care untuk memantau pesanan,
                verifikasi pembayaran, verifikasi alamat, manajemen wilayah kode pos, dan stok produk.
            </p>
            <div class="auth-steps">
                <div>
                    <span><i class="fa-solid fa-lock"></i></span>
                    <p>Autentikasi khusus akun dengan role administrator</p>
                </div>
                <div>
                    <span><i class="fa-solid fa-clipboard-check"></i></span>
                    <p>Setiap aktivitas admin tercatat otomatis dalam log sistem</p>
                </div>
            </div>
        </div>

        <div class="auth-form-panel">
            <h2>Login Admin</h2>
            <p class="auth-muted">Masukkan kredensial administrator Anda.</p>

            <form method="post" class="auth-form">
                <?= csrf_input() ?>

                <label for="admin_email">Email Administrator</label>
                <div class="input-icon-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input id="admin_email" type="email" name="email" value="<?= e(old('email')) ?>" placeholder="admin@glowe.test" required autocomplete="email">
                </div>

                <label for="admin_password">Password</label>
                <div class="input-icon-wrap has-toggle">
                    <i class="fa-solid fa-key"></i>
                    <input id="admin_password" type="password" name="password" placeholder="Masukkan password admin" required autocomplete="current-password">
                    <button class="password-toggle" type="button" data-target="admin_password" aria-label="Lihat password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <button class="btn auth-submit" type="submit">Masuk ke Dashboard Admin</button>
            </form>

            <div class="auth-help-box">
                <i class="fa-solid fa-circle-info"></i>
                <span>Pelanggan biasa silakan login melalui <a href="<?= BASE_URL ?>/login" style="text-decoration:underline;">Halaman Login Pelanggan</a>.</span>
            </div>
        </div>
    </div>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

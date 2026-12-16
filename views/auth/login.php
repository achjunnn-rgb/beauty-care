<?php
use App\Controllers\AuthController;

guest_only();
$title = 'Login Pelanggan';

$rawRedirect = trim((string) ($_GET['redirect'] ?? ($_POST['redirect'] ?? '')));
$safeRedirect = '';
if ($rawRedirect !== '' && str_starts_with($rawRedirect, '/') && !str_starts_with($rawRedirect, '//') && !str_starts_with($rawRedirect, '/admin')) {
    $safeRedirect = $rawRedirect;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    flash_old(['email' => $identifier]);

    $auth = new AuthController($pdo);
    $result = $auth->attemptLogin($identifier, $password, 'user');

    if ($result['ok']) {
        consume_old();
        flash('success', 'Login berhasil. Selamat datang kembali!');
        redirect($safeRedirect !== '' ? $safeRedirect : '/user/dashboard');
    }

    flash('error', $result['error'] ?? 'Email atau password salah.');
    redirect($safeRedirect !== '' ? '/login?redirect=' . urlencode($safeRedirect) : '/login');
}

require BASE_PATH . '/views/layouts/header.php';
?>
<section class="auth-page">
    <div class="auth-card auth-card-wide">
        <div class="auth-visual">
            <span class="auth-badge"><i class="fa-solid fa-sparkles"></i> Beauty Care Member</span>
            <h1>Welcome <span>Back</span></h1>
            <p>
                Masuk ke akun Beauty Care kamu untuk melanjutkan belanja skincare favorit,
                melacak pesanan, dan mengelola alamat pengiriman terverifikasi.
            </p>
            <div class="auth-steps">
                <div>
                    <span>1</span>
                    <p>Pilih produk skincare sesuai tipe kulitmu</p>
                </div>
                <div>
                    <span>2</span>
                    <p>Checkout cepat dengan alamat & kode pos terverifikasi</p>
                </div>
                <div>
                    <span>3</span>
                    <p>Pantau resi pengiriman & unduh invoice resmi</p>
                </div>
            </div>
        </div>

        <div class="auth-form-panel">
            <h2>Login Pelanggan</h2>
            <p class="auth-muted">Gunakan email atau username terdaftar untuk masuk.</p>

            <form method="post" class="auth-form">
                <?= csrf_input() ?>
                <?php if ($safeRedirect !== ''): ?>
                    <input type="hidden" name="redirect" value="<?= e($safeRedirect) ?>">
                <?php endif; ?>

                <label for="login_email">Email atau Username</label>
                <div class="input-icon-wrap">
                    <i class="fa-regular fa-user"></i>
                    <input id="login_email" type="text" name="email" value="<?= e(old('email')) ?>" placeholder="nama@email.com atau username" required autocomplete="username">
                </div>

                <label for="login_password">Password</label>
                <div class="input-icon-wrap has-toggle">
                    <i class="fa-solid fa-lock"></i>
                    <input id="login_password" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                    <button class="password-toggle" type="button" data-target="login_password" aria-label="Lihat password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <p style="margin:4px 0 0;text-align:right;">
                    <a href="<?= BASE_URL ?>/forgot-password" style="color:var(--primary-dark);font-weight:600;">Lupa Password?</a>
                </p>

                <button class="btn auth-submit" type="submit">Masuk ke Akun</button>
            </form>

            <p class="auth-link-text">
                Belum punya akun? <a href="<?= BASE_URL ?>/register">Daftar Akun Lengkap</a>
            </p>
        </div>
    </div>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

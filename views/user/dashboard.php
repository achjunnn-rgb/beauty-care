<?php
use App\Models\User;

$title = 'Akun Saya';
require_login();

$userModel = new User($pdo);
$userId = current_user_id();
$user = $userModel->find($userId);

if (!$user) {
    session_unset();
    session_destroy();
    redirect('/login');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    flash_old($_POST);

    try {
        $name = Validator::personName($_POST['name'] ?? '', 'Nama Lengkap');
        $username = Validator::username($_POST['username'] ?? '');
        $email = Validator::email($_POST['email'] ?? '');
        $phone = Validator::phone($_POST['phone'] ?? '', 'No HP / WhatsApp');
        $gender = Validator::enum($_POST['gender'] ?? '', array_keys(gender_options()), 'Jenis Kelamin');
        $birthDate = Validator::birthDate($_POST['birth_date'] ?? '');
        $skinType = Validator::enum($_POST['skin_type'] ?? '', skin_type_options(), 'Tipe Kulit');

        QueryValidator::requireUnique($pdo, 'users', 'email', $email, 'Email', $userId);
        QueryValidator::requireUnique($pdo, 'users', 'username', $username, 'Username', $userId);

        $userModel->updateProfile($userId, [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
            'birth_date' => $birthDate,
            'skin_type' => $skinType,
        ]);

        $updated = $userModel->find($userId);
        if ($updated) {
            unset($updated['password'], $updated['reset_token'], $updated['reset_expires_at']);
            $_SESSION['user'] = $updated;
        }

        consume_old();
        flash('success', 'Profil akun berhasil diperbarui.');
        redirect('/user/dashboard');
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memperbarui profil.');
        redirect('/user/dashboard');
    }
}

$addrCountStmt = $pdo->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ? AND is_verified = 1");
$addrCountStmt->execute([$userId]);
$verifiedAddressCount = (int) $addrCountStmt->fetchColumn();

$orderCountStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$orderCountStmt->execute([$userId]);
$orderCount = (int) $orderCountStmt->fetchColumn();

require BASE_PATH . '/views/layouts/header.php';
?>
<?php require BASE_PATH . '/views/partials/user_subnav.php'; ?>
<h1>Halo, <?= e($user['name']) ?></h1>

<div class="grid two-cols" style="margin-bottom:24px;">
    <a class="card" href="<?= BASE_URL ?>/user/addresses">
        <h3><i class="fa-solid fa-location-dot" style="color:var(--primary);"></i> Kelola Alamat</h3>
        <p style="margin:0;"><?= $verifiedAddressCount ?> alamat terverifikasi siap untuk checkout.</p>
    </a>
    <a class="card" href="<?= BASE_URL ?>/user/orders">
        <h3><i class="fa-solid fa-bag-shopping" style="color:var(--primary);"></i> Pesanan Saya</h3>
        <p style="margin:0;"><?= $orderCount ?> total riwayat pesanan Anda.</p>
    </a>
</div>

<div class="card">
    <h2>Profil Akun Lengkap</h2>
    <p>Pastikan data akun dan profil kulit Anda selalu terbaru.</p>

    <form method="post" class="form-grid">
        <?= csrf_input() ?>

        <div class="form-row-2">
            <label>Nama Lengkap
                <input type="text" name="name" value="<?= e(old('name', $user['name'])) ?>" minlength="3" maxlength="100" required>
            </label>
            <label>Username
                <input type="text" name="username" value="<?= e(old('username', $user['username'] ?? '')) ?>" minlength="4" maxlength="30" pattern="[a-zA-Z0-9_.]+" required placeholder="Contoh: user_glowe">
            </label>
        </div>

        <div class="form-row-2">
            <label>Email
                <input type="email" name="email" value="<?= e(old('email', $user['email'])) ?>" required>
            </label>
            <label>Nomor HP / WhatsApp
                <input type="text" name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" required placeholder="081234567890">
            </label>
        </div>

        <div class="form-row-3">
            <label>Jenis Kelamin
                <select name="gender" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <?php foreach (gender_options() as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= old('gender', $user['gender'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Tanggal Lahir
                <input type="date" name="birth_date" value="<?= e(old('birth_date', $user['birth_date'] ?? '')) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" min="<?= date('Y-m-d', strtotime('-100 years')) ?>" required>
            </label>

            <label>Tipe Kulit
                <select name="skin_type" required>
                    <option value="">-- Pilih Tipe Kulit --</option>
                    <?php foreach (skin_type_options() as $skin): ?>
                        <option value="<?= e($skin) ?>" <?= old('skin_type', $user['skin_type'] ?? '') === $skin ? 'selected' : '' ?>><?= e($skin) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <button class="btn" type="submit">Simpan Perubahan Profil</button>
    </form>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

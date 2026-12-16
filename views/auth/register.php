<?php
use App\Models\Address;
use App\Models\Region;
use App\Models\User;

guest_only();
$title = 'Daftar Akun Lengkap';

$regionModel = new Region($pdo);
$regionTree = $regionModel->frontendTree();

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
        $password = Validator::password($_POST['password'] ?? '', 8);
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($password !== $confirm) {
            throw new ValidationException('Konfirmasi password tidak sama.');
        }

        // Uniqueness checks before insert
        QueryValidator::requireUnique($pdo, 'users', 'email', $email, 'Email');
        QueryValidator::requireUnique($pdo, 'users', 'username', $username, 'Username');

        // Verify primary address + normalized region + unique postal code
        $addrInput = [
            'label' => $_POST['address_label'] ?? 'Rumah',
            'recipient_name' => $name,
            'phone' => $phone,
            'province_id' => $_POST['province_id'] ?? 0,
            'city_id' => $_POST['city_id'] ?? 0,
            'district_id' => $_POST['district_id'] ?? 0,
            'postal_code' => $_POST['postal_code'] ?? '',
            'address_line' => $_POST['address_line'] ?? '',
            'landmark' => $_POST['landmark'] ?? '',
            'notes' => $_POST['notes'] ?? '',
            'is_default' => 1,
            'address_confirmed' => $_POST['address_confirmed'] ?? '',
        ];
        $verifiedAddr = QueryValidator::verifyAddressPayload($pdo, $addrInput, true);

        $pdo->beginTransaction();

        $userModel = new User($pdo);
        $userId = $userModel->create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
            'birth_date' => $birthDate,
            'skin_type' => $skinType,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);

        $addressModel = new Address($pdo);
        $addressModel->create([
            'user_id' => $userId,
            'label' => $verifiedAddr['label'],
            'recipient_name' => $verifiedAddr['recipient_name'],
            'phone' => $verifiedAddr['phone'],
            'district_id' => $verifiedAddr['district_id'],
            'address_line' => $verifiedAddr['address_line'],
            'landmark' => $verifiedAddr['landmark'],
            'notes' => $verifiedAddr['notes'],
            'is_default' => 1,
            'verification_status' => 'verified',
            'is_verified' => 1,
            'verification_note' => 'Terverifikasi saat pendaftaran (Kode Pos ' . $verifiedAddr['region']['postal_code'] . ')',
            'verified_at' => date('Y-m-d H:i:s'),
        ]);

        $pdo->commit();
        consume_old();
        flash('success', 'Pendaftaran akun lengkap berhasil! Alamat utama Anda sudah terverifikasi. Silakan login.');
        redirect('/login');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Terjadi kesalahan saat mendaftar. Silakan periksa kembali data Anda.');
        redirect('/register');
    }
}

$addrValues = [
    'label' => old('address_label', 'Rumah'),
    'province_id' => old('province_id', ''),
    'city_id' => old('city_id', ''),
    'district_id' => old('district_id', ''),
    'postal_code' => old('postal_code', ''),
    'address_line' => old('address_line', ''),
    'landmark' => old('landmark', ''),
    'notes' => old('notes', ''),
];

require BASE_PATH . '/views/layouts/header.php';
?>
<section class="register-section">
    <div class="card register-card">
        <div class="register-head">
            <span class="hero-badge"><i class="fa-solid fa-user-check"></i> Pendaftaran Akun Lengkap</span>
            <h1>Buat Akun Beauty Care</h1>
            <p>Lengkapi data akun, profil perawatan kulit, dan alamat pengiriman terverifikasi untuk mulai berbelanja.</p>
        </div>

        <form method="post" class="form-grid">
            <?= csrf_input() ?>

            <div class="form-section-box">
                <h3><i class="fa-solid fa-id-card"></i> 1. Informasi Akun</h3>
                <div class="form-row-2">
                    <label>Nama Lengkap
                        <input type="text" name="name" value="<?= e(old('name')) ?>" minlength="3" maxlength="100" required placeholder="Contoh: Siti Aisyah">
                    </label>
                    <label>Username
                        <input type="text" name="username" value="<?= e(old('username')) ?>" minlength="4" maxlength="30" pattern="[a-zA-Z0-9_.]+" required placeholder="Contoh: sitiaisyah_01">
                    </label>
                </div>

                <div class="form-row-2">
                    <label>Email
                        <input type="email" name="email" value="<?= e(old('email')) ?>" maxlength="100" required placeholder="nama@email.com">
                    </label>
                    <label>Nomor HP / WhatsApp
                        <input type="text" name="phone" value="<?= e(old('phone')) ?>" required placeholder="Contoh: 081234567890">
                    </label>
                </div>

                <div class="form-row-2">
                    <label>Password (min. 8 karakter, huruf & angka)
                        <div class="input-icon-wrap has-toggle">
                            <i class="fa-solid fa-lock"></i>
                            <input id="reg_password" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter kombinasi huruf & angka">
                            <button class="password-toggle" type="button" data-target="reg_password" aria-label="Lihat password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </label>
                    <label>Konfirmasi Password
                        <div class="input-icon-wrap has-toggle">
                            <i class="fa-solid fa-lock-open"></i>
                            <input id="reg_password_confirm" type="password" name="password_confirmation" minlength="8" required placeholder="Ulangi password">
                            <button class="password-toggle" type="button" data-target="reg_password_confirm" aria-label="Lihat password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </label>
                </div>
            </div>

            <div class="form-section-box">
                <h3><i class="fa-solid fa-spa"></i> 2. Profil Pribadi</h3>
                <div class="form-row-3">
                    <label>Jenis Kelamin
                        <select name="gender" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <?php foreach (gender_options() as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= old('gender') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>Tanggal Lahir
                        <input type="date" name="birth_date" value="<?= e(old('birth_date')) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" min="<?= date('Y-m-d', strtotime('-100 years')) ?>" required>
                    </label>

                    <label>Tipe Kulit
                        <select name="skin_type" required>
                            <option value="">-- Pilih Tipe Kulit --</option>
                            <?php foreach (skin_type_options() as $skin): ?>
                                <option value="<?= e($skin) ?>" <?= old('skin_type') === $skin ? 'selected' : '' ?>><?= e($skin) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>

            <div class="form-section-box">
                <h3><i class="fa-solid fa-location-dot"></i> 3. Alamat Pengiriman Utama & Verifikasi Wilayah</h3>
                <p style="margin-top:-4px;font-size:.92rem;">
                    Pilih Provinsi, Kota/Kabupaten, dan Kecamatan/Daerah lalu pastikan Kode Pos cocok dengan daerah pilihan Anda.
                </p>
                <?php
                $formIdPrefix = 'reg_addr';
                $showRecipientFields = false;
                $showDefaultToggle = false;
                require BASE_PATH . '/views/partials/address_region_fields.php';
                ?>
            </div>

            <div class="register-actions">
                <button class="btn" type="submit">Daftar & Verifikasi Akun</button>
                <p style="margin:0;">Sudah punya akun? <a href="<?= BASE_URL ?>/login" style="color:var(--primary-dark);font-weight:700;">Login di sini</a></p>
            </div>
        </form>
    </div>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

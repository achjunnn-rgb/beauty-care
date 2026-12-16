<?php

class ValidationException extends \InvalidArgumentException
{
}

class Validator
{
    public static function requiredString($value, string $field, int $min = 1, int $max = 255): string
    {
        $val = trim((string) ($value ?? ''));
        $len = mb_strlen($val, 'UTF-8');

        if ($len < $min) {
            throw new ValidationException(
                $min === 1
                    ? "$field wajib diisi."
                    : "$field minimal $min karakter."
            );
        }

        if ($len > $max) {
            throw new ValidationException("$field maksimal $max karakter.");
        }

        return $val;
    }

    public static function optionalString($value, string $field, int $max = 500): string
    {
        $val = trim((string) ($value ?? ''));
        if (mb_strlen($val, 'UTF-8') > $max) {
            throw new ValidationException("$field maksimal $max karakter.");
        }
        return $val;
    }

    public static function personName($value, string $field = 'Nama'): string
    {
        $val = self::requiredString($value, $field, 3, 100);
        if (!preg_match('/^[\p{L}\s.\'-]+$/u', $val)) {
            throw new ValidationException("$field hanya boleh berisi huruf, spasi, titik, apostrof, atau tanda hubung.");
        }
        return preg_replace('/\s+/', ' ', $val);
    }

    public static function username($value): string
    {
        $val = strtolower(self::requiredString($value, 'Username', 4, 30));
        if (!preg_match('/^[a-z0-9_.]{4,30}$/', $val)) {
            throw new ValidationException('Username hanya boleh berisi huruf kecil, angka, underscore (_), atau titik (.).');
        }
        return $val;
    }

    public static function email($value, string $field = 'Email'): string
    {
        $val = strtolower(self::requiredString($value, $field, 5, 100));
        if (!filter_var($val, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException("Format $field tidak valid.");
        }
        return $val;
    }

    public static function phone($value, string $field = 'Nomor HP'): string
    {
        $raw = trim((string) ($value ?? ''));
        $cleaned = preg_replace('/[\s\-\(\)]+/', '', $raw);

        if ($cleaned === '') {
            throw new ValidationException("$field wajib diisi.");
        }

        if (str_starts_with($cleaned, '+62')) {
            $cleaned = '0' . substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '62')) {
            $cleaned = '0' . substr($cleaned, 2);
        }

        if (!preg_match('/^08[1-9][0-9]{7,11}$/', $cleaned)) {
            throw new ValidationException("$field harus berupa nomor HP Indonesia yang valid (contoh: 081234567890, 10-14 digit).");
        }

        return $cleaned;
    }

    public static function password($value, int $min = 8): string
    {
        $val = (string) ($value ?? '');
        if (strlen($val) < $min) {
            throw new ValidationException("Password minimal $min karakter.");
        }
        if (!preg_match('/[A-Za-z]/', $val) || !preg_match('/[0-9]/', $val)) {
            throw new ValidationException('Password harus mengandung kombinasi huruf dan angka.');
        }
        return $val;
    }

    public static function date($value, string $field, ?string $minDate = null, ?string $maxDate = null): string
    {
        $val = self::requiredString($value, $field, 10, 10);
        $dt = \DateTime::createFromFormat('Y-m-d', $val);
        if (!$dt || $dt->format('Y-m-d') !== $val) {
            throw new ValidationException("Format $field tidak valid (YYYY-MM-DD).");
        }

        if ($minDate !== null && $val < $minDate) {
            throw new ValidationException("$field tidak boleh sebelum $minDate.");
        }
        if ($maxDate !== null && $val > $maxDate) {
            throw new ValidationException("$field tidak boleh melebihi $maxDate.");
        }

        return $val;
    }

    public static function birthDate($value): string
    {
        $max = date('Y-m-d', strtotime('-13 years'));
        $min = date('Y-m-d', strtotime('-100 years'));
        return self::date($value, 'Tanggal lahir', $min, $max);
    }

    public static function postalCode($value): string
    {
        $val = trim((string) ($value ?? ''));
        if (!preg_match('/^\d{5}$/', $val)) {
            throw new ValidationException('Kode pos harus terdiri dari 5 digit angka.');
        }
        return $val;
    }

    public static function addressLine($value): string
    {
        $val = self::requiredString($value, 'Alamat lengkap', 10, 500);
        $val = preg_replace('/\s+/', ' ', $val);

        if (preg_match('/^(.)\1{4,}$/u', str_replace(' ', '', $val))) {
            throw new ValidationException('Alamat lengkap tidak valid.');
        }

        $words = preg_split('/\s+/', $val);
        if (count($words) < 2) {
            throw new ValidationException('Alamat lengkap harus mencantumkan nama jalan/blok dan nomor atau keterangan lokasi yang jelas.');
        }

        return $val;
    }

    public static function positiveInt($value, string $field): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        $filtered = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($filtered === false) {
            throw new ValidationException("$field tidak valid.");
        }
        return (int) $filtered;
    }

    public static function nonNegativeInt($value, string $field): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        $filtered = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($filtered === false) {
            throw new ValidationException("$field harus berupa bilangan bulat >= 0.");
        }
        return (int) $filtered;
    }

    public static function positiveFloat($value, string $field): float
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if (!is_numeric($value) || (float) $value <= 0) {
            throw new ValidationException("$field harus lebih besar dari 0.");
        }
        return (float) $value;
    }

    public static function nonNegativeFloat($value, string $field): float
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if (!is_numeric($value) || (float) $value < 0) {
            throw new ValidationException("$field tidak boleh bernilai negatif.");
        }
        return (float) $value;
    }

    public static function enum($value, array $allowed, string $field): string
    {
        $val = trim((string) ($value ?? ''));
        if (!in_array($val, $allowed, true)) {
            throw new ValidationException("Pilihan $field tidak valid.");
        }
        return $val;
    }

    public static function slug($value, string $field = 'Slug'): string
    {
        $val = trim((string) ($value ?? ''));
        if ($val === '' || !preg_match('/^[a-z0-9-]+$/i', $val)) {
            throw new ValidationException("$field produk tidak valid.");
        }
        return $val;
    }

    public static function token($value, string $field = 'Token'): string
    {
        $val = trim((string) ($value ?? ''));
        if ($val === '' || !preg_match('/^[a-f0-9]{64}$/i', $val)) {
            throw new ValidationException("$field tidak valid.");
        }
        return $val;
    }
}

class QueryValidator
{
    private const ALLOWED_TABLES = [
        'users' => ['id', 'email', 'username'],
        'provinces' => ['id', 'code', 'name'],
        'cities' => ['id', 'name'],
        'districts' => ['id', 'postal_code', 'name'],
        'addresses' => ['id'],
        'brands' => ['id', 'name'],
        'categories' => ['id', 'name'],
        'products' => ['id', 'slug', 'sku'],
        'product_images' => ['id'],
        'orders' => ['id', 'order_code'],
        'order_items' => ['id'],
        'payment_confirmations' => ['id'],
        'shipping_rates' => ['id'],
        'carts' => ['id'],
        'cart_items' => ['id'],
        'invoices' => ['id', 'invoice_number'],
        'stock_movements' => ['id'],
        'settings' => ['id', 'setting_key'],
        'admin_logs' => ['id'],
    ];

    public static function requireExists(PDO $pdo, string $table, int $id, string $label): array
    {
        if (!isset(self::ALLOWED_TABLES[$table])) {
            throw new \InvalidArgumentException("Tabel tidak diizinkan: $table");
        }
        $id = Validator::positiveInt($id, $label);
        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new ValidationException("$label tidak ditemukan.");
        }
        return $row;
    }

    public static function requireOwned(PDO $pdo, string $table, int $id, int $userId, string $label): array
    {
        if (!isset(self::ALLOWED_TABLES[$table])) {
            throw new \InvalidArgumentException("Tabel tidak diizinkan: $table");
        }
        $id = Validator::positiveInt($id, $label);
        $userId = Validator::positiveInt($userId, 'User');
        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ? AND user_id = ? LIMIT 1");
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new ValidationException("$label tidak ditemukan atau bukan milik Anda.");
        }
        return $row;
    }

    public static function requireUnique(
        PDO $pdo,
        string $table,
        string $column,
        $value,
        string $label,
        ?int $ignoreId = null
    ): void {
        if (!isset(self::ALLOWED_TABLES[$table]) || !in_array($column, self::ALLOWED_TABLES[$table], true)) {
            throw new \InvalidArgumentException("Kolom/tabel tidak diizinkan: $table.$column");
        }

        if ($ignoreId !== null && $ignoreId > 0) {
            $stmt = $pdo->prepare("SELECT id FROM `$table` WHERE `$column` = ? AND id <> ? LIMIT 1");
            $stmt->execute([$value, $ignoreId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM `$table` WHERE `$column` = ? LIMIT 1");
            $stmt->execute([$value]);
        }

        if ($stmt->fetch()) {
            throw new ValidationException("$label sudah terdaftar dan harus unik.");
        }
    }

    public static function requireNoDependents(
        PDO $pdo,
        string $table,
        string $fkColumn,
        int $id,
        string $message
    ): void {
        if (!isset(self::ALLOWED_TABLES[$table]) || !preg_match('/^[a-z_]+$/', $fkColumn)) {
            throw new \InvalidArgumentException("Tabel/kolom relasi tidak valid.");
        }
        $id = Validator::positiveInt($id, 'ID');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$fkColumn` = ?");
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new ValidationException($message);
        }
    }

    public static function verifyRegionHierarchy(
        PDO $pdo,
        int $provinceId,
        int $cityId,
        int $districtId,
        string $postalCode
    ): array {
        $provinceId = Validator::positiveInt($provinceId, 'Provinsi');
        $cityId = Validator::positiveInt($cityId, 'Kota/Kabupaten');
        $districtId = Validator::positiveInt($districtId, 'Kecamatan/Daerah');
        $postalCode = Validator::postalCode($postalCode);

        $stmt = $pdo->prepare("
            SELECT
                d.id AS district_id,
                d.name AS district_name,
                d.postal_code,
                c.id AS city_id,
                c.type AS city_type,
                c.name AS city_name,
                p.id AS province_id,
                p.name AS province_name
            FROM districts d
            JOIN cities c ON c.id = d.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$districtId]);
        $region = $stmt->fetch();

        if (!$region) {
            throw new ValidationException('Kecamatan/daerah yang dipilih tidak valid.');
        }

        if ((int) $region['city_id'] !== $cityId || (int) $region['province_id'] !== $provinceId) {
            throw new ValidationException('Verifikasi wilayah gagal: Provinsi, Kota/Kabupaten, dan Kecamatan/Daerah tidak sesuai.');
        }

        if ($region['postal_code'] !== $postalCode) {
            // Check if the entered postal code belongs to another district for clearer feedback
            $otherStmt = $pdo->prepare("
                SELECT d.name AS district_name, CONCAT(c.type, ' ', c.name) AS city_full
                FROM districts d
                JOIN cities c ON c.id = d.city_id
                WHERE d.postal_code = ?
                LIMIT 1
            ");
            $otherStmt->execute([$postalCode]);
            $other = $otherStmt->fetch();

            if ($other) {
                throw new ValidationException(
                    "Verifikasi kode pos gagal: Kode pos $postalCode milik daerah {$other['district_name']}, {$other['city_full']}. Kode pos untuk {$region['district_name']} adalah {$region['postal_code']}."
                );
            }

            throw new ValidationException(
                "Verifikasi kode pos gagal: Kode pos untuk {$region['district_name']} harus {$region['postal_code']}."
            );
        }

        return $region;
    }

    public static function verifyAddressPayload(PDO $pdo, array $input, bool $requireConfirmCheck = true): array
    {
        if ($requireConfirmCheck && empty($input['address_confirmed'])) {
            throw new ValidationException('Silakan centang konfirmasi verifikasi bahwa alamat dan kode pos sudah sesuai.');
        }

        $label = Validator::enum($input['label'] ?? 'Rumah', address_label_options(), 'Label Alamat');
        $recipientName = Validator::personName($input['recipient_name'] ?? '', 'Nama Penerima');
        $phone = Validator::phone($input['phone'] ?? '', 'No HP Penerima');
        $provinceId = Validator::positiveInt($input['province_id'] ?? 0, 'Provinsi');
        $cityId = Validator::positiveInt($input['city_id'] ?? 0, 'Kota/Kabupaten');
        $districtId = Validator::positiveInt($input['district_id'] ?? 0, 'Kecamatan/Daerah');
        $postalCode = Validator::postalCode($input['postal_code'] ?? '');
        $addressLine = Validator::addressLine($input['address_line'] ?? '');
        $landmark = Validator::optionalString($input['landmark'] ?? '', 'Patokan Lokasi', 150);
        $notes = Validator::optionalString($input['notes'] ?? '', 'Catatan', 255);

        $region = self::verifyRegionHierarchy($pdo, $provinceId, $cityId, $districtId, $postalCode);

        return [
            'label' => $label,
            'recipient_name' => $recipientName,
            'phone' => $phone,
            'district_id' => $districtId,
            'address_line' => $addressLine,
            'landmark' => $landmark,
            'notes' => $notes,
            'is_default' => !empty($input['is_default']) ? 1 : 0,
            'region' => $region,
        ];
    }

    public static function verifiedAddressForUser(PDO $pdo, int $addressId, int $userId): array
    {
        $addressId = Validator::positiveInt($addressId, 'Alamat');
        $userId = Validator::positiveInt($userId, 'User');

        $stmt = $pdo->prepare("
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
        $stmt->execute([$addressId, $userId]);
        $address = $stmt->fetch();

        if (!$address) {
            throw new ValidationException('Alamat tidak ditemukan atau bukan milik Anda.');
        }

        if ((int) $address['is_verified'] !== 1 || ($address['verification_status'] ?? '') !== 'verified') {
            throw new ValidationException('Alamat belum terverifikasi. Silakan edit dan verifikasi alamat terlebih dahulu sebelum checkout.');
        }

        return $address;
    }

    public static function boundedPagination($page, int $limit = 10, int $maxLimit = 50): array
    {
        $p = max(1, (int) $page);
        $l = max(1, min($limit, $maxLimit));
        return [
            'page' => $p,
            'limit' => $l,
            'offset' => ($p - 1) * $l,
        ];
    }
}

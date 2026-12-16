<?php
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/app/helpers/security.php';
require_once BASE_PATH . '/app/helpers/formatter.php';
require_once BASE_PATH . '/app/helpers/middleware.php';
require_once BASE_PATH . '/app/helpers/validation.php';

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('/login');
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        redirect('/admin/login');
    }
    if (!is_admin()) {
        flash('error', 'Akses ditolak. Halaman ini khusus administrator.');
        redirect('/user/dashboard');
    }
}

function current_user_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function flash(string $key, ?string $value = null)
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function flash_old(array $data): void
{
    unset($data['password'], $data['password_confirmation'], $data['csrf_token']);
    $_SESSION['flash_old'] = $data;
}

function consume_old(): void
{
    unset($_SESSION['flash_old']);
}

function current_route(): string
{
    $url = $_GET['url'] ?? '/';
    $url = '/' . ltrim($url, '/');
    if ($url !== '/') {
        $url = rtrim($url, '/');
    }
    return $url === '' ? '/' : $url;
}

function nav_active(string ...$prefixes): string
{
    $current = current_route();
    foreach ($prefixes as $prefix) {
        if ($prefix === '/') {
            if ($current === '/') {
                return 'active';
            }
            continue;
        }
        if ($current === $prefix || str_starts_with($current, $prefix . '/')) {
            return 'active';
        }
    }
    return '';
}

function product_image_url(?string $image): string
{
    if (empty($image)) {
        return BASE_URL . '/assets/img/1.jpg';
    }
    if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
        return $image;
    }
    return BASE_URL . '/uploads/products/' . $image;
}

function payment_proof_url(?string $proof): string
{
    if (empty($proof)) {
        return '';
    }
    if (str_starts_with($proof, 'http://') || str_starts_with($proof, 'https://')) {
        return $proof;
    }
    return BASE_URL . '/uploads/payments/' . $proof;
}

function gender_options(): array
{
    return ['L' => 'Laki-laki', 'P' => 'Perempuan'];
}

function skin_type_options(): array
{
    return ['Normal', 'Kering', 'Berminyak', 'Kombinasi', 'Sensitif'];
}

function address_label_options(): array
{
    return ['Rumah', 'Kantor', 'Kos', 'Apartemen', 'Lainnya'];
}

function shipping_label_options(): array
{
    return ['Reguler', 'Express', 'Same Day', 'Kargo'];
}

function courier_options(): array
{
    return ['JNE', 'J&T Express', 'SiCepat', 'AnterAja', 'POS Indonesia', 'Ninja Xpress', 'ID Express', 'GoSend', 'GrabExpress'];
}

function shipping_service_options(): array
{
    return ['Reguler', 'Express', 'Next Day', 'Same Day', 'Kargo'];
}

function bank_options_by_method(string $method): array
{
    return match ($method) {
        'bank_transfer' => ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Danamon'],
        'ewallet' => ['DANA', 'OVO', 'GoPay', 'ShopeePay', 'LinkAja'],
        'qris' => ['QRIS'],
        default => ['Transfer Bank'],
    };
}

function slugify(string $text): string
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $converted = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text ?: 'item');
}

function cart_count(): int
{
    global $pdo;
    return \App\Services\CartService::count($pdo ?? null, current_user_id());
}

function cart_subtotal(): float
{
    global $pdo;
    return \App\Services\CartService::subtotal($pdo ?? null, current_user_id());
}

function whatsapp_order_url(string $orderCode, float $total): string
{
    $message = rawurlencode("Halo admin Glowé, saya ingin konfirmasi order $orderCode dengan total " . rupiah($total));
    return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . $message;
}

function delete_file_if_exists(string $path): void
{
    if ($path && file_exists($path) && is_file($path)) {
        @unlink($path);
    }
}

function order_status_badge(string $status): string
{
    $map = [
        'new' => 'badge badge-gray',
        'processed' => 'badge badge-blue',
        'shipped' => 'badge badge-purple',
        'in_transit' => 'badge badge-purple',
        'completed' => 'badge badge-green',
        'cancelled' => 'badge badge-red',
        'pending' => 'badge badge-yellow',
        'waiting_verification' => 'badge badge-yellow',
        'paid' => 'badge badge-green',
        'rejected' => 'badge badge-red',
        'verified' => 'badge badge-green',
        'inactive' => 'badge badge-red',
        'active' => 'badge badge-green',
    ];

    $class = $map[$status] ?? 'badge badge-gray';
    return '<span class="' . $class . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function admin_log(string $activity, array $context = []): void
{
    global $pdo;

    if (!is_admin() || !current_user_id()) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO admin_logs(admin_id, activity, context) VALUES(?,?,?)');
    $stmt->execute([
        current_user_id(),
        $activity,
        !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null
    ]);
}

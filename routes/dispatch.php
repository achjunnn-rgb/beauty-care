<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers/functions.php';
require_once __DIR__ . '/../routes/web.php';

$url = current_route();
$route = $routes[$url] ?? null;

if (!$route) {
    http_response_code(404);
    $title = '404 Not Found';
    require BASE_PATH . '/views/errors/404.php';
    exit;
}

$action = $route['action'] ?? '';

if ($action === 'logout') {
    $wasAdmin = is_admin();
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . ($wasAdmin ? '/admin/login' : '/login'));
    exit;
}

if ($action === 'admin_entry') {
    redirect(is_admin() ? '/admin/dashboard' : '/admin/login');
}

if ($action === 'order_confirm') {
    $controller = new \App\Controllers\OrderController($pdo);
    $controller->confirm();
    exit;
}

if ($action === 'order_cancel') {
    $controller = new \App\Controllers\OrderController($pdo);
    $controller->cancel();
    exit;
}

if ($action === 'region_verify') {
    header('Content-Type: application/json; charset=utf-8');
    $regionModel = new \App\Models\Region($pdo);
    $mode = trim($_GET['mode'] ?? 'verify');

    try {
        if ($mode === 'by_postal') {
            $postalCode = Validator::postalCode($_GET['postal_code'] ?? '');
            $found = $regionModel->findByPostalCode($postalCode);
            if (!$found) {
                echo json_encode(['ok' => false, 'message' => "Kode pos $postalCode tidak terdaftar di wilayah mana pun."]);
                exit;
            }
            $shipStmt = $pdo->prepare('SELECT id, label, cost, estimated_days FROM shipping_rates WHERE city_id = ? AND is_active = 1 ORDER BY cost ASC');
            $shipStmt->execute([(int) $found['city_id']]);
            $rates = $shipStmt->fetchAll();

            echo json_encode([
                'ok' => true,
                'region' => $found,
                'shipping_rates' => $rates,
                'message' => "Kode pos $postalCode cocok dengan Kec. {$found['district_name']}, {$found['city_full_name']}, {$found['province_name']}.",
            ]);
            exit;
        }

        $provinceId = Validator::positiveInt($_GET['province_id'] ?? 0, 'Provinsi');
        $cityId = Validator::positiveInt($_GET['city_id'] ?? 0, 'Kota/Kabupaten');
        $districtId = Validator::positiveInt($_GET['district_id'] ?? 0, 'Kecamatan/Daerah');
        $postalCode = Validator::postalCode($_GET['postal_code'] ?? '');

        $region = QueryValidator::verifyRegionHierarchy($pdo, $provinceId, $cityId, $districtId, $postalCode);
        $shipStmt = $pdo->prepare('SELECT id, label, cost, estimated_days FROM shipping_rates WHERE city_id = ? AND is_active = 1 ORDER BY cost ASC');
        $shipStmt->execute([(int) $region['city_id']]);
        $rates = $shipStmt->fetchAll();

        echo json_encode([
            'ok' => true,
            'region' => $region,
            'shipping_rates' => $rates,
            'message' => "Terverifikasi: Kec. {$region['district_name']}, {$region['city_type']} {$region['city_name']}, {$region['province_name']} ({$region['postal_code']}).",
        ]);
    } catch (Throwable $e) {
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ]);
    }
    exit;
}

$view = BASE_PATH . '/views/' . $route['view'] . '.php';
if (!file_exists($view)) {
    http_response_code(500);
    echo 'View tidak ditemukan.';
    exit;
}

require $view;

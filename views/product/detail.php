<?php
use App\Controllers\CartController;

$title = 'Product Detail';

try {
    $slug = Validator::slug($_GET['slug'] ?? '');
} catch (ValidationException $e) {
    flash('error', 'Produk tidak valid.');
    redirect('/products');
}

$stmt = $pdo->prepare("
    SELECT p.*, b.name AS brand_name, c.name AS category_name
    FROM products p
    JOIN brands b ON b.id = p.brand_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ?
    LIMIT 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Produk tidak ditemukan.');
    redirect('/products');
}

$isExpired = !empty($product['expired_date']) && strtotime($product['expired_date']) < strtotime(date('Y-m-d'));
$isInactive = (int) ($product['is_active'] ?? 0) !== 1;

$galleryStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
$galleryStmt->execute([(int) $product['id']]);
$gallery = $galleryStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    verify_csrf();

    try {
        if ($isInactive) {
            throw new ValidationException('Produk ini sedang tidak aktif.');
        }
        if ($isExpired) {
            throw new ValidationException('Produk ini sudah kadaluarsa dan tidak bisa dibeli.');
        }

        $qty = Validator::positiveInt($_POST['qty'] ?? 1, 'Jumlah');
        if ($qty > (int) $product['stock']) {
            $qty = (int) $product['stock'];
        }
        if ($qty <= 0) {
            throw new ValidationException('Stok produk tidak tersedia.');
        }

        (new CartController())->add($pdo, $product, $qty);
        flash('success', 'Produk ditambahkan ke keranjang.');
        redirect('/cart');
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal menambahkan produk.');
        redirect('/product?slug=' . urlencode($slug));
    }
}

$mainImage = product_image_url($product['image'] ?? null);
$allImages = [];
if (!empty($product['image'])) {
    $allImages[] = $mainImage;
}
foreach ($gallery as $img) {
    $url = product_image_url($img['image']);
    if (!in_array($url, $allImages, true)) {
        $allImages[] = $url;
    }
}

require BASE_PATH . '/views/layouts/header.php';
?>
<div style="margin-bottom:16px;">
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/products">← Kembali ke Katalog</a>
</div>

<div class="card detail-grid">
    <div>
        <img id="mainProductImage" class="detail-image" src="<?= e($mainImage) ?>" alt="<?= e($product['name']) ?>">

        <?php if (count($allImages) > 1): ?>
            <div class="gallery-grid">
                <?php foreach ($allImages as $idx => $imgUrl): ?>
                    <img
                        class="gallery-thumb <?= $idx === 0 ? 'active-thumb' : '' ?>"
                        src="<?= e($imgUrl) ?>"
                        alt="<?= e($product['name']) ?>"
                        onclick="switchDetailImage(this)"
                    >
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <h1><?= e($product['name']) ?></h1>
        <p>Brand: <strong><?= e($product['brand_name']) ?></strong> • Kategori: <strong><?= e($product['category_name']) ?></strong></p>
        <p>Stok: <strong><?= (int) $product['stock'] ?></strong></p>

        <?php if (!empty($product['expired_date'])): ?>
            <?php if ($isExpired): ?>
                <p style="color:#dc2626; font-weight:bold;">
                    Produk kadaluarsa: <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                </p>
            <?php else: ?>
                <p>
                    Tanggal Kadaluarsa: <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>

        <strong style="font-size:1.45rem;color:var(--primary);display:block;margin:8px 0;"><?= rupiah($product['price']) ?></strong>
        <div class="desc-box"><?= nl2br(e($product['description'])) ?></div>

        <?php if ($isExpired || $isInactive): ?>
            <p><button class="btn btn-danger" disabled><?= $isExpired ? 'Produk Kadaluarsa' : 'Produk Tidak Aktif' ?></button></p>
        <?php elseif ((int) $product['stock'] <= 0): ?>
            <p><button class="btn btn-danger" disabled>Stok Habis</button></p>
        <?php elseif (is_logged_in()): ?>
            <form method="post" class="inline-form">
                <?= csrf_input() ?>
                <input type="number" name="qty" min="1" max="<?= (int) $product['stock'] ?>" value="1" required style="width:90px;">
                <button class="btn" type="submit">Tambah ke Keranjang</button>
            </form>
        <?php else: ?>
            <p>
                <a class="btn" href="<?= BASE_URL ?>/login?redirect=<?= urlencode('/product?slug=' . $slug) ?>">
                    Login untuk Membeli
                </a>
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
function switchDetailImage(el) {
    const mainImg = document.getElementById('mainProductImage');
    if (mainImg && el && el.src) {
        mainImg.src = el.src;
    }
    document.querySelectorAll('.gallery-thumb').forEach(img => img.classList.remove('active-thumb'));
    if (el) el.classList.add('active-thumb');
}
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

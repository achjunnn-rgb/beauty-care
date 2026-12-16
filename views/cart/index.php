<?php
use App\Models\Cart;
use App\Models\CartItem;

$title = 'Cart';
require_login();

$cartModel = new Cart($pdo);
$cartItemModel = new CartItem($pdo);
$cart = $cartModel->getOrCreate(current_user_id());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $action = Validator::enum($_POST['action'] ?? '', ['update', 'remove'], 'Aksi Keranjang');
        $productId = Validator::positiveInt($_POST['id'] ?? 0, 'ID Produk');

        $productStmt = $pdo->prepare('SELECT id, stock, is_active, expired_date FROM products WHERE id = ? LIMIT 1');
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch();

        if ($action === 'update') {
            $isExpired = !empty($product['expired_date']) && $product['expired_date'] < date('Y-m-d');
            if (!$product || (int) $product['is_active'] !== 1 || $isExpired || (int) $product['stock'] <= 0) {
                $cartItemModel->remove((int) $cart['id'], $productId);
                throw new ValidationException('Produk tidak lagi tersedia dan telah dihapus dari keranjang.');
            }

            $qty = Validator::positiveInt($_POST['qty'] ?? 1, 'Qty');
            if ($qty > (int) $product['stock']) {
                $qty = (int) $product['stock'];
                flash('error', 'Jumlah melebihi stok tersedia. Qty disesuaikan.');
            } else {
                flash('success', 'Jumlah keranjang diperbarui.');
            }

            $cartItemModel->updateQty((int) $cart['id'], $productId, $qty, (int) $product['stock']);
        } elseif ($action === 'remove') {
            $cartItemModel->remove((int) $cart['id'], $productId);
            flash('success', 'Produk dihapus dari keranjang.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memperbarui keranjang.');
    }

    redirect('/cart');
}

$items = $cartItemModel->byCart((int) $cart['id']);
require BASE_PATH . '/views/layouts/header.php';
?>
<h1 style="margin-bottom:18px;">Keranjang Belanja</h1>

<?php if (!$items): ?>
    <div class="card" style="text-align:center;padding:40px 24px;">
        <p style="margin:0 0 18px;font-size:1.05rem;">Keranjang kamu masih kosong.</p>
        <a class="btn" href="<?= BASE_URL ?>/products">Mulai Belanja</a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Produk</th><th>Harga</th><th>Qty</th><th>Total</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <img src="<?= e(product_image_url($item['image'] ?? null)) ?>" alt="<?= e($item['name']) ?>" style="width:52px;height:52px;object-fit:cover;border-radius:10px;">
                            <div>
                                <a href="<?= BASE_URL ?>/product?slug=<?= e($item['slug']) ?>" style="font-weight:600;color:var(--dark);">
                                    <?= e($item['name']) ?>
                                </a>
                                <br><small style="color:#64748b;">Stok tersedia: <?= (int) $item['stock'] ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= rupiah($item['price_at_added']) ?></td>
                    <td>
                        <form method="post" class="inline-form">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int) $item['product_id'] ?>">
                            <input type="number" name="qty" min="1" max="<?= max(1, (int) ($item['stock'] ?? 1)) ?>" value="<?= (int) $item['qty'] ?>" required style="width:78px;">
                            <button class="btn btn-sm">Update</button>
                        </form>
                    </td>
                    <td><?= rupiah($item['line_total']) ?></td>
                    <td>
                        <form method="post">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="id" value="<?= (int) $item['product_id'] ?>">
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="cart-actions-bar">
            <h3 style="margin:0;">Subtotal: <?= rupiah(cart_subtotal()) ?></h3>
            <div class="inline-form">
                <a class="btn btn-outline" href="<?= BASE_URL ?>/products">Lanjut Belanja</a>
                <a class="btn" href="<?= BASE_URL ?>/checkout">Checkout</a>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

<?php
namespace App\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use PDO;
use ValidationException;
use Validator;

class CartController
{
    public function add(PDO $pdo, array $product, int $qty): void
    {
        if (empty($_SESSION['user']['id'])) {
            flash('error', 'Silakan login terlebih dahulu untuk menambahkan produk ke keranjang.');
            redirect('/login');
        }

        $productId = Validator::positiveInt($product['id'] ?? 0, 'Produk');
        $qty = Validator::positiveInt($qty, 'Jumlah');

        $stmt = $pdo->prepare('SELECT id, name, price, stock, is_active, expired_date FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $freshProduct = $stmt->fetch();

        if (!$freshProduct || (int) $freshProduct['is_active'] !== 1) {
            throw new ValidationException('Produk tidak tersedia atau sudah dinonaktifkan.');
        }

        if (!empty($freshProduct['expired_date']) && $freshProduct['expired_date'] < date('Y-m-d')) {
            throw new ValidationException('Produk ini sudah kadaluarsa dan tidak dapat dibeli.');
        }

        if ((int) $freshProduct['stock'] <= 0) {
            throw new ValidationException('Stok produk habis.');
        }

        $cartModel = new Cart($pdo);
        $cartItemModel = new CartItem($pdo);
        $cart = $cartModel->getOrCreate((int) $_SESSION['user']['id']);

        $qty = max(1, min($qty, (int) $freshProduct['stock']));
        $cartItemModel->upsert((int) $cart['id'], $freshProduct, $qty);
    }
}

<?php
namespace App\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use ValidationException;
use Validator;

class OrderController
{
    private Order $orders;
    private OrderItem $items;
    private \PDO $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->orders = new Order($pdo);
        $this->items = new OrderItem($pdo);
    }

    public function detail(int $id): ?array
    {
        $id = Validator::positiveInt($id, 'ID Pesanan');
        return $this->orders->detail($id);
    }

    public function items(int $id): array
    {
        $id = Validator::positiveInt($id, 'ID Pesanan');
        return $this->items->byOrder($id);
    }

    public function confirm()
    {
        require_login();
        verify_csrf();

        try {
            $orderId = Validator::positiveInt($_POST['order_id'] ?? 0, 'Pesanan');
            $userId = (int) current_user_id();

            $order = $this->orders->findForUser($orderId, $userId);
            if (!$order) {
                throw new ValidationException('Pesanan tidak ditemukan atau bukan milik kamu.');
            }

            if (!in_array($order['order_status'], ['shipped', 'in_transit'], true)) {
                throw new ValidationException('Pesanan belum bisa dikonfirmasi karena statusnya belum dikirim.');
            }

            if (!empty($order['received_confirmed_at'])) {
                throw new ValidationException('Pesanan ini sudah dikonfirmasi diterima sebelumnya.');
            }

            $stmt = $this->pdo->prepare("
                UPDATE orders
                SET order_status = 'completed', received_confirmed_at = NOW()
                WHERE id = ? AND user_id = ? AND order_status IN ('shipped', 'in_transit')
            ");
            $stmt->execute([$orderId, $userId]);

            flash('success', 'Pesanan berhasil dikonfirmasi. Status pesanan sudah berubah menjadi selesai.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }

        redirect('/user/orders');
    }

    public function cancel()
    {
        require_login();
        verify_csrf();

        try {
            $orderId = Validator::positiveInt($_POST['order_id'] ?? 0, 'Pesanan');
            $userId = (int) current_user_id();

            $order = $this->orders->findForUser($orderId, $userId);
            if (!$order) {
                throw new ValidationException('Pesanan tidak ditemukan atau bukan milik kamu.');
            }

            if ($order['order_status'] !== 'new' || $order['payment_status'] !== 'pending') {
                throw new ValidationException('Pesanan hanya dapat dibatalkan saat status masih baru dan belum dibayar.');
            }

            $orderItems = $this->items->byOrder($orderId);

            $this->pdo->beginTransaction();

            $upd = $this->pdo->prepare("
                UPDATE orders
                SET order_status = 'cancelled'
                WHERE id = ? AND user_id = ? AND order_status = 'new' AND payment_status = 'pending'
            ");
            $upd->execute([$orderId, $userId]);

            if ($upd->rowCount() === 0) {
                throw new ValidationException('Pesanan tidak lagi memenuhi syarat untuk dibatalkan.');
            }

            $restoreStock = $this->pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            $logMovement = $this->pdo->prepare("
                INSERT INTO stock_movements(product_id, movement_type, qty, note, created_by)
                VALUES(?, 'in', ?, ?, ?)
            ");

            foreach ($orderItems as $item) {
                $qty = (int) $item['qty'];
                $productId = (int) $item['product_id'];
                if ($qty > 0 && $productId > 0) {
                    $restoreStock->execute([$qty, $productId]);
                    $logMovement->execute([
                        $productId,
                        $qty,
                        'Pengembalian stok otomatis pembatalan order ' . $order['order_code'],
                        $userId,
                    ]);
                }
            }

            $this->pdo->commit();
            flash('success', 'Pesanan ' . $order['order_code'] . ' berhasil dibatalkan dan stok dikembalikan.');
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal membatalkan pesanan.');
        }

        redirect('/user/orders');
    }
}

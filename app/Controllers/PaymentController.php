<?php
namespace App\Controllers;

use PDO;
use QueryValidator;
use Validator;

class PaymentController
{
    public function verify(PDO $pdo, int $paymentId, int $adminId, string $notes = ''): void
    {
        $paymentId = Validator::positiveInt($paymentId, 'ID Pembayaran');
        $adminId = Validator::positiveInt($adminId, 'ID Admin');
        $notes = Validator::optionalString($notes, 'Catatan Admin', 500);

        $payment = QueryValidator::requireExists($pdo, 'payment_confirmations', $paymentId, 'Data Pembayaran');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("
                UPDATE payment_confirmations
                SET verification_status = 'verified', admin_notes = ?, verified_by = ?, verified_at = NOW()
                WHERE id = ?
            ")->execute([$notes, $adminId, $paymentId]);

            $pdo->prepare("
                UPDATE orders
                SET payment_status = 'paid',
                    order_status = CASE WHEN order_status = 'new' THEN 'processed' ELSE order_status END
                WHERE id = ?
            ")->execute([(int) $payment['order_id']]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function reject(PDO $pdo, int $paymentId, int $adminId, string $notes = ''): void
    {
        $paymentId = Validator::positiveInt($paymentId, 'ID Pembayaran');
        $adminId = Validator::positiveInt($adminId, 'ID Admin');
        $notes = Validator::optionalString($notes, 'Catatan Admin', 500);

        $payment = QueryValidator::requireExists($pdo, 'payment_confirmations', $paymentId, 'Data Pembayaran');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("
                UPDATE payment_confirmations
                SET verification_status = 'rejected', admin_notes = ?, verified_by = ?, verified_at = NOW()
                WHERE id = ?
            ")->execute([$notes, $adminId, $paymentId]);

            $pdo->prepare("UPDATE orders SET payment_status = 'rejected' WHERE id = ?")
                ->execute([(int) $payment['order_id']]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

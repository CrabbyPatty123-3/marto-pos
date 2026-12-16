<?php
// Repeatable professor demo: test-only constraint fails AFTER checkout deducts inventory.
require __DIR__.'/transaction-support.php';
$admin=tx_user(); $product=tx_product($admin); tx_add($admin,$product); tx_add($admin,$product);
$pay=array_replace(tx_payload($admin),['cash'=>'9999999.99']); $before=tx_snapshot($product,$pay['basket_id']);
echo "Database: marto_test only. Starting stock: {$before['stock']}; selling 2 units.\n";
// DDL is deliberately outside transaction(): MySQL DDL implicitly commits.
// This test-only PDO statement observer reads stock just before the failing payment.
// It needs no trigger privilege, server reconfiguration or application fault switch.
class RollbackProbeStatement extends PDOStatement {
    public static string $product;
    public static ?int $stock=null;
    public function execute(?array $params=null): bool {
        if (str_starts_with($this->queryString,'INSERT INTO payments(')) {
            self::$stock=(int)query('SELECT stock_qty FROM products WHERE id=?',[self::$product])->fetchColumn();
        }
        return parent::execute($params);
    }
}
RollbackProbeStatement::$product=$product;
db()->setAttribute(PDO::ATTR_STATEMENT_CLASS,[RollbackProbeStatement::class]);
db()->exec('ALTER TABLE payments ADD CONSTRAINT marto_demo_payment_failure CHECK(tendered_cents<>999999999)');
try {
    try { complete_sale($admin,$pay); throw new RuntimeException('Expected payment failure.'); }
    catch (PDOException $error) {
        tx_check(($error->errorInfo[1]??null)===3819,'The deliberate payment failure was reached');
        $reference=log_error($error);
        echo "Safe private log reference: $reference (no raw SQL sent to a browser).\n";
    }
} finally {
    db()->exec('ALTER TABLE payments DROP CHECK marto_demo_payment_failure');
    db()->setAttribute(PDO::ATTR_STATEMENT_CLASS,[PDOStatement::class]);
}
$during=RollbackProbeStatement::$stock;
$after=tx_snapshot($product,$pay['basket_id']);
echo "Stock observed inside failed checkout: $during; after ROLLBACK: {$after['stock']}.\n";
tx_check($during===$before['stock']-2,'Failure occurred after inventory deduction');
tx_check($after===$before,'Stock, sale/item/payment/refund/movement counts and basket all restored');
tx_check(!db()->inTransaction(),'Rollback released the transaction');
$sale=complete_sale($admin,$pay);
tx_check((int)one('SELECT stock_qty FROM products WHERE id=?',[$product])['stock_qty']===$before['stock']-2,'Successful retry COMMIT deducts stock');
tx_check((int)query('SELECT COUNT(*) FROM payments WHERE sale_id=?',[$sale])->fetchColumn()===1,'COMMIT retains one payment');
tx_check(complete_sale($admin,$pay)===$sale,'Retrying the same token returns the same receipt');
tx_check(!db()->inTransaction(),'Commit released the transaction');
echo 'Demo completed. Saved test receipt: '.sale_receipt($admin,$sale)['number'].". Local marto_v1 was never selected.\n";

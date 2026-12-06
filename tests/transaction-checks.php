<?php
require __DIR__.'/transaction-support.php';
$admin=tx_user();$product=tx_product($admin);tx_add($admin,$product);
$pay=tx_payload($admin);$sale=complete_sale($admin,$pay);
$item=one('SELECT * FROM sale_items WHERE sale_id=?',[$sale]);
$before=tx_snapshot($product,(int)$pay['basket_id']);
$refund=['sale_item_id'=>$item['id'],'quantity'=>1,'condition'=>'resalable','reason'=>'Rollback refund','request_token'=>bin2hex(random_bytes(16))];
db()->exec("ALTER TABLE stock_movements ADD CONSTRAINT test_refund_failure CHECK (product_id<>$product OR return_id IS NULL)");
try {
    try {return_item($admin,$refund);throw new RuntimeException('Expected refund failure');}catch(PDOException $e){}
} finally {db()->exec('ALTER TABLE stock_movements DROP CHECK test_refund_failure');}
tx_check(tx_snapshot($product,(int)$pay['basket_id'])===$before && (int)one('SELECT returned_qty FROM sale_items WHERE id=?',[$item['id']])['returned_qty']===0,'Failed refund restores stock, return count, sold-item return quantity and movements');
return_item($admin,$refund);return_item($admin,$refund);
tx_check((int)query('SELECT COUNT(*) FROM returns WHERE request_token=?',[$refund['request_token']])->fetchColumn()===1,'Successful refund commits exactly once');
$before=tx_snapshot($product,(int)$pay['basket_id']);
db()->exec("ALTER TABLE stock_movements ADD CONSTRAINT test_adjustment_failure CHECK (reason<>'Rollback adjustment')");
try {
    try {adjust_stock($admin,['product_id'=>$product,'quantity'=>2,'direction'=>'add','reason'=>'Rollback adjustment']);throw new RuntimeException('Expected adjustment failure');}catch(PDOException $e){}
} finally {db()->exec('ALTER TABLE stock_movements DROP CHECK test_adjustment_failure');}
tx_check(tx_snapshot($product,(int)$pay['basket_id'])===$before,'Failed stock movement restores the inventory update');
try {transaction(function() use($product) {query('UPDATE products SET stock_qty=0 WHERE id=?',[$product]);transaction(fn()=>null);});throw new RuntimeException('Expected nested transaction rejection');}catch(LogicException $e){}
tx_check(tx_snapshot($product,(int)$pay['basket_id'])===$before && !db()->inTransaction(),'Accidental nested transaction cannot commit an outer operation');
tx_add($admin,$product);$basket=tx_payload($admin);$counts=tx_snapshot($product,(int)$basket['basket_id']);
change_basket($admin,$basket+['operation'=>'clear']);
tx_check(json_decode(active_basket((int)$admin['id'])['items_json'],true)===[] && (int)query('SELECT COUNT(*) FROM sales')->fetchColumn()===$counts['sales'] && (int)query('SELECT COUNT(*) FROM payments')->fetchColumn()===$counts['payments'],'Cancelling a draft clears its basket without reversing completed history');
tx_check(!db()->inTransaction(),'All success and failure paths release their transaction');

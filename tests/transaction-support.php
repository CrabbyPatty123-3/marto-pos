<?php
// Shared helpers for CLI demonstrations/tests. Never run against the store database.
if (PHP_SAPI!=='cli' || getenv('MARTO_TEST_DATABASE')!=='marto_test') exit("Set MARTO_TEST_DATABASE=marto_test; CLI only.\n");
require_once __DIR__.'/../app/includes/bootstrap.php';
if (query('SELECT DATABASE()')->fetchColumn()!=='marto_test') exit("Wrong database.\n");
function tx_check(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$label);
    echo "PASS: $label\n";
}
function tx_payload(array $user): array {
    $b=active_basket($user['id']);
    return ['basket_id'=>$b['id'],'version'=>$b['version'],'token'=>$b['checkout_token'],'method'=>'Cash','cash'=>'100'];
}
function tx_user(string $role='admin'): array {
    $tag=bin2hex(random_bytes(6));
    $userId=new_key('USR'); query('INSERT INTO users(id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)',[$userId,'Transaction test '.$tag,$tag.'@marto.test',password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT),$role,'active']);
    $u=one('SELECT * FROM users WHERE id=?',[$userId]);
    open_shift($u,['opening'=>'100']);
    return $u;
}
function tx_product(array $u,int $stock=5): string {
    $cat=one('SELECT id FROM categories ORDER BY id LIMIT 1');
    $sku='TX-'.bin2hex(random_bytes(5));
    save_product($u,['name'=>'Transaction test product','sku'=>$sku,'unit_label'=>'piece','price'=>'10','category_id'=>$cat['id'],'low_stock'=>2,'active'=>1]);
    $id=one('SELECT id FROM products WHERE sku=?',[$sku])['id'];
    if ($stock) adjust_stock($u,['product_id'=>$id,'direction'=>'add','quantity'=>$stock,'reason'=>'Test opening stock']);
    return $id;
}
function tx_add(array $u,string $id): void { change_basket($u,tx_payload($u)+['operation'=>'add','product_id'=>$id]); }
function tx_snapshot(string $product,string $basket): array {
    $result=['stock'=>(int)one('SELECT stock_qty FROM products WHERE id=?',[$product])['stock_qty'],'basket'=>one('SELECT status,version,items_json FROM baskets WHERE id=?',[$basket])];
    foreach (['sales','sale_items','payments','returns','stock_movements'] as $table) $result[$table]=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    return $result;
}

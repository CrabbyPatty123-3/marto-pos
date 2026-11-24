<?php
// CLI only. Refuses any existing tables; never resets a live database.
if (PHP_SAPI !== 'cli') exit('Run this installer from a terminal.');
require_once __DIR__.'/../app/includes/bootstrap.php';
if (query('SHOW TABLES')->fetch()) { fwrite(STDERR,"Database is not empty. Installation stopped without changes.\n"); exit(1); }
require __DIR__.'/private-access.php';
if(production()) {
    $email=getenv('INITIAL_ADMIN_EMAIL')?:'';$password=getenv('INITIAL_ADMIN_PASSWORD')?:'';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<16 || strlen($password)>72 || shared_demo_password($password))throw new RuntimeException('Supply private initial admin credentials for CLI installation.');
    $accounts=[['Store Administrator',$email,$password,'admin']];
} elseif(getenv('MARTO_TEST_DATABASE')==='marto_test') {
    $accounts=[['Store Administrator','admin@marto.test','IsolatedAdminTest!Only','admin'],['Alex Santos','cashier@marto.test','IsolatedCashierTest!Only','cashier']];
} else {
    $accounts=[['Store Administrator','admin@marto.test',bin2hex(random_bytes(18)),'admin'],['Alex Santos','cashier@marto.test',bin2hex(random_bytes(18)),'cashier']];
    save_private_access(array_map(fn($u)=>['email'=>$u[1],'password'=>$u[2]],$accounts));
}
db()->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
transaction(function () use($accounts) {
    foreach ($accounts as $u) {
        query("INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,?,'active')",[$u[0],$u[1],password_hash($u[2],PASSWORD_DEFAULT),$u[3]]);
    }
    query('INSERT INTO settings VALUES(1,?,?)',['marto. neighborhood store','Barangay San Antonio · Philippines']);
    $categories=[];
    foreach (json_decode(file_get_contents(__DIR__.'/../database/seed-products.json'),true) as $p) {
        if (!isset($categories[$p['category']])) { query('INSERT INTO categories(name) VALUES(?)',[$p['category']]); $categories[$p['category']]=(int)db()->lastInsertId(); }
        query('INSERT INTO products(category_id,sku,name,unit_label,price_cents,stock_qty,art_kind,art_color,art_label) VALUES(?,?,?,?,?,?,?,?,?)',[$categories[$p['category']],$p['id'],$p['name'],$p['size'],$p['price'],$p['stock'],$p['kind'],$p['color'],$p['label']]);
        $id=(int)db()->lastInsertId();
        if ($p['stock']) query('INSERT INTO stock_movements(product_id,actor_id,quantity_delta,reason) VALUES(?,1,?,?)',[$id,$p['stock'],'Sample opening stock']);
    }
});
echo "Installed 12 sample products, four categories and private application accounts. No sales were fabricated.\n";

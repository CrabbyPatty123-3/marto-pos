<?php
if(PHP_SAPI!=='cli' || getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Test database only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
$action=$argv[1]??'';
if($action==='receipt') {
    $a=one("SELECT * FROM users WHERE email='admin@marto.test'");
    open_shift($a,['opening'=>'100']);$b=active_basket($a['id']);
    change_basket($a,['basket_id'=>$b['id'],'version'=>$b['version'],'operation'=>'add','product_id'=>one("SELECT id FROM products WHERE sku='BEV-001'")['id']]);$b=active_basket($a['id']);
    complete_sale($a,['basket_id'=>$b['id'],'version'=>$b['version'],'token'=>$b['checkout_token'],'method'=>'Cash','cash'=>'100']);
} elseif($action==='rotate') query("UPDATE users SET password_hash=? WHERE email='admin@marto.test'",[password_hash('ReplacementIsolated!Only',PASSWORD_DEFAULT)]);
elseif($action==='restore')query("UPDATE users SET password_hash=? WHERE email='admin@marto.test'",[password_hash('IsolatedAdminTest!Only',PASSWORD_DEFAULT)]);
else exit('Unknown fixture action.');
echo "Test fixture updated.\n";

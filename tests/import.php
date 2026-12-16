<?php
if(PHP_SAPI!=='cli'||getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Test database only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
if(query('SELECT DATABASE()')->fetchColumn()!=='marto_test')exit('Wrong database.');
db()->exec('SET FOREIGN_KEY_CHECKS=0');foreach(query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){if(!preg_match('/^[a-z_]+$/',$table))exit('Unexpected table.');db()->exec('DROP TABLE `'.$table.'`');}db()->exec('SET FOREIGN_KEY_CHECKS=1');
db()->exec(file_get_contents(__DIR__.'/../database/marto-v1-demo.sql'));
$a=one("SELECT * FROM users WHERE email='admin@marto.test'");
if(count(query('SHOW TABLES')->fetchAll())!==16 || (int)one('SELECT COUNT(*) n FROM products')['n']!==12 || $a['status']!=='disabled')throw new RuntimeException('Imported data differs.');
query("UPDATE users SET status='active' WHERE id=?",[$a['id']]);$a['status']='active';
open_shift($a,['opening'=>'100']);$b=active_basket($a['id']);change_basket($a,['basket_id'=>$b['id'],'version'=>$b['version'],'operation'=>'add','product_id'=>one("SELECT id FROM products WHERE sku='BEV-001'")['id']]);$b=active_basket($a['id']);$id=complete_sale($a,['basket_id'=>$b['id'],'version'=>$b['version'],'token'=>$b['checkout_token'],'method'=>'Cash','cash'=>'100']);
if((int)sale_receipt($a,$id)['total_cents']!==3500)throw new RuntimeException('Imported checkout failed.');
echo "PASS: Fresh SQL import restored 16 tables, 12 products, disabled exported accounts and a working cash checkout.\n";

<?php
require __DIR__.'/transaction-support.php';
$types=['users'=>'USR','categories'=>'CAT','products'=>'PRD','shifts'=>'SHF','baskets'=>'BSK','sales'=>'SAL','sale_items'=>'ITM','payments'=>'PAY','returns'=>'RET','stock_movements'=>'MOV','settings'=>'SET','login_attempts'=>'LOG'];
foreach($types as $t=>$prefix) {
    tx_check(!one("SELECT id FROM `$t` WHERE id NOT REGEXP ? LIMIT 1",['^'.$prefix.'-[A-F0-9]{32}$']),"Valid $prefix keys in $t");
}
$refs=query('SELECT TABLE_NAME t,COLUMN_NAME c,REFERENCED_TABLE_NAME parent FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll();
foreach($refs as ['t'=>$t,'c'=>$c,'parent'=>$parent]){
    if(!preg_match('/^[a-z_]+$/D',$t.$c.$parent) || !isset($types[$parent])) throw new RuntimeException('Unexpected relationship');
    if(one("SELECT 1 FROM `$t` a LEFT JOIN `$parent` b ON b.id=a.`$c` WHERE a.`$c` IS NOT NULL AND b.id IS NULL LIMIT 1")) throw new RuntimeException('Orphaned record');
}
tx_check(count($refs)===19,'All foreign keys resolve');
foreach(query('SELECT items_json FROM baskets')->fetchAll() as $row) {
    foreach(json_decode($row['items_json'],true,512,JSON_THROW_ON_ERROR) as $line) record_key($line['id'],'PRD');
}
tx_check(true,'Basket lines use product keys');
$u=one('SELECT id FROM users LIMIT 1');
try {
    query('INSERT INTO users(id,name,email,password_hash) VALUES(?,?,?,?)',[$u['id'],'Duplicate','duplicate-key@marto.test','unused']);
    throw new RuntimeException('Duplicate accepted');
} catch(PDOException $e){tx_check($e->errorInfo[1]===1062,'Duplicate primary key rejected');}
foreach([1,'1',$u['id']] as $bad) {
    try { record_key($bad,'PRD');throw new RuntimeException('Wrong type accepted'); }
    catch(DomainException $e){tx_check(true,'Numeric or mismatched product key rejected');}
}

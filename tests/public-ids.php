<?php
require __DIR__.'/transaction-support.php';
require_once __DIR__.'/../app/includes/views.php';
function identifiers(): array {
    $ids=[];
    foreach(query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        if(!preg_match('/^[a-z_]+$/D',$t)) throw new RuntimeException('Unexpected table.');
        $ids[$t]=query("SELECT public_id FROM `$t` ORDER BY public_id")->fetchAll(PDO::FETCH_COLUMN);
        if(count(array_unique($ids[$t]))!==count($ids[$t]) || preg_grep('/^[a-f0-9]{32}$/D',$ids[$t],PREG_GREP_INVERT)) throw new RuntimeException('Invalid IDs.');
    }
    return $ids;
}
$before=identifiers();
require __DIR__.'/../scripts/migrate.php';
tx_check(count($before)===16 && identifiers()===$before,'All 16 tables have valid IDs, stable on repeat migration');
$a=tx_user(); $c=tx_user('cashier'); $product=tx_product($a);
try {
    query('UPDATE users SET public_id=? WHERE id=?',[$a['public_id'],$c['id']]);
    throw new RuntimeException('Duplicate accepted.');
} catch(PDOException $e) {tx_check($e->errorInfo[1]===1062,'Unique index rejects duplicate identifiers');}
foreach([[$a,'Cash'],[$c,'GCash'],[$c,'Maya']] as [$u,$method]){
    tx_add($u,$product);
    $id=complete_sale($u,array_replace(tx_payload($u),['method'=>$method,'confirmed'=>true,'reference'=>'ID test']));
    $keys[$method]=sale_receipt($u,$id)['public_id'];
    query('UPDATE sales SET created_at=? WHERE id=?',['2018-07-01 16:00:00',$id]);
}
function matching(array $u,array $filters): array {
    $_GET=$filters+['period'=>'custom','from'=>'2018-07-02','to'=>'2018-07-02'];
    ob_start();render_transactions($u);$html=ob_get_clean();
    preg_match_all('/data-receipt="([a-f0-9]{32})"/',$html,$matches);
    return $matches[1];
}
tx_check(matching($a,['payment'=>'online'])===[$keys['Maya'],$keys['GCash']],'Online includes both providers at Manila midnight');
tx_check(matching($a,['payment'=>'cash'])===[$keys['Cash']],'Cash filter and date range combine');
tx_check(matching($c,['payment'=>'cash'])===[],'Cashier cannot see another operator’s sale');
tx_check(matching($c,['q'=>sale_receipt($c,$id)['number'],'payment'=>'online'])===[$keys['Maya']],'Existing receipt search combines with dropdowns');
tx_check(matching($a,['q'=>$keys['Maya'],'period'=>'all'])===[$keys['Maya']],'Search by public ID across all dates');
tx_check(matching($a,['from'=>'2018-07-01','to'=>'2018-07-01'])===[],'Previous day excludes midnight');
tx_check(receipt_id($keys['Maya'])===$id,'Public key resolves to original sale');
foreach(['1','bad',str_repeat('0',32),[]] as $invalid){
    try{receipt_id($invalid);throw new RuntimeException('Unexpected receipt');}
    catch(DomainException $e){tx_check(http_response_code()===404,'Invalid or missing public key concealed');}
}
try{sale_receipt($c,receipt_id($keys['Cash']));throw new RuntimeException('Wrong owner');}
catch(DomainException $e){tx_check(http_response_code()===404,'Valid key still requires ownership');}

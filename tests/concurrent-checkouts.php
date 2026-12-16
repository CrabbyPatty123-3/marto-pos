<?php
require __DIR__.'/transaction-support.php';
function race(array $jobs,string $product): array {
    $workers=[];
    // Hold the contested row until both independent PHP/PDO workers are ready.
    db()->beginTransaction(); query('SELECT id FROM products WHERE id=? FOR UPDATE',[$product]);
    try {
        foreach($jobs as $job) {
            $process=proc_open([PHP_BINARY,__DIR__.'/checkout-worker.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
            if (!is_resource($process)) throw new RuntimeException('Cannot launch checkout worker.');
            fwrite($pipes[0],json_encode($job));fclose($pipes[0]);
            stream_set_timeout($pipes[1],15);
            if(trim((string)fgets($pipes[1]))!=='READY') throw new RuntimeException('Worker did not become ready.');
            $workers[]=[$process,$pipes];
        }
        usleep(200000);
        foreach($workers as [$process]) tx_check(proc_get_status($process)['running'],'Independent checkout worker waits while stock is locked');
    } finally {if(db()->inTransaction()) db()->rollBack();}
    $results=[];
    foreach($workers as [$process,$pipes]) {
        $line=fgets($pipes[1]);fclose($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[2]);
        if(proc_close($process)!==0 || !$line) throw new RuntimeException('Checkout worker failed; inspect private test logs.');
        $results[]=json_decode($line,true,32,JSON_THROW_ON_ERROR);
    }
    return $results;
}
$a=tx_user();$b=tx_user('cashier');$product=tx_product($a,1);tx_add($a,$product);tx_add($b,$product);
$jobs=[['user'=>$a['id'],'pay'=>tx_payload($a)],['user'=>$b['id'],'pay'=>tx_payload($b)]];
$results=race($jobs,$product);
tx_check(count(array_filter($results,fn($r)=>isset($r['sale'])))===1 && count(array_filter($results,fn($r)=>isset($r['rejected'])&&str_contains($r['rejected'],'insufficient stock')))===1,'Competing operators: one sale succeeds and the other receives insufficient stock');
tx_check((int)one('SELECT stock_qty FROM products WHERE id=?',[$product])['stock_qty']===0 && (int)query('SELECT COUNT(*) FROM sale_items WHERE product_id=?',[$product])->fetchColumn()===1,'Last unit is sold once without negative inventory');
$c=tx_user();$product=tx_product($c,2);tx_add($c,$product);$job=['user'=>$c['id'],'pay'=>tx_payload($c)];
$results=race([$job,$job],$product);
tx_check(isset($results[0]['sale'],$results[1]['sale']) && $results[0]['sale']===$results[1]['sale'],'Concurrent duplicate checkout returns the same receipt to both requests');
tx_check((int)one('SELECT stock_qty FROM products WHERE id=?',[$product])['stock_qty']===1 && (int)query('SELECT COUNT(*) FROM payments WHERE sale_id=?',[$results[0]['sale']])->fetchColumn()===1,'Concurrent duplicate creates one payment and deducts once');
tx_check(!db()->inTransaction(),'Concurrency test leaves no open parent transaction');

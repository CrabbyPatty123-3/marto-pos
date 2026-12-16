<?php
require __DIR__.'/transaction-support.php';
require __DIR__.'/../app/includes/views.php';
$now=new DateTimeImmutable('2026-12-06 21:00:00',new DateTimeZone('Asia/Manila'));
$expect=['today'=>['2026-12-06','2026-12-06'],'yesterday'=>['2026-12-05','2026-12-05'],'this_week'=>['2026-11-30','2026-12-06'],'last_week'=>['2026-11-23','2026-11-29'],'this_month'=>['2026-12-01','2026-12-31'],'last_month'=>['2026-11-01','2026-11-30']];
foreach($expect as $period=>$dates) {$r=report_range(['period'=>$period],$now);tx_check([$r['from'],$r['to']]===$dates,'Correct Manila range: '.$period);}
$r=report_range(['period'=>'last_month'],new DateTimeImmutable('2024-03-31',new DateTimeZone('Asia/Manila')));
tx_check($r['from']==='2024-02-01'&&$r['to']==='2024-02-29','Previous month handles leap years without end-of-month overflow');
foreach ([['period'=>['today']],['period'=>'bad'],['period'=>'custom','from'=>'2026-02-30','to'=>'2026-03-02'],['period'=>'custom','from'=>'2026-12-06','to'=>'2026-12-05'],['period'=>'custom','from'=>'2020-01-01','to'=>'2026-01-01']] as $input) {
    try {report_range($input,$now);throw new RuntimeException('Expected invalid range rejection');}catch(DomainException $e) {tx_check(true,'Invalid date/period rejected safely');}
}
$a=tx_user();$product=tx_product($a,20);
// Isolated fixture dates deliberately avoid ordinary test sales.
$fixtures=[['2020-01-01 15:59:59','Cash'],['2020-01-01 16:00:00','Cash'],['2020-01-02 15:59:59','GCash'],['2020-01-02 16:00:00','Maya']];
$ids=[];
foreach($fixtures as [$time,$method]) {
    tx_add($a,$product);
    $sale=complete_sale($a,array_replace(tx_payload($a),['method'=>$method,'reference'=>'REPORT-TEST','confirmed'=>true]));
    query('UPDATE sales SET created_at=? WHERE id=?',[$time,$sale]);$ids[]=$sale;
}
$item=one('SELECT id FROM sale_items WHERE sale_id=?',[$ids[0]]);
$token=bin2hex(random_bytes(16));return_item($a,['sale_item_id'=>$item['id'],'quantity'=>1,'condition'=>'damaged','reason'=>'Report test','request_token'=>$token]);
query('UPDATE returns SET created_at=? WHERE request_token=?',['2020-01-02 02:00:00',$token]);
$range=report_range(['period'=>'custom','from'=>'2020-01-02','to'=>'2020-01-02']);
tx_check($range['start']==='2020-01-01 16:00:00'&&$range['end']==='2020-01-02 16:00:00','Inclusive Manila date translates to exclusive UTC bounds');
$r=sales_report($range,'all');
tx_check($r['count']===2&&$r['sales']===2000&&$r['refunds']===1000&&count($r['days'])===1&&count($r['recent'])===2,'Report boundaries, original sale totals and later-recorded refund reconcile');
$r=sales_report($range,'cash');tx_check($r['count']===1&&$r['sales']===1000&&$r['refunds']===1000&&$r['recent'][0]['method']==='Cash','Cash filter applies to totals, refunds and receipts');
$r=sales_report($range,'online');tx_check($r['count']===1&&$r['sales']===1000&&$r['refunds']===0&&$r['recent'][0]['method']==='GCash','Online filter excludes cash refunds');
$r=sales_report(report_range(['period'=>'custom','from'=>'2020-01-02','to'=>'2020-01-03']),'online');tx_check($r['count']===2&&$r['sales']===2000,'Online combines GCash and Maya');
$r=sales_report(report_range(['period'=>'custom','from'=>'2019-01-01','to'=>'2019-01-01']),'all');tx_check($r['count']===0&&$r['days']===[],'Empty report returns zero totals');
query('UPDATE returns SET created_at=? WHERE request_token=?',['2020-01-04 02:00:00',$token]);
$r=sales_report(report_range(['period'=>'custom','from'=>'2020-01-04','to'=>'2020-01-04']),'all');tx_check($r['count']===0&&$r['refunds']===1000&&$r['days']['2020-01-04']['sales']===0,'Refund-only day appears with negative net activity');
// Stable named records for browser filters; no real credentials or data.
query("UPDATE users SET name='Report Admin',email='report-admin@marto.test',password_hash=? WHERE id=?",[password_hash('IsolatedReportTest!Only',PASSWORD_DEFAULT),$a['id']]);
save_category($a,['name'=>'Filter inactive category']);$cat=one("SELECT id FROM categories WHERE name='Filter inactive category'")['id'];
save_product($a,['name'=>'Filter inactive item','sku'=>'FILTER-INACTIVE','unit_label'=>'piece','price'=>'1','category_id'=>$cat,'low_stock'=>1]);
$_GET=['category'=>(string)$cat,'status'=>'inactive','q'=>'Filter'];ob_start();render_products();$html=ob_get_clean();
tx_check(str_contains($html,'Filter inactive item')&&!str_contains($html,'Transaction test product'),'Product search combines category and status');
$_GET=['status'=>'inactive'];ob_start();render_categories();$html=ob_get_clean();tx_check(str_contains($html,'Filter inactive category')&&!str_contains($html,'>Beverages</td>'),'Category status filters rows');
$_GET=['movement'=>'returns'];ob_start();render_inventory([]);$html=ob_get_clean();tx_check(str_contains($html,'value="returns" selected'),'Inventory retains selected movement type');
$_GET=['role'=>'cashier','status'=>'pending'];ob_start();render_users($a);$html=ob_get_clean();tx_check(!str_contains($html,'Report Admin')&&str_contains($html,'value="pending" selected'),'Team role and status filters combine');
try {filter_choice(['status'=>"active' OR 1=1"],'status',['all'=>'All','active'=>'Active']);throw new RuntimeException('Expected invalid filter');}catch(DomainException $e){tx_check(true,'SQL-like filter rejected by allowlist');}
tx_check(!db()->inTransaction(),'Report snapshot released after reads');

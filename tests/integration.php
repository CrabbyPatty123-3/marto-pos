<?php
// Isolated database only. Run after installing marto_test using the same installer.
if (PHP_SAPI!=='cli' || getenv('MARTO_TEST_DATABASE')!=='marto_test') exit("Set MARTO_TEST_DATABASE=marto_test.\n");
require_once __DIR__.'/../app/includes/bootstrap.php';
$_SESSION=[];
$passed=0;
function check(bool $condition,string $label): void { global $passed; if(!$condition) throw new RuntimeException('FAIL: '.$label); $passed++; echo "PASS $passed: $label\n"; }
function rejects(callable $fn,string $label): void { try {$fn();}catch(DomainException $e){check(true,$label);return;}throw new RuntimeException('FAIL: '.$label); }
function payload(array $u): array { $b=active_basket($u['id']); return ['basket_id'=>$b['id'],'version'=>$b['version'],'token'=>$b['checkout_token']]; }
function seed_id(int $index): string {
    $seed=json_decode(file_get_contents(__DIR__.'/../database/seed-products.json'),true);
    return one('SELECT id FROM products WHERE sku=?',[$seed[$index-1]['id']])['id'];
}
function add(array $u,int $p=1): void {change_basket($u,payload($u)+['operation'=>'add','product_id'=>seed_id($p)]);}
$a=one("SELECT * FROM users WHERE role='admin'");$c=one("SELECT * FROM users WHERE role='cashier'");
check(parse_money('12.05')===1205,'Exact decimal-to-centavo parsing');
rejects(fn()=>parse_money('-1'),'Negative money rejected');
rejects(fn()=>parse_money('2.001'),'Fractional centavos rejected');
rejects(fn()=>number_input('1.5','Quantity'),'Noninteger quantity rejected');
check(e('<script>')==='&lt;script&gt;','HTML output escaped');
rejects(fn()=>require_admin($c),'Cashier denied administrator action');
$_SESSION['csrf']='known';rejects(fn()=>check_csrf(['csrf'=>'wrong']),'CSRF rejected');
register_cashier(['name'=>'Test Applicant','email'=>'new@marto.test','password'=>'NewPassword!1','confirm_password'=>'NewPassword!1','role'=>'admin','status'=>'active']);
$pending=one('SELECT * FROM users WHERE email=?',['new@marto.test']);
check($pending['role']==='cashier'&&$pending['status']==='pending','Registration cannot elevate role or self-approve');
check(password_verify('NewPassword!1',$pending['password_hash'])&&$pending['password_hash']!=='NewPassword!1','Passwords stored as hashes');
rejects(fn()=>register_cashier(['name'=>'Duplicate','email'=>'new@marto.test','password'=>'NewPassword!1','confirm_password'=>'NewPassword!1']),'Duplicate registration rejected');
check(one('SELECT id FROM users WHERE email=?',["' OR 1=1 --"])===null,'Prepared query treats injection as data');
save_category($a,['name'=>'Test category','active'=>1]);$cat=one("SELECT id FROM categories WHERE name='Test category'")['id'];
save_category($a,['id'=>$cat,'name'=>'Renamed test','active'=>1]);check(one('SELECT name FROM categories WHERE id=?',[$cat])['name']==='Renamed test','Category create/read/update');
save_product($a,['name'=>'Test product','sku'=>'TEST-001','unit_label'=>'piece','price'=>'1.01','category_id'=>$cat,'low_stock'=>'2','active'=>1]);$pid=one('SELECT id FROM products WHERE sku=?',['TEST-001'])['id'];
save_product($a,['id'=>$pid,'name'=>'Updated test','sku'=>'TEST-001','unit_label'=>'piece','price'=>'1.02','category_id'=>$cat,'low_stock'=>'2','active'=>1]);check((int)one('SELECT price_cents FROM products WHERE id=?',[$pid])['price_cents']===102,'Product create/read/update');
rejects(fn()=>delete_record($a,['kind'=>'category','id'=>$cat,'confirm'=>'yes']),'Category with products cannot be deleted');
delete_record($a,['kind'=>'product','id'=>$pid,'confirm'=>'yes']);delete_record($a,['kind'=>'category','id'=>$cat,'confirm'=>'yes']);check(!one('SELECT id FROM products WHERE id=?',[$pid])&&!one('SELECT id FROM categories WHERE id=?',[$cat]),'Unused product/category actual deletion');
rejects(fn()=>adjust_stock($a,['product_id'=>seed_id(1),'quantity'=>9999,'direction'=>'deduct','reason'=>'test']),'Negative stock adjustment blocked');
$before=(int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(1)])['stock_qty'];adjust_stock($a,['product_id'=>seed_id(1),'quantity'=>1,'direction'=>'add','reason'=>'Test adjustment']);check((int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(1)])['stock_qty']===$before+1,'Stock adjustment recorded');
rejects(fn()=>delete_record($a,['kind'=>'product','id'=>seed_id(1),'confirm'=>'yes']),'Product with stock/history cannot be deleted');
rejects(fn()=>add($c),'Adding products requires an open shift');
open_shift($c,['opening'=>'0']);add($c);close_shift($c,['counted'=>'0']);$pay=payload($c)+['method'=>'Cash','cash'=>'100','discount'=>'0'];
rejects(fn()=>complete_sale($c,$pay),'Checkout requires open shift');
open_shift($c,['opening'=>'500']);open_shift($a,['opening'=>'500']);
rejects(fn()=>open_shift($c,['opening'=>'0']),'Duplicate open shift blocked');
rejects(fn()=>complete_sale($c,array_replace($pay,['cash'=>'1'])),'Underpayment rejected');
rejects(fn()=>complete_sale($c,array_replace($pay,['discount'=>'1'])),'Forged cashier discount rejected');
$stock=(int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(1)])['stock_qty'];
db()->exec('ALTER TABLE payments ADD CONSTRAINT test_payment_failure CHECK (applied_cents=0)');
try {complete_sale($c,$pay);throw new RuntimeException('Expected injected failure');}catch(PDOException $e){}finally{db()->exec('ALTER TABLE payments DROP CHECK test_payment_failure');}
check((int)one('SELECT COUNT(*) n FROM sales')['n']===0&&(int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(1)])['stock_qty']===$stock,'Injected mid-sale failure rolls back sale, stock and payment');
$sale=complete_sale($c,$pay+['total'=>1,'price'=>1]);$receipt=sale_receipt($c,$sale);
check((int)$receipt['total_cents']===3500&&(int)$receipt['change_cents']===6500,'Cash sale uses server price and correct change');
check((int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(1)])['stock_qty']===$stock-1,'Checkout deducts stock once');
check(complete_sale($c,$pay)===$sale&&(int)one('SELECT COUNT(*) n FROM sales')['n']===1,'Repeated checkout is idempotent');
check(expected_cash(active_shift($c['id']))===53500,'Drawer uses cash kept, not tender');
add($c,2);$held=payload($c);hold_basket($c,$held);active_basket($c['id']);resume_basket($c,$held['basket_id']);check(count(basket_lines(active_basket($c['id'])))===1,'Hold and resume restore saved basket');
rejects(fn()=>resume_basket($a,$held['basket_id']),'Other operator cannot resume basket');
rejects(fn()=>change_basket($c,['basket_id'=>$held['basket_id'],'version'=>1,'operation'=>'clear']),'Stale basket version rejected');
query('UPDATE products SET price_cents=3100 WHERE id=?',[seed_id(2)]);
rejects(fn()=>complete_sale($c,payload($c)+['method'=>'Cash','cash'=>'100']),'Changed price requires review');
change_basket($c,payload($c)+['operation'=>'review_prices']);
rejects(fn()=>complete_sale($c,payload($c)+['method'=>'GCash','reference'=>'REF1','confirmed'=>false]),'Online payment needs confirmation');
$online=complete_sale($c,payload($c)+['method'=>'GCash','reference'=>'REF1','confirmed'=>true]);check(sale_receipt($c,$online)['reference']==='REF1'&&expected_cash(active_shift($c['id']))===53500,'Manual online reference saved; cash drawer unchanged');
add($a,6);add($a,6);add($a,6);$discountSale=complete_sale($a,payload($a)+['method'=>'Cash','cash'=>'100','discount'=>'0.01']);$r=sale_receipt($a,$discountSale);$item=$r['items'][0];
rejects(fn()=>sale_receipt($c,$discountSale),'Cashier cannot read another operator receipt');
$original=$item['name_snapshot'];query('UPDATE products SET name=? WHERE id=?',['Changed catalog name',seed_id(6)]);query('UPDATE settings SET store_name=? LIMIT 1',['Changed store']);check(sale_receipt($a,$discountSale)['items'][0]['name_snapshot']===$original&&sale_receipt($a,$discountSale)['store_snapshot']==='marto. neighborhood store','Receipt snapshots survive catalog and store edits');
$stock=(int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(6)])['stock_qty'];$ret=['sale_item_id'=>$item['id'],'quantity'=>1,'condition'=>'resalable','reason'=>'Test return','request_token'=>bin2hex(random_bytes(16))];
return_item($a,$ret);return_item($a,$ret);check((int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(6)])['stock_qty']===$stock+1,'Resalable return restores stock once despite retry');
return_item($a,array_replace($ret,['condition'=>'damaged','quantity'=>2,'request_token'=>bin2hex(random_bytes(16))]));check((int)one('SELECT stock_qty FROM products WHERE id=?',[seed_id(6)])['stock_qty']===$stock+1,'Damaged return does not restore stock');
check((int)one('SELECT SUM(refund_cents) n FROM returns WHERE sale_item_id=?',[$item['id']])['n']===2699,'Partial discounted refunds sum to original net total');
rejects(fn()=>return_item($a,array_replace($ret,['request_token'=>bin2hex(random_bytes(16))])),'Return beyond sold quantity rejected');
rejects(fn()=>return_item($c,$ret),'Cashier cannot return items');
check(expected_cash(active_shift($a['id']))===50000,'Cash refunds reduce current refunding shift');
$closing=active_shift($c['id']);close_shift($c,['counted'=>'530']);$closed=one('SELECT * FROM shifts WHERE id=?',[$closing['id']]);check((int)$closed['difference_cents']===-500,'Shift close saves expected, counted and variance');
open_shift($c,['opening'=>'0']);add($c);query('UPDATE products SET stock_qty=0 WHERE id=?',[seed_id(1)]);rejects(fn()=>complete_sale($c,payload($c)+['method'=>'Cash','cash'=>'100']),'Stock rechecked at checkout');
check(array_sum(allocate_discount([100,100,100],2))===2,'Discount allocation preserves centavos');
echo "ALL $passed CHECKS PASSED — MySQL ".query('SELECT VERSION()')->fetchColumn()." / PHP ".PHP_VERSION."\n";

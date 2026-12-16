<?php
if(PHP_SAPI!=='cli'||getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Test database only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
$_SESSION=[];$passed=0;
function check(bool $ok,string $label): void {global $passed;if(!$ok)throw new RuntimeException($label);echo 'PASS '.++$passed.': '.$label."\n";}
function rejects(callable $fn,string $label): void {try{$fn();}catch(DomainException $e){check(true,$label);return;}throw new RuntimeException($label);}
$a=one("SELECT * FROM users WHERE role='admin'");$c=one("SELECT * FROM users WHERE email='cashier@marto.test'");
if($shift=active_shift($c['id']))close_shift($c,['counted'=>number_format(expected_cash($shift)/100,2,'.','')]);
check(pos_state($c)['products']===[],'Closed shift exposes no catalog products');
$b=active_basket($c['id']);
rejects(fn()=>change_basket($c,['basket_id'=>$b['id'],'version'=>$b['version'],'operation'=>'add','product_id'=>one("SELECT id FROM products WHERE sku='BEV-001'")['id']]),'Direct basket add while shift closed is blocked');
rejects(fn()=>resume_basket($c,$b['id']),'Resume requires an open shift');
open_shift($c,['opening'=>'25']);
check(count(pos_state($c)['products'])>0,'Opening shift exposes catalog with stock counts');
$rows=team_status($a);$team=array_column($rows,null,'id');
check(str_contains($team[$c['id']]['drawer'],'25.00'),'Admin sees staff open drawer and expected cash');
rejects(fn()=>team_status($c),'Cashier cannot query team status or drawer totals');
rejects(fn()=>delete_staff($c,['id'=>$a['id'],'confirm'=>'yes']),'Cashier cannot delete staff');
rejects(fn()=>delete_staff($a,['id'=>$a['id'],'confirm'=>'yes']),'Administrator cannot delete administrator');
rejects(fn()=>delete_staff($a,['id'=>$c['id'],'confirm'=>'yes']),'Open shift blocks staff deletion');
register_cashier(['name'=>'Unused staff','email'=>'unused@marto.test','password'=>'UnusedTestPassword!','confirm_password'=>'UnusedTestPassword!']);
$id=one("SELECT id FROM users WHERE email='unused@marto.test'")['id'];
rejects(fn()=>delete_staff($a,['id'=>$id]),'Explicit deletion confirmation required');
delete_staff($a,['id'=>$id,'confirm'=>'yes']);check(!one('SELECT id FROM users WHERE id=?',[$id]),'Unused staff account is physically deleted');
close_shift($c,['counted'=>'25']);
$before=[];foreach(['sales','sale_items','shifts','payments','baskets','stock_movements'] as $table)$before[$table]=hash('sha256',json_encode(query("SELECT * FROM $table ORDER BY id")->fetchAll()));
delete_staff($a,['id'=>$c['id'],'confirm'=>'yes']);
foreach($before as $table=>$hash)check($hash===hash('sha256',json_encode(query("SELECT * FROM $table ORDER BY id")->fetchAll())),"Staff deletion preserves $table");
check(one('SELECT user_id FROM retired_users WHERE user_id=?',[$c['id']])!==null && one('SELECT status FROM users WHERE id=?',[$c['id']])['status']==='disabled','Staff with history loses access and is retired');
check(!in_array($c['id'],array_column(team_status($a),'id')),'Deleted staff is removed from Team');
rejects(fn()=>update_user_status($a,['id'=>$c['id'],'status'=>'active']),'Deleted staff cannot be reactivated by forged form');
$s=one('SELECT id FROM sales WHERE cashier_id=? LIMIT 1',[$c['id']]);
check($s && sale_receipt($a,$s['id'])['cashier_snapshot']===$c['name'],'Deleted staff receipt retains cashier snapshot');
echo "ALL $passed GROUP FEEDBACK DATABASE CHECKS PASSED\n";

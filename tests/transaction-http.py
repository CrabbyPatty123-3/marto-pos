"""Requires reporting.php fixtures and marto_test server on 8002; never targets live POS."""
import os, json, re, subprocess, urllib.request, urllib.parse, urllib.error, http.cookiejar
from pathlib import Path
root=Path(__file__).resolve().parent.parent
php=os.environ.get('PHP_BIN','/Applications/XAMPP/xamppfiles/bin/php')
env=dict(os.environ,MARTO_TEST_DATABASE='marto_test')
def sql(code):
    return subprocess.check_output([php,'-r',"require 'tests/transaction-support.php';"+code],cwd=root,env=env,text=True)
assert sql("echo query('SELECT DATABASE()')->fetchColumn();")=='marto_test'
base='http://127.0.0.1:8002/'
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(path,data=None,as_json=False):
    payload=(json.dumps(data).encode() if as_json else urllib.parse.urlencode(data).encode()) if data is not None else None
    req=urllib.request.Request(base+path,data=payload,headers={'Content-Type':'application/json' if as_json else 'application/x-www-form-urlencoded'})
    try:
        with client.open(req,timeout=15) as r:return r.status,r.read().decode()
    except urllib.error.HTTPError as r:return r.code,r.read().decode()
def check(ok,label):
    assert ok,label
    print('PASS HTTP: '+label)
_,html=request('index.php?page=login');csrf=re.search(r'name="csrf" value="([^"]+)"',html)[1]
status,_=request('index.php?page=login',{'csrf':csrf,'action':'login','email':'report-admin@marto.test','password':'IsolatedReportTest!Only'})
check(status==200,'Isolated report admin signs in')
_,body=request('api.php');state=json.loads(body);product=next(p for p in state['products'] if int(p['stock_qty'])>1)
def post(action,extra):return request('api.php',{'action':action,'csrf':state['csrf'],**extra},True)
basket=state['basket'];status,body=post('basket',{'basket_id':basket['id'],'version':basket['version'],'operation':'add','product_id':product['id']});check(status==200,'Test basket prepared')
basket=json.loads(body)['basket'];payload={'basket_id':basket['id'],'version':basket['version'],'token':basket['token'],'method':'GCash','reference':'HTTP-ROLLBACK-PROBE','confirmed':True}
snapshot="echo json_encode(tx_snapshot("+json.dumps(product['id'])+","+json.dumps(basket['id'])+"));"
before=json.loads(sql(snapshot))
sql('db()->exec("ALTER TABLE payments ADD CONSTRAINT test_http_payment_failure CHECK(reference IS NULL OR reference<>\'HTTP-ROLLBACK-PROBE\')");')
try:
    status,body=post('checkout',payload);result=json.loads(body)
    check(status==503 and not result['ok'] and 'Reference:' in result['error'],'Failed payment returns a friendly error reference')
    check(not any(s in body for s in ['SQLSTATE','PDOException','test_http_payment_failure','password']),'Response hides SQL and sensitive diagnostics')
    check(json.loads(sql(snapshot))==before,'HTTP failure restores stock, basket and all record counts')
    ref=re.search(r'Reference: ([a-f0-9]+)',result['error'])[1]
    check(ref in (root/'app/storage/logs/php.log').read_text(),'HTTP failure logged privately with matching reference')
finally:
    sql("db()->exec('ALTER TABLE payments DROP CHECK test_http_payment_failure');")
status,body=post('checkout',payload);sale=json.loads(body)['receipt']['id'];check(status==200,'Same checkout succeeds after fault removal')
status,body=post('checkout',payload);check(status==200 and json.loads(body)['receipt']['id']==sale,'HTTP retry returns same receipt')
# Cashier authorization still applies even when report/filter parameters are supplied.
sql("$u=tx_user('cashier');query('UPDATE users SET email=?,password_hash=? WHERE id=?',['report-cashier@marto.test',password_hash('IsolatedReportTest!Only',PASSWORD_DEFAULT),$u['id']]);")
request('index.php',{'csrf':state['csrf'],'action':'logout'})
_,html=request('index.php?page=login');csrf=re.search(r'name="csrf" value="([^"]+)"',html)[1]
request('index.php?page=login',{'csrf':csrf,'action':'login','email':'report-cashier@marto.test','password':'IsolatedReportTest!Only'})
for page in ['dashboard','products','categories','inventory','users']:
    status,body=request('index.php?page='+page+'&payment=cash&period=last_month')
    check(status==403 and 'Access restricted' in body,'Cashier denied filtered '+page)

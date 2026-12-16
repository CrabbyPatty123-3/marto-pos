"""Run after group_feedback_browser.cjs, against the disposable server on port 8002 only."""
import http.cookiejar,urllib.request,urllib.parse,urllib.error,json,re,subprocess,os
BASE='http://127.0.0.1:8002/'
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def fetch(c,path,data=None):
    try:
        with c.open(BASE+path,data,timeout=15) as f:return f.status,f.read()
    except urllib.error.HTTPError as e:return e.code,e.read()
def token(b):return re.search(rb'name="csrf" value="([^"]+)"',b).group(1).decode()
def form(c,path,**fields):return fetch(c,path,urllib.parse.urlencode(fields).encode())
def login(c,email,password):
    _,b=fetch(c,'index.php?page=login')
    s,b=form(c,'index.php?page=login',action='login',email=email,password=password,csrf=token(b))
    assert s==200,(s,b[:100])
    return token(b)
def api(c,csrf,**extra):
    req=urllib.request.Request(BASE+'api.php?heartbeat=1',data=json.dumps(dict(action='heartbeat',csrf=csrf,team=True,**extra)).encode(),headers={'Content-Type':'application/json'})
    try:
        with c.open(req) as f:return f.status,json.load(f)
    except urllib.error.HTTPError as e:return e.code,json.load(e)
passed=0
def check(ok,label):
    global passed
    assert ok,label
    passed+=1;print(f'PASS HTTP {passed}: {label}')
a,c1,c2,n=client(),client(),client(),client()
at=login(a,'admin@marto.test','IsolatedAdminTest!Only')
team=api(a,at)[1]['team']
cashier=next(u['id'] for u in team if u['email']=='cashier@marto.test')
admin=next(u['id'] for u in team if u['email']=='admin@marto.test')
form(a,'index.php?page=users',action='user_status',id=cashier,status='active',csrf=at)
t1=login(c1,'cashier@marto.test','IsolatedCashierTest!Only');t2=login(c2,'cashier@marto.test','IsolatedCashierTest!Only')
def staff():return next(u for u in api(a,at)[1]['team'] if u['id']==cashier)
check(int(staff()['online'])==1,'Separate authenticated staff sessions report online')
form(c1,'index.php?page=pos',action='logout',csrf=t1)
check(int(staff()['online'])==1,'Logging out one session preserves another session online')
env=os.environ.copy();env['MARTO_TEST_DATABASE']='marto_test'
php=os.environ.get('PHP_BIN','/Applications/XAMPP/xamppfiles/bin/php')
code="require 'app/includes/bootstrap.php'; if(query('SELECT DATABASE()')->fetchColumn()!=='marto_test')exit(1);query('UPDATE user_presence SET last_seen=? WHERE user_id=?',[time()-91,$argv[1]]);"
subprocess.run([php,'-r',code,cashier],env=env,check=True)
check(int(staff()['online'])==0,'A heartbeat older than 90 seconds reports offline')
api(c2,t2);check(int(staff()['online'])==1,'Valid staff heartbeat restores online status')
check(api(c2,t2)[1]['team'] is None,'Cashier cannot obtain administrator team details')
check(api(a,'wrong')[0]==419,'Heartbeat rejects invalid CSRF')
s,b=form(c2,'index.php?page=users',action='delete_staff',id=admin,confirm='yes',csrf=t2)
check(s==403,'Direct cashier deletion request is forbidden')
_,b=fetch(n,'index.php?page=register')
s,b=form(n,'index.php?page=register',action='register',name='Temporary pending staff',email='temporary@marto.test',password='TemporaryTest!Only',confirm_password='TemporaryTest!Only',csrf=token(b))
check(s==200,'Temporary pending staff fixture registers')
uid=next(u['id'] for u in api(a,at)[1]['team'] if u['email']=='temporary@marto.test')
check(form(a,'index.php?page=users',action='delete_staff',id=uid,confirm='yes',csrf='wrong')[0]==419,'Staff deletion requires valid CSRF')
check(form(a,'index.php?page=users',action='delete_staff',id=uid,csrf=at)[0]==422,'Staff deletion requires explicit confirmation')
s,b=form(a,'index.php?page=users',action='delete_staff',id=uid,confirm='yes',csrf=at)
check(s==200 and not any(u['id']==uid for u in api(a,at)[1]['team']),'Admin can delete unused staff through HTTP')
# Browser suite left a closed cashier shift: removal must retain its history.
s,b=form(a,'index.php?page=users',action='delete_staff',id=cashier,confirm='yes',csrf=at)
check(s==200 and not any(u['id']==cashier for u in api(a,at)[1]['team']),'Admin deletes historical staff from Team')
check(api(c2,t2)[0]==401,'Deleting staff revokes existing authenticated sessions')
check(form(a,'index.php?page=users',action='user_status',id=cashier,status='active',csrf=at)[0]==422,'Retired account cannot be reactivated through a forged form')
print(f'ALL {passed} GROUP FEEDBACK HTTP CHECKS PASSED')

import http.cookiejar,urllib.request,urllib.parse,urllib.error,re,subprocess,os
base='http://127.0.0.1:8002/'
second='http://127.0.0.1:8003/'
jar=http.cookiejar.CookieJar();c=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar));n=0
def request(path,data=None,origin=base):
 r=urllib.request.Request(origin+path,data=urllib.parse.urlencode(data).encode() if data else None)
 try:
  with c.open(r) as f:return f.status,f.read().decode(),f.headers
 except urllib.error.HTTPError as f:return f.code,f.read().decode(),f.headers
def check(ok,label):
 global n
 assert ok,label
 n+=1;print(f'PASS {n}: {label}')
def signin(password):
 _,body,_=request('index.php?page=login');token=re.search('name="csrf" value="([^"]+)"',body).group(1)
 return request('index.php?page=login',dict(action='login',email='admin@marto.test',password=password,csrf=token))
for path in ['.env','.git/config','README.md','AGENTS.md','docs/13-version-one.md','references/WS101-final-project-guide.pdf','database/schema.sql','scripts/install.php','tests/reset.php','work/private/app-access.json','app/config/database.php','config/database.php','includes/functions.php','storage/logs/php.log','outputs/marto-v1-project.zip','../config/database.php']:
 s,body,h=request(path);check(s==404,'Private path blocked: '+path)
s,body,h=signin('MartoAdmin!2026');check(s==422,'Old admin password cannot authenticate')
s,body,h=signin('IsolatedAdminTest!Only');check(s==200,'Private test credential authenticates')
check('noindex' in h.get('X-Robots-Tag',''),'Search indexing discouraged (not an access control)')
check(h.get('Cache-Control','').startswith('no-store'),'Authenticated responses cannot be cached')
check('X-Powered-By' not in h,'PHP version header suppressed')
check(any(k.name=='marto_session' and k.has_nonstandard_attr('HttpOnly') for k in jar),'Session cookie HttpOnly')
s,body,h=request('api.php',origin=second);check(s==200 and '"ok":true' in body,'Second PHP process reads shared MySQL login session')
php='/Applications/XAMPP/xamppfiles/bin/php';env=os.environ|{'MARTO_TEST_DATABASE':'marto_test'}
subprocess.run([php,'tests/session_fixture.php','rotate'],env=env,check=True,stdout=subprocess.DEVNULL)
try:
 s,body,h=request('api.php');check(s==401,'Previously logged-in browser rejected after password change')
finally:subprocess.run([php,'tests/session_fixture.php','restore'],env=env,check=True,stdout=subprocess.DEVNULL)
print(f'ALL {n} HOSTING HTTP CHECKS PASSED')

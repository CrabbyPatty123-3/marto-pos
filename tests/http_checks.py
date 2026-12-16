"""HTTP/session/access checks against a running local app; no real transactions."""
import os
import http.cookiejar, urllib.request, urllib.parse, urllib.error, re, json, sys
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8000/'
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def fetch(c,path='',data=None,json_body=False):
    encoded=json.dumps(data).encode() if json_body else urllib.parse.urlencode(data).encode() if data is not None else None
    r=urllib.request.Request(base+path,data=encoded,headers={'Content-Type':'application/json' if json_body else 'application/x-www-form-urlencoded'})
    try:
        with c.open(r) as f:return f.status,f.read().decode(),f.headers
    except urllib.error.HTTPError as f:return f.code,f.read().decode(),f.headers
count=0
def check(ok,label):
    global count
    assert ok,label
    count+=1;print(f'PASS HTTP {count}: {label}')
def login(c,email,password):
    _,html,_=fetch(c,'index.php?page=login'); token=re.search(r'name="csrf" value="([^"]+)"',html).group(1)
    return fetch(c,'index.php?page=login',dict(action='login',email=email,password=password,csrf=token))
a,c,anon=client(),client(),client()
s,body,h=fetch(anon,'api.php');check(s==401,'Anonymous API denied')
s,body,h=login(c,'cashier@marto.test',os.environ.get('TEST_CASHIER_PASSWORD','IsolatedCashierTest!Only'));check(s==200 and 'Current sale' in body,'Cashier sign-in session')
check('aria-label="Administration"' not in body,'Cashier navigation hides management')
for page in ['dashboard','products','categories','inventory','users','settings','returns']:
    s,body,h=fetch(c,'index.php?page='+page);check(s==403 and 'Access restricted' in body,'Direct cashier access denied: '+page)
s,body,h=fetch(c,'api.php',{'action':'hold','csrf':'wrong'},True);check(s==419,'HTTP CSRF enforcement')
s,body,h=login(a,'admin@marto.test',os.environ.get('TEST_ADMIN_PASSWORD','IsolatedAdminTest!Only'));check(s==200 and 'aria-label="Administration"' in body,'Admin sign-in and management navigation')
_,history,_=fetch(a,'index.php?page=transactions&q=MT-000001')
key=re.search(r'data-receipt="([a-f0-9]{32})"',history)[1]
s,body,h=fetch(c,'api.php?receipt='+key);check(s==404,'Other cashier receipt concealed')
for page in ['dashboard','products','categories','inventory','users','settings','shifts','transactions','held','product_edit','category_edit','receipt&id='+key,'returns&id='+key]:
    s,body,h=fetch(a,'index.php?page='+page);check(s==200 and 'We need a moment' not in body,'Admin page renders: '+page)
with a.open(base+'receipt-image.php?id='+key) as png:
    content=png.read(); check(png.status==200 and content.startswith(b'\x89PNG\r\n\x1a\n'),'Receipt download is a valid PNG')
    check('attachment;' in png.headers.get('Content-Disposition',''),'Receipt response has download filename')
s,body,h=fetch(c,'receipt-image.php?id='+key);check(s==404,'Receipt image enforces ownership')
check('frame-ancestors'  in h.get('Content-Security-Policy',''),'Security policy returned')
s,body,h=fetch(a,'../config/database.php');check(s==404,'Database config outside document root')
s,body,h=fetch(a,'index.php?page=products&q='+urllib.parse.quote('<script>alert(1)</script>'));check('<script>alert(1)</script>' not in body and '&lt;script&gt;' in body,'Search input escaped in HTML')
token=re.search(r'name="csrf" value="([^"]+)"',body).group(1)
s,body,h=fetch(a,'index.php?page=pos',dict(action='logout',csrf=token));s,body,h=fetch(a,'api.php');check(s==401,'Logout invalidates authenticated access')
print(f'ALL {count} HTTP CHECKS PASSED')

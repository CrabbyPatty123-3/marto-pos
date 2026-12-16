"""Run only against the isolated marto_test PHP server on port 8002."""
import http.cookiejar, urllib.request, urllib.parse, urllib.error, json, re, struct, zlib

BASE='http://127.0.0.1:8002/'
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def fetch(c,path,data=None,headers=None):
    try:
        with c.open(urllib.request.Request(BASE+path,data=data,headers=headers or {}),timeout=20) as f:return f.status,f.read(),f.headers
    except urllib.error.HTTPError as f:return f.code,f.read(),f.headers
def token(body):return re.search(rb'name="csrf" value="([^"]+)"',body).group(1).decode()
def login(c,email,password):
    _,body,_=fetch(c,'index.php?page=login')
    data=urllib.parse.urlencode(dict(action='login',email=email,password=password,csrf=token(body))).encode()
    status,body,_=fetch(c,'index.php?page=login',data)
    assert status==200 and b'Current sale' in body
    return token(body)
def png(width=2,height=2,color=b'\x20\x80\xa0'):
    def chunk(kind,data):return struct.pack('!I',len(data))+kind+data+struct.pack('!I',zlib.crc32(kind+data))
    return b'\x89PNG\r\n\x1a\n'+chunk(b'IHDR',struct.pack('!IIBBBBB',width,height,8,2,0,0,0))+chunk(b'IDAT',zlib.compress((b'\0'+color*width)*height))+chunk(b'IEND',b'')
def multipart(fields,file=None):
    boundary='marto-photo-test-boundary';parts=[]
    for key,value in fields.items():
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
    if file:
        name,mime,data=file
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="photo"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode()+data+b'\r\n')
    return b''.join(parts)+f'--{boundary}--\r\n'.encode(),{'Content-Type':f'multipart/form-data; boundary={boundary}'}
passed=0
def check(ok,label):
    global passed
    assert ok,label
    passed+=1;print(f'PASS PHOTO {passed}: {label}')
a,c,anon=client(),client(),client()
at=login(a,'admin@marto.test','IsolatedAdminTest!Only');ct=login(c,'cashier@marto.test','IsolatedCashierTest!Only')
if not json.loads(fetch(a,'api.php')[1])['shift']:
    fetch(a,'index.php?page=shifts',urllib.parse.urlencode(dict(action='open_shift',opening='0',csrf=at)).encode())
fields=dict(action='save_product',id='0',name='Photo test product',sku='PHOTO-TEST',unit_label='piece',price='10.00',category_id=json.loads(fetch(a,'api.php')[1])['products'][0]['category_id'],low_stock='5',active='1',csrf=at)
def save(file=None,changes=None,who=a):
    data=fields.copy();data.update(changes or {})
    body,headers=multipart(data,file)
    return fetch(who,'index.php?page=product_edit'+('&id='+str(data['id']) if str(data['id'])!='0' else ''),body,headers)
def products():return json.loads(fetch(a,'api.php')[1])['products']
before=len(products())
s,b,_=fetch(a,'index.php?page=product_edit');check(s==200 and b'multipart/form-data' in b and b'name="photo"' in b,'Admin gets optional upload field')
s,b,_=save();check(s==200 and len(products())==before+1,'Create product without photo')
p=next(p for p in products() if p['sku']=='PHOTO-TEST');fields['id']=str(p['id']);photo_url='product-photo.php?id='+str(p['id'])
check(int(p['has_photo'])==0 and fetch(a,photo_url)[0]==404,'No photo flag and no image resource for blank product')
s,b,_=save(('photo.png','image/png',png()+b'<?php echo "unsafe"; ?>'));check(s==200,'Admin uploads PNG')
s,first,h=fetch(a,photo_url);check(s==200 and h['Content-Type']=='image/jpeg' and first.startswith(b'\xff\xd8') and b'<?php' not in first,'Server re-encodes image and removes appended content')
check(int(next(p for p in products() if p['sku']=='PHOTO-TEST')['has_photo'])==1,'Catalog exposes photo flag without binary data')
check(fetch(c,photo_url)[1]==first,'Signed-in cashier can view product photo')
s,b,h=fetch(anon,photo_url);check(h.get('Content-Type','').startswith('text/html') and b'Welcome back' in b,'Anonymous request receives sign-in page, no photo')
s,b,_=save(changes={'name':'Edited photo test'});check(s==200 and fetch(a,photo_url)[1]==first,'Editing with no file preserves saved photo')
s,b,_=save(('bad.svg','image/png',b'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'));check(s==422 and fetch(a,photo_url)[1]==first,'SVG with forged MIME is rejected; old photo preserved')
s,b,_=save(('bad.png','image/png',b'\x89PNG\r\n\x1a\ninvalid'));check(s==422,'Corrupt image rejected')
s,b,_=save(('big.png','image/png',png()+b' '*(2*1024*1024)));check(s==422 and b'2 MB' in b,'Oversized upload gets helpful size error')
s,b,_=save(('wide.png','image/png',png(width=4097,height=1)));check(s==422 and b'4096' in b,'Excessive dimensions rejected before image decoding')
s,b,_=save(('valid.png','image/png',png()),{'name':''});check(s==422 and fetch(a,photo_url)[1]==first,'Invalid product fields do not change saved photo')
s,b,_=save(('valid.png','image/png',png()),{'csrf':'wrong'});check(s==419 and fetch(a,photo_url)[1]==first,'Upload requires valid CSRF token')
s,b,_=save(('valid.png','image/png',png()),{'csrf':ct},c);check(s==403 and fetch(a,photo_url)[1]==first,'Cashier cannot upload or edit product')
s,b,_=save(changes={'csrf':ct,'remove_photo':'1'},who=c);check(s==403 and fetch(a,photo_url)[1]==first,'Cashier cannot remove photo')
s,b,_=save(('valid.png','image/png',png()),{'remove_photo':'1'});check(s==422 and fetch(a,photo_url)[1]==first,'Conflicting remove and replacement request rejected')
s,b,_=save(('new.png','image/png',png(color=b'\xe0\x40\x20')));second=fetch(a,photo_url)[1];check(s==200 and second!=first,'Admin replaces photo')
s,b,_=save(('photo.jpg','image/jpeg',second));check(s==200,'Admin can upload JPEG')
s,b,_=save(changes={'remove_photo':'1'});check(s==200 and fetch(a,photo_url)[0]==404 and int(next(p for p in products() if p['sku']=='PHOTO-TEST')['has_photo'])==0,'Admin removal restores blank product photo')
save(('new.png','image/png',png()))
data=urllib.parse.urlencode(dict(action='delete',kind='product',id=fields['id'],confirm='yes',csrf=at)).encode()
s,b,_=fetch(a,'index.php?page=delete&kind=product&id='+fields['id'],data)
check(s==200 and len(products())==before and fetch(a,photo_url)[0]==404,'Deleting unused test product also removes its photo')
print(f'ALL {passed} PRODUCT PHOTO HTTP CHECKS PASSED')

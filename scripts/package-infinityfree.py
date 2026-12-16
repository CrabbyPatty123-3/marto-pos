"""Build an allowlisted InfinityFree website ZIP plus a separate fresh-install SQL.
Does not connect to any database or upload anything. Private login stays under work/.
"""
from pathlib import Path
import os,json,secrets,subprocess,zipfile,hashlib
root=Path(__file__).resolve().parent.parent
output=root/'outputs';output.mkdir(exist_ok=True)
source=root/'deploy/infinityfree'
php=os.environ.get('PHP_BIN','/Applications/XAMPP/xamppfiles/bin/php' if Path('/Applications/XAMPP/xamppfiles/bin/php').exists() else 'php')
files={}
def textfile(path):
 p=root/path
 if p.is_symlink():raise RuntimeError('Refusing symbolic source: '+path)
 return p.read_text()
def guard(text):
 needle='declare(strict_types=1);'
 if needle not in text:raise RuntimeError('Expected strict PHP source header.')
 return text.replace(needle,needle+"\nif(!defined('MARTO_WEB_ENTRY')) { http_response_code(404); exit; }",1)
def replace_once(text,old,new):
 if text.count(old)!=1:raise RuntimeError('Packaging assumption changed: '+old[:70])
 return text.replace(old,new,1)
for name in ['index.php','api.php','receipt-image.php','product-photo.php']:
 text=textfile('app/public/'+name)
 text=replace_once(text,'declare(strict_types=1);',"declare(strict_types=1);\ndefine('MARTO_WEB_ENTRY',true);")
 text=text.replace("__DIR__.'/../includes/", "__DIR__.'/private/includes/")
 files[name]=text
for name in ['assets/app.js','assets/style.css','robots.txt']:files[name]=textfile('app/public/'+name)
for name in ['environment.php','bootstrap.php','functions.php','actions.php','sales.php','views.php','sessions.php','product-photos.php']:
 text=textfile('deploy/infinityfree/environment.php' if name=='environment.php' else 'app/includes/'+name)
 if name=='functions.php':
  old='''    if(production()) {
        $ssl=$pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();
        if(empty($ssl['Value']))throw new RuntimeException('Encrypted database connection required.');
    }'''
  new='''    // InfinityFree-only artifact: connection_config restricts the internal host
    // and requires explicit acceptance of its documented non-TLS database link.
    $version=(string)$pdo->query('SELECT VERSION()')->fetchColumn();
    if(stripos($version,'MariaDB')!==false && (infinityfree_config()['allow_mariadb']??false)!==true)throw new RuntimeException('MariaDB needs a separate school/project decision.');'''
  text=replace_once(text,old,new)
 if name=='bootstrap.php':
  text=replace_once(text,"    if(!$hosted)ini_set('error_log',dirname(__DIR__).'/storage/logs/php.log');", "    ini_set('error_log',dirname(__DIR__).'/storage/logs/php.log');\n    if(PHP_SAPI!=='cli' && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off')) {http_response_code(426);exit('Open this website using HTTPS.');}")
 if name in ['views.php','functions.php']:
  for old,new in [('LOCAL EDITION','HOSTED TEST EDITION'),('Local workspace','Hosted test workspace'),('Saved on this computer','Saved on hosting'),('saved locally in MySQL','saved in the hosted database'),('Saved in MySQL','Saved on hosting'),('PHP + MYSQL','PHP · HOSTED TEST'),('saved local records','saved hosted records'),('local database service','hosting database service'),('local database','hosting database')]:text=text.replace(old,new)
 if name=='views.php':text=text.replace('Start the local database service, then reload this page.','Check the hosting database configuration, then reload this page.')
 files['private/includes/'+name]=guard(text)
# Hosted error messages must not instruct visitors to start services on their PC.
for path in list(files):
 files[path]=files[path].replace('local service','hosting service').replace('local services','hosting services').replace('local database','hosting database').replace('Check that PHP and MySQL are running.','Contact the site administrator.').replace('check local services','contact the site administrator')
files['.htaccess']=textfile('deploy/infinityfree/public.htaccess')
for folder in ['private','private/config','private/includes','private/storage','private/storage/logs']:
 files[folder+'/.htaccess']=textfile('deploy/infinityfree/private.htaccess')
files['private/config/hosting.php']=textfile('deploy/infinityfree/hosting.example.php')
# A unique hosted Admin is prepared without copying any local user or password.
private=root/'work/private';private.mkdir(parents=True,exist_ok=True)
access=private/'infinityfree-access.json'
if not access.exists():
 with access.open('x') as f:
  os.chmod(access,0o600);json.dump({'email':'admin@marto.test','password':secrets.token_hex(20)},f)
a=json.loads(access.read_text())
if not isinstance(a.get('password'),str) or len(a['password'])<16:raise RuntimeError('Invalid private hosted login file.')
hash_result=subprocess.run([php,'-r',"echo password_hash(stream_get_contents(STDIN),PASSWORD_DEFAULT);"],input=a['password'],capture_output=True,text=True,check=True).stdout
if not hash_result.startswith('$2y$'):raise RuntimeError('Unexpected password hash.')
def quote(value):return "'"+str(value).replace("'","''")+"'"
sql='-- Fresh InfinityFree TEST database only. Import into an EMPTY database using phpMyAdmin.\n'
sql+='-- No local records or passwords. Do not import this file over an existing store.\n'
sql+=textfile('database/schema.sql').replace('CREATE TABLE IF NOT EXISTS','CREATE TABLE')
sql+="\nSET time_zone = '+00:00';\nSTART TRANSACTION;\n"
def seed_key(prefix):
 return prefix+'-'+secrets.token_hex(16).upper()
sql+='INSERT INTO users(id,name,email,password_hash,role,status) VALUES('+','.join(map(quote,[seed_key('USR'),'Store Administrator',a['email'],hash_result,'admin','active']))+');\n'
for category in ['Drinks','Snacks','Pantry','Essentials']:
 sql+='INSERT INTO categories(id,name) VALUES('+quote(seed_key('CAT'))+','+quote(category)+');\n'
sql+="INSERT INTO settings(id,store_name,address) VALUES("+quote(seed_key('SET'))+",'marto. hosted test store','School project testing');\nCOMMIT;\n"
(output/'marto-infinityfree-schema.sql').write_text(sql)
md=private/'infinityfree-access.md';md.touch(mode=0o600)
md.write_text('# Private InfinityFree app login\n\nFor the NEW hosted test database only; not your hosting/FTP/database password. Never upload this file.\n\nEmail: `'+a['email']+'`\n\nPassword: `'+a['password']+'`\n\nThese work after importing the matching fresh-install SQL. Rebuilding the package does not reset a deployed account.\n')
# All archive files are explicitly assembled; no runtime or source-directory recursion.
for name,text in files.items():
 limit=10000 if name.endswith('.htaccess') else 1000000
 if len(text.encode())>limit:raise RuntimeError('Provider file size limit exceeded: '+name)
 if a['password'] in text:raise RuntimeError('Private credential leaked into upload.')
with zipfile.ZipFile(output/'marto-infinityfree.zip','w',zipfile.ZIP_DEFLATED) as z:
 for name,text in sorted(files.items()):z.writestr(name,text)
with zipfile.ZipFile(output/'marto-infinityfree.zip') as z:assert z.testzip() is None and set(z.namelist())==set(files)
(output/'infinityfree-manifest.json').write_text(json.dumps({name:hashlib.sha256(text.encode()).hexdigest() for name,text in sorted(files.items())},indent=2)+'\n')
print(f'InfinityFree upload ZIP: {len(files)} allowlisted files, placeholder DB settings only.')
print('Fresh schema SQL is separate from the ZIP. Unique hosted login saved privately; no live database was accessed.')

# Existing installations keep their own credentials, access rules and session driver.
update=['index.php','api.php','receipt-image.php','product-photo.php','assets/app.js',
        'private/includes/functions.php','private/includes/sales.php','private/includes/actions.php','private/includes/views.php']
with zipfile.ZipFile(output/'marto-infinityfree-update.zip','w',zipfile.ZIP_DEFLATED) as archive:
 for name in update:archive.writestr(name,files[name])

# A separate temporary index runs the same checked migration under the OLD Admin session.
functions=textfile('app/includes/functions.php')
generator=functions[functions.index('function new_key('):functions.index('function record_key(')]
migration=textfile('scripts/prefixed-keys.php').split('declare(strict_types=1);',1)[1]
embedded="if (!function_exists('new_key')) {\n"+generator+"}\n"+migration+"\n$schema=<<<'SQL'\n"+textfile('database/schema.sql')+"\nSQL;\n"
entry=replace_once(textfile('deploy/infinityfree/upgrade-index.php'),'// EMBED_KEY_MIGRATION',embedded)
with zipfile.ZipFile(output/'marto-infinityfree-migration-005.zip','w',zipfile.ZIP_DEFLATED) as archive:
 archive.writestr('index.php',entry)
 archive.writestr('api.php',"<?php http_response_code(503); exit('Maintenance in progress.');")

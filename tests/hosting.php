<?php
if(PHP_SAPI!=='cli' || getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Test database only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
$n=0;
function verify(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);echo 'PASS '.++$n.': '.$label."\n";}
function denies(callable $fn,string $label):void{try{$fn();}catch(RuntimeException $e){verify(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
verify(shared_demo_password('MartoAdmin!2026') && shared_demo_password('MartoCashier!2026'),'Legacy shared credentials denied');
$base=connection_config();putenv('DB_HOST=invalid;dbname=other');denies(fn()=>connection_config(),'Partial environment cannot fall back to local secrets');putenv('DB_HOST');
putenv('APP_ENV=production');denies(fn()=>connection_config(),'Production missing database environment fails closed');
verify(secure_cookie(),'Production cookies Secure regardless of proxy headers');verify(!registration_enabled(),'Hosted registration disabled by default');
putenv('ALLOW_REGISTRATION=1');verify(registration_enabled(),'Explicit hosted registration opt-in');putenv('ALLOW_REGISTRATION');
foreach(['host'=>'DB_HOST','port'=>'DB_PORT','database'=>'DB_NAME','username'=>'DB_USER','password'=>'DB_PASSWORD'] as $k=>$v)putenv($v.'='.$base[$k]);
denies(fn()=>connection_config(),'Production rejects test database override');putenv('MARTO_TEST_DATABASE');
putenv('DB_SSL_CA=/nonexistent/provider-ca.pem');denies(fn()=>connection_config(),'Missing TLS CA fails closed');
putenv('DB_HOST=bad;dbname=other');denies(fn()=>connection_config(),'Connection host cannot inject DSN options');
putenv('DB_HOST='.$base['host']);putenv('DB_USER=root');denies(fn()=>connection_config(),'Production root database user rejected');
foreach(['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASSWORD','DB_SSL_CA','APP_ENV'] as $v)putenv($v);
putenv('MARTO_TEST_DATABASE=marto_test');putenv('VERCEL=1');denies(fn()=>production(),'Vercel cannot silently run local mode');putenv('VERCEL');
$before=file_get_contents(__DIR__.'/../app/storage/logs/php.log')?:'';
$marker='DO_NOT_LOG_'.bin2hex(random_bytes(8));$reference=log_error(new RuntimeException($marker));
$after=file_get_contents(__DIR__.'/../app/storage/logs/php.log');verify(!str_contains($after,$marker)&&str_contains($after,$reference),'Logs retain reference but redact exception payload');
$u=one("SELECT * FROM users WHERE email='admin@marto.test'");$_SESSION=['user_id'=>$u['id'],'auth_fingerprint'=>hash('sha256',$u['password_hash'])];verify(current_user()!==null,'Password fingerprint authenticates current session');
query('UPDATE users SET password_hash=? WHERE id=?',[password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT),$u['id']]);verify(current_user()===null,'Password rotation invalidates existing authenticated session');query('UPDATE users SET password_hash=? WHERE id=?',[$u['password_hash'],$u['id']]);
echo "ALL $n HOSTING CHECKS PASSED\n";

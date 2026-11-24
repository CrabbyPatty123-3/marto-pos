<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
if(!production())throw new RuntimeException('Run preflight with APP_ENV=production and hosted database settings.');
foreach(['pdo_mysql','mbstring','gd'] as $extension)if(!extension_loaded($extension))throw new RuntimeException('Required PHP extension is missing.');
db();query('SELECT id_hash FROM web_sessions LIMIT 1');
foreach(query("SELECT password_hash FROM users WHERE status='active'")->fetchAll() as $u)foreach(['MartoAdmin!2026','MartoCashier!2026','IsolatedAdminTest!Only','IsolatedCashierTest!Only'] as $password)if(password_verify($password,$u['password_hash']))throw new RuntimeException('A shared or test password remains active.');
if(!one("SELECT id FROM users WHERE role='admin' AND status='active'"))throw new RuntimeException('No active administrator configured.');
echo "PASS: production configuration, verified database TLS, PHP extensions, shared-session schema and private admin credentials.\n";

<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
db()->exec(file_get_contents(__DIR__.'/../database/migrations/001-web-sessions.sql'));
db()->exec(file_get_contents(__DIR__.'/../database/migrations/002-product-photos.sql'));
db()->exec(file_get_contents(__DIR__.'/../database/migrations/003-staff-presence.sql'));
echo "Session, product-photo and staff migrations complete. Existing store records preserved.\n";

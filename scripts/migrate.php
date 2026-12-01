<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
db()->exec(file_get_contents(__DIR__.'/../database/migrations/001-web-sessions.sql'));
db()->exec(file_get_contents(__DIR__.'/../database/migrations/002-product-photos.sql'));
echo "Session and product-photo migrations complete. Existing store records preserved.\n";

<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
db()->exec(file_get_contents(__DIR__.'/../database/migrations/001-web-sessions.sql'));
echo "Shared-session migration complete. Existing store records preserved.\n";

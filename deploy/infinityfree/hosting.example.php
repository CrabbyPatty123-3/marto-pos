<?php
// This becomes private/config/hosting.php in the upload ZIP.
// Edit only the HOSTED copy. Never paste your local database credentials here.
if(!defined('MARTO_WEB_ENTRY')) { http_response_code(404); exit; }
return [
    'database'=>[
        'host'=>'REPLACE_WITH_DATABASE_HOSTNAME', // e.g. sql123.infinityfree.com
        'database'=>'REPLACE_WITH_FULL_DATABASE_NAME',
        'username'=>'REPLACE_WITH_DATABASE_USERNAME',
        'password'=>'REPLACE_WITH_HOSTING_DATABASE_PASSWORD',
    ],
    // Provider documentation says its internal DB connections do not use TLS.
    // Read the guide, then change this to true only for that provider connection.
    'allow_provider_database_without_tls'=>false,
    // Keep false for the agreed MySQL requirement. If SELECT VERSION() says MariaDB,
    // obtain the school/project decision before opting into that hosted engine.
    'allow_mariadb'=>false,
    // Set true temporarily to let group mates request pending cashier accounts.
    'allow_registration'=>false,
];

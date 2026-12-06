<?php
declare(strict_types=1);
// Used only by the generated InfinityFree package; local/Vercel settings are unchanged.
function infinityfree_config(): array {
    static $config=null;
    if($config===null) {
        $config=require dirname(__DIR__).'/config/hosting.php';
        if(!is_array($config))throw new RuntimeException('Invalid hosting configuration.');
    }
    return $config;
}
function production(): bool { return true; }
function secure_cookie(): bool { return true; }
function registration_enabled(): bool { return (infinityfree_config()['allow_registration']??false)===true; }
function shared_demo_password(string $value): bool { return in_array($value,['MartoAdmin!2026','MartoCashier!2026'],true); }
function connection_config(): array {
    if(getenv('MARTO_TEST_DATABASE'))throw new RuntimeException('Test overrides are not allowed in the upload package.');
    $config=infinityfree_config();$c=$config['database']??[];
    foreach(['host','database','username','password'] as $key) {
        if(!is_string($c[$key]??null) || $c[$key]==='' || str_contains($c[$key],'REPLACE_'))throw new RuntimeException('Complete the private InfinityFree database settings.');
    }
    // The no-TLS exception applies only to the provider's internal database hosts.
    if(!preg_match('/^sql[0-9]+\.(?:infinityfree\.com|epizy\.com|byetcluster\.com)$/D',$c['host']))throw new RuntimeException('Use the exact supported database hostname from the hosting panel.');
    if(!preg_match('/^[a-zA-Z0-9_]+$/D',$c['database']) || !preg_match('/^[a-zA-Z0-9_]+$/D',$c['username']) || strtolower($c['username'])==='root')throw new RuntimeException('Invalid hosting database details.');
    if(($config['allow_provider_database_without_tls']??false)!==true)throw new RuntimeException('Review and explicitly acknowledge the provider internal database transport.');
    $c['port']=3306;
    return $c;
}

<?php
declare(strict_types=1);
function production(): bool {
    $mode=getenv('APP_ENV')?:'local';
    if (!in_array($mode,['local','production'],true)) throw new RuntimeException('Invalid application environment.');
    if (getenv('VERCEL') && $mode!=='production') throw new RuntimeException('Hosted deployment requires production mode.');
    return $mode==='production';
}
function secure_cookie(): bool { return production() || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'); }
function registration_enabled(): bool { return !production() || getenv('ALLOW_REGISTRATION')==='1'; }
function shared_demo_password(string $value): bool { return in_array($value,['MartoAdmin!2026','MartoCashier!2026'],true); }
function connection_config(): array {
    $keys=['host'=>'DB_HOST','port'=>'DB_PORT','database'=>'DB_NAME','username'=>'DB_USER','password'=>'DB_PASSWORD'];
    $useEnv=production(); foreach($keys as $key) if(getenv($key)!==false) $useEnv=true;
    if ($useEnv) {
        $c=[];
        foreach($keys as $name=>$key) {
            $value=getenv($key);
            if($value===false || $value==='') throw new RuntimeException('Incomplete database environment.');
            $c[$name]=$value;
        }
    } else {
        $path=dirname(__DIR__).'/config/database.php';
        if(!is_file($path)) throw new RuntimeException('Local database configuration is missing.');
        $c=require $path;
    }
    if(!preg_match('/^[a-zA-Z0-9_.:-]+$/D',(string)$c['host']) || !preg_match('/^[a-zA-Z0-9_]+$/D',(string)$c['database']) || !ctype_digit((string)$c['port']) || (int)$c['port']<1 || (int)$c['port']>65535) throw new RuntimeException('Invalid connection configuration.');
    if(getenv('MARTO_TEST_DATABASE')) {
        if(production() || getenv('MARTO_TEST_DATABASE')!=='marto_test') throw new RuntimeException('Invalid test database override.');
        $c['database']='marto_test';
    }
    if(production()) {
        if(in_array(strtolower($c['username']),['root',''],true))throw new RuntimeException('Use a dedicated database account.');
        $c['ssl_ca']=getenv('DB_SSL_CA')?:'/etc/ssl/certs/ca-certificates.crt';
        if(!is_readable($c['ssl_ca']))throw new RuntimeException('A trusted database CA certificate is required.');
    }
    return $c;
}

<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('display_startup_errors','0');ini_set('log_errors','1');
ini_set('error_log','php://stderr');
require_once __DIR__.'/environment.php';
require_once __DIR__.'/functions.php';
require_once __DIR__.'/sales.php';
require_once __DIR__.'/actions.php';
require_once __DIR__.'/product-photos.php';
date_default_timezone_set('UTC');
function unavailable(Throwable $error): never {
    $reference=log_error($error);
    if(PHP_SAPI==='cli'){fwrite(STDERR,"Operation failed. Private diagnostic reference: $reference\n");exit(1);}
    http_response_code(503);header('Content-Type: text/plain; charset=utf-8');echo "The service is temporarily unavailable. Reference: $reference";exit;
}
set_exception_handler('unavailable');
// Never send raw PHP/SQL messages to the browser or include submitted values in logs.
set_error_handler(function(int $severity,string $message,string $file,int $line): bool {
    if(!(error_reporting() & $severity))return false;
    throw new ErrorException('PHP runtime error',0,$severity,$file,$line);
});
try {
    $hosted=production();
    if(!$hosted)ini_set('error_log',dirname(__DIR__).'/storage/logs/php.log');
    if(PHP_SAPI!=='cli') {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
        header('Cache-Control: no-store, private');
        if($hosted)header('Strict-Transport-Security: max-age=31536000');
        session_name($hosted?'__Host-marto_session':'marto_session');
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');ini_set('session.gc_maxlifetime','1800');
        if($hosted || getenv('SESSION_DRIVER')==='database') {
            require_once __DIR__.'/sessions.php';session_set_save_handler(new DatabaseSessions(),true);
        } else session_save_path(dirname(__DIR__).'/storage/sessions');
        session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>secure_cookie(),'path'=>'/']);
        session_start();
        if(isset($_SESSION['user_id']) && (time()-($_SESSION['last_seen']??0)>1800 || time()-($_SESSION['signed_in']??0)>28800)) {
            forget_presence();$_SESSION=[];session_regenerate_id(true);
        }
        // Automatic presence checks must not extend the 30-minute idle sign-in timeout.
        if(isset($_SESSION['user_id']) && !isset($_GET['heartbeat']))$_SESSION['last_seen']=time();
    }
} catch(Throwable $error){unavailable($error);}

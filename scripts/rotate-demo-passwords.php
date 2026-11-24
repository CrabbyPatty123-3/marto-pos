<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
require __DIR__.'/private-access.php';
$changes=[];
foreach(query('SELECT id,email,password_hash FROM users')->fetchAll() as $user) {
    foreach(['MartoAdmin!2026','MartoCashier!2026'] as $old)if(password_verify($old,$user['password_hash'])) {
        $changes[]=['id'=>$user['id'],'email'=>$user['email'],'password'=>bin2hex(random_bytes(18)),'old_hash'=>$user['password_hash']];break;
    }
}
if(!$changes){echo "No shared demo passwords remain. No accounts changed.\n";exit;}
// Write recoverable private credentials BEFORE changing the database; never print them.
save_private_access(array_map(fn($u)=>['email'=>$u['email'],'password'=>$u['password']],$changes));
transaction(function()use($changes){foreach($changes as $u) {
    if(query('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?',[password_hash($u['password'],PASSWORD_DEFAULT),$u['id'],$u['old_hash']])->rowCount()!==1)throw new RuntimeException('Account changed during rotation.');
}});
echo count($changes)." shared passwords replaced. Existing sessions are invalidated by the password fingerprint check. Private details: work/private/app-access.md\n";

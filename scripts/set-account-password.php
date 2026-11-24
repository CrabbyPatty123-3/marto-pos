<?php
// Read the password from STDIN (a password manager pipe or hidden terminal read), never argv.
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
$email=$argv[1]??'';if(!filter_var($email,FILTER_VALIDATE_EMAIL))exit("Usage: php scripts/set-account-password.php account@example.com < private-password-file\n");
$password=rtrim(stream_get_contents(STDIN),"\r\n");
if(strlen($password)<16 || strlen($password)>72 || shared_demo_password($password))throw new DomainException('Use a private password of 16–72 bytes.');
if(!one('SELECT id FROM users WHERE email=?',[$email]))throw new DomainException('Account not found.');
query("UPDATE users SET password_hash=?,status='active' WHERE email=?",[password_hash($password,PASSWORD_DEFAULT),strtolower($email)]);
echo "Password replaced and account activated. Old sessions no longer authenticate.\n";

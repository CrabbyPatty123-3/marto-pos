<?php
// Used only by CLI maintenance, never included in the hosted artifact.
function save_private_access(array $accounts): void {
    $directory=dirname(__DIR__).'/work/private';
    if(!is_dir($directory) && !mkdir($directory,0700,true))throw new RuntimeException('Cannot create private directory.');
    chmod($directory,0700);
    $path=$directory.'/app-access.json';
    $file=fopen($path,'x');
    if(!$file)throw new RuntimeException('Private access file already exists; move it to a secure backup before replacing credentials.');
    chmod($path,0600);
    fwrite($file,json_encode($accounts,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");fclose($file);
    $markdown="# Private app sign-in details\n\nThese replace the earlier shared demo passwords. Do not upload or share this file publicly.\n\n";
    foreach($accounts as $account)$markdown.='- '.$account['email'].' — `'.$account['password']."`\n";
    $md=$directory.'/app-access.md';file_put_contents($md,$markdown);chmod($md,0600);
}

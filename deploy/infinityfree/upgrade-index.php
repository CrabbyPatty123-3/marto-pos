<?php
declare(strict_types=1);
// Temporary maintenance entry. The package builder embeds the schema and CLI migration.
define('MARTO_WEB_ENTRY',true);
require __DIR__.'/private/includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
if (one("SHOW COLUMNS FROM users LIKE 'id'")['Type']==='char(36)') {
    exit('The key upgrade has already run. Install the matching website update.');
}
$user=current_user();
if (!$user || $user['role']!=='admin') {
    http_response_code(403);
    exit('Under maintenance. The operator needs an existing Admin session.');
}
if ($_SERVER['REQUEST_METHOD']==='GET') {
    echo '<h1>Upgrade record IDs</h1><form method="post">'.csrf_field()
        .'<label><input type="checkbox" name="ready" value="yes" required> I exported a backup and paused all register activity.</label>'
        .'<p><button>Upgrade this database once</button></p></form>';
    exit;
}
if ($_SERVER['REQUEST_METHOD']!=='POST' || ($_POST['ready']??'')!=='yes') {
    http_response_code(400);exit('Invalid upgrade request.');
}
check_csrf($_POST);
require_admin($user);
// EMBED_KEY_MIGRATION
migrate_keys($schema);
$_SESSION=[];
echo 'Upgrade complete. Install the website update now, then sign in again.';

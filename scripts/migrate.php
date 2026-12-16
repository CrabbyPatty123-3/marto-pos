<?php
if(PHP_SAPI!=='cli')exit('CLI only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
db()->exec(file_get_contents(__DIR__.'/../database/migrations/001-web-sessions.sql'));
db()->exec(file_get_contents(__DIR__.'/../database/migrations/002-product-photos.sql'));
db()->exec(file_get_contents(__DIR__.'/../database/migrations/003-staff-presence.sql'));
// MySQL commits each ALTER separately. Resume safely after an interrupted upgrade.
$statements=file(__DIR__.'/../database/migrations/004-public-ids.sql',FILE_SKIP_EMPTY_LINES);
foreach($statements as $i=>$sql) {
    if (!preg_match('/^ALTER TABLE ([a-z_]+) ADD COLUMN /',$sql,$match)) continue;
    $column=one("SELECT COLUMN_KEY,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name='public_id'",[$match[1]]);
    if (!$column) db()->exec($sql);
    elseif ($column['COLUMN_KEY']!=='UNI') throw new RuntimeException('Unexpected public ID definition.');
    elseif ($column['IS_NULLABLE']==='NO' && $column['COLUMN_DEFAULT']) continue;
    db()->exec($statements[$i+1]); // Fill only missing IDs.
    db()->exec($statements[$i+2]); // Require and generate IDs for future inserts.
}
echo "Migrations complete, including random public IDs.\n";
require_once __DIR__.'/prefixed-keys.php';
migrate_keys(file_get_contents(__DIR__.'/../database/schema.sql'));
echo "Prefixed keys verified.\n";

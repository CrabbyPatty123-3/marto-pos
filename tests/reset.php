<?php
if(PHP_SAPI!=='cli'||getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Test database only.');
require_once __DIR__.'/../app/includes/bootstrap.php';
if(query('SELECT DATABASE()')->fetchColumn()!=='marto_test')exit('Wrong database.');
db()->exec('SET FOREIGN_KEY_CHECKS=0');
foreach(query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) { if(!preg_match('/^[a-z_]+$/',$table))exit('Unexpected table.');db()->exec('DROP TABLE `'.$table.'`'); }
db()->exec('SET FOREIGN_KEY_CHECKS=1');
require __DIR__.'/../scripts/install.php';

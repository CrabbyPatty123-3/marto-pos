<?php
// Export a freshly seeded test fixture, never a live store database.
if(PHP_SAPI!=='cli'||getenv('MARTO_TEST_DATABASE')!=='marto_test')exit('Fresh marto_test fixture required.');
require_once __DIR__.'/../app/includes/bootstrap.php';
if((int)one('SELECT COUNT(*) n FROM sales')['n'] || (int)one('SELECT COUNT(*) n FROM users')['n']!==2 || (int)one('SELECT COUNT(*) n FROM products')['n']!==12)exit('Refusing to export anything other than the clean demo fixture.');
$sql="-- marto. v1 clean sample export. Import into an EMPTY MySQL database.\n-- No local server credentials; all exported accounts are disabled with unrecoverable random passwords.\n".file_get_contents(__DIR__.'/../database/schema.sql')."\nSET time_zone = '+00:00';\nSTART TRANSACTION;\n";
foreach(['users','categories','products','settings','stock_movements'] as $table) {
    foreach(query('SELECT * FROM `'.$table.'` ORDER BY id')->fetchAll() as $row){
        unset($row['public_id']); // Generate fresh identifiers on each import.
        if($table==='users'){$row['password_hash']=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);$row['status']='disabled';}
        $values=array_map(fn($v)=>$v===null?'NULL':db()->quote((string)$v),array_values($row));
        $sql.='INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',$values).");\n";
    }
}
$sql.="COMMIT;\n";file_put_contents(__DIR__.'/../database/marto-v1-demo.sql',$sql);echo "Exported clean schema and demo data.\n";

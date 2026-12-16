<?php
declare(strict_types=1);

// Run offline, with all writers paused. Each original table stays intact until
// every replacement has passed foreign-key checks and a row-by-row comparison.
function migrate_keys(string $schema): void {
    $prefixes=['users'=>'USR','categories'=>'CAT','products'=>'PRD','shifts'=>'SHF',
        'baskets'=>'BSK','sales'=>'SAL','sale_items'=>'ITM','payments'=>'PAY',
        'returns'=>'RET','stock_movements'=>'MOV','settings'=>'SET','login_attempts'=>'LOG'];
    $links=['category_id'=>'categories','user_id'=>'users','cashier_id'=>'users',
        'actor_id'=>'users','admin_id'=>'users','product_id'=>'products','shift_id'=>'shifts',
        'basket_id'=>'baskets','sale_id'=>'sales','sale_item_id'=>'sale_items','return_id'=>'returns'];
    $tables=[...array_keys($prefixes),'product_photos','user_presence','retired_users'];
    $type=one("SHOW COLUMNS FROM users LIKE 'id'")['Type'];
    if ($type==='char(36)') return;
    if (!str_contains($type,'int') || !query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn()) {
        throw new RuntimeException('Unexpected schema or disabled foreign keys.');
    }
    $created=[]; $renames=[];
    $available=query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach($tables as $table) {
        if (!in_array($table,$available,true) || in_array("k5_$table",$available,true) || in_array("old5_$table",$available,true)) {
            throw new RuntimeException("Check migration state for $table.");
        }
        if (!one("SHOW COLUMNS FROM `$table` LIKE 'public_id'")) throw new RuntimeException('Complete migration 004 first.');
    }
    // web_sessions already uses a hashed key. Never copy or rewrite its payload.
    try {
        foreach($tables as $table) {
            if(!preg_match("/CREATE TABLE IF NOT EXISTS $table \\(.*?ENGINE=InnoDB;/s",$schema,$match)) {
                throw new RuntimeException("Missing schema for $table.");
            }
            $ddl=str_replace(['CREATE TABLE IF NOT EXISTS ','REFERENCES '],['CREATE TABLE k5_','REFERENCES k5_'],$match[0]);
            db()->exec($ddl);
            $created[]=$table;
            $renames[]="`$table` TO `old5_$table`, `k5_$table` TO `$table`";
        }
        transaction(function() use($tables,$prefixes,$links) {
            $maps=[]; $positions=[];
            foreach($tables as $table) {
                $hasId=isset($prefixes[$table]);
                $order=$hasId?'id':'public_id';
                $read=db()->prepare("SELECT * FROM `$table` WHERE $order>? ORDER BY $order LIMIT 1");
                $count=(int)query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                $last=$hasId?0:'';
                $insert=null;
                $check=db()->prepare("SELECT * FROM `k5_$table` WHERE public_id=?");
                // Bound memory even when product photos are large.
                for($i=0;$i<$count;$i++) {
                    $read->bindValue(1,$last,$hasId?PDO::PARAM_INT:PDO::PARAM_STR);
                    $read->execute(); $row=$read->fetch(); $read->closeCursor();
                    if (!$row) throw new RuntimeException("Missing source row in $table.");
                    $last=$row[$order];
                    if ($hasId) {
                        $old=$row['id'];
                        $row['id']=$maps[$table][$old]=new_key($prefixes[$table]);
                        if ($table==='sales') $row['receipt_no']=$old;
                        if ($table==='sale_items') {
                            $sale=$row['sale_id'];
                            $row['line_position']=$positions[$sale]=($positions[$sale]??0)+1;
                        }
                        if ($table==='products') $row['created_at']=null; // Original catalog had no creation timestamp.
                    }
                    foreach($links as $field=>$parent) {
                        if(isset($row[$field])) $row[$field]=$maps[$parent][$row[$field]]??throw new RuntimeException("Broken $table.$field");
                    }
                    if ($table==='baskets') {
                        $items=json_decode($row['items_json'],true,512,JSON_THROW_ON_ERROR);
                        foreach($items as &$item) {
                            // Deleted catalog entries in drafts must stay unavailable.
                            $item['id']=$maps['products'][$item['id']]??=new_key('PRD');
                        }
                        unset($item);
                        $row['items_json']=json_encode($items,JSON_THROW_ON_ERROR);
                    }
                    if (!$insert) {
                        $columns=implode('`,`',array_keys($row));
                        $values=implode(',',array_fill(0,count($row),'?'));
                        $insert=db()->prepare("INSERT INTO `k5_$table` (`$columns`) VALUES ($values)");
                    }
                    $insert->execute(array_values($row));
                    $check->execute([$row['public_id']]);$saved=$check->fetch();$check->closeCursor();
                    if (!$saved || count($saved)!==count($row)) throw new RuntimeException("Column mismatch in $table.");
                    foreach($row as $field=>$value) {
                        $same=$field==='items_json' ? json_decode($saved[$field],true)==json_decode($value,true) : $saved[$field]===$value;
                        if (!$same) throw new RuntimeException("Mismatch in $table.$field");
                    }
                }
                if((int)query("SELECT COUNT(*) FROM `k5_$table`")->fetchColumn()!==$count) throw new RuntimeException("Count mismatch in $table.");
            }
        });
        db()->exec('RENAME TABLE '.implode(', ',$renames));
    } catch(Throwable $error) {
        foreach(array_reverse($created) as $table) db()->exec("DROP TABLE IF EXISTS `k5_$table`");
        throw $error;
    }
    // The external backup is retained. Remove the replaced tables child-first.
    foreach(array_reverse($tables) as $table) db()->exec("DROP TABLE `old5_$table`");
}

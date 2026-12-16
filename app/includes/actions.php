<?php
declare(strict_types=1);

function authenticate(array $data): void {
    $email=strtolower(field($data,'email','Email',190));
    $password=$data['password']??'';
    if (!is_string($password) || strlen($password)<1 || strlen($password)>72) throw new DomainException('Password must contain 1–72 bytes.');
    $bucket=hash('sha256','login:'.$email);
    $recent=one('SELECT COUNT(*) AS n FROM login_attempts WHERE bucket=? AND attempted_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE',[$bucket]);
    if ((int)$recent['n']>=8) throw new DomainException('Too many sign-in attempts. Try again in 15 minutes.');
    $user=one('SELECT * FROM users WHERE email=?',[$email]);
    if (shared_demo_password($password) || !$user || !password_verify($password,$user['password_hash'])) {
        query('INSERT INTO login_attempts(id,bucket) VALUES(?,?)',[new_key('LOG'),$bucket]);
        throw new DomainException('Sign-in failed. Check your credentials and that your account is approved.');
    }
    if ($user['status']!=='active') {
        query('INSERT INTO login_attempts(id,bucket) VALUES(?,?)',[new_key('LOG'),$bucket]);
        throw new DomainException($user['status']==='disabled'?'Account Disabled.':'Your account is awaiting administrator approval.');
    }
    query('DELETE FROM login_attempts WHERE bucket=?',[$bucket]);
    session_regenerate_id(true);
    $_SESSION=['user_id'=>$user['id'],'auth_fingerprint'=>hash('sha256',$user['password_hash']),'signed_in'=>time(),'last_seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
    touch_presence($user);
    setcookie('marto_email',isset($data['remember'])?$email:'',['expires'=>isset($data['remember'])?time()+2592000:time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>secure_cookie()]);
}

function register_cashier(array $data): void {
    if(!registration_enabled())throw new DomainException('Registration is disabled. Ask the store administrator for access.');
    $name=field($data,'name','Full name',80);
    $email=strtolower(field($data,'email','Email',190));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
    $password=$data['password']??'';
    if (!is_string($password) || strlen($password)<1 || strlen($password)>72) throw new DomainException('Password must contain 1–72 bytes.');
    if(shared_demo_password($password))throw new DomainException('Choose a new private password.');
    if (strlen($password)<10) throw new DomainException('Use a password with at least 10 characters.');
    if (!is_string($data['confirm_password']??null) || $password!==$data['confirm_password']) throw new DomainException('Passwords do not match.');
    if (one('SELECT id FROM users WHERE email=?',[$email])) throw new DomainException('That email is already registered.');
    // A registration request never supplies its own role or active status.
    query("INSERT INTO users(id,name,email,password_hash,role,status) VALUES(?,?,?,?,'cashier','pending')",[new_key('USR'),$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
}

function save_category(array $user,array $data): void {
    require_admin($user);
    $name=field($data,'name','Category name',60);
    $id=record_key($data['id']??'0','CAT',true);
    $active=isset($data['active'])?1:0;
    if ($id) {
        if (!one('SELECT id FROM categories WHERE id=?',[$id])) throw new DomainException('Category not found.');
        query('UPDATE categories SET name=?,active=? WHERE id=?',[$name,$active,$id]);
    } else query('INSERT INTO categories(id,name,active) VALUES(?,?,?)',[new_key('CAT'),$name,$active]);
}

function save_product(array $user,array $data,?array $photo=null): void {
    require_admin($user);
    $name=field($data,'name','Product name',100);
    $sku=strtoupper(field($data,'sku','SKU',40));
    if (!preg_match('/^[A-Z0-9][A-Z0-9_-]*$/D',$sku)) throw new DomainException('SKU can contain letters, numbers, hyphens and underscores.');
    $unit=field($data,'unit_label','Unit / size',60);
    $price=parse_money($data['price']??'','Selling price');
    if ($price<1 || $price>100000000) throw new DomainException('Selling price must be between ₱0.01 and ₱1,000,000.');
    $category=record_key($data['category_id']??'','CAT');
    if (!one('SELECT id FROM categories WHERE id=?',[$category])) throw new DomainException('Choose an existing category.');
    $threshold=number_input($data['low_stock']??'','Low-stock threshold',0);
    $id=record_key($data['id']??'0','PRD',true);
    $active=isset($data['active'])?1:0;
    if (one('SELECT id FROM products WHERE sku=? AND id<>?',[$sku,$id])) throw new DomainException('That SKU is already in use.');
    $image=uploaded_product_photo($photo);
    if ($image!==null && isset($data['remove_photo'])) throw new DomainException('Choose either a replacement photo or Remove photo.');
    transaction(function() use($id,$name,$sku,$unit,$price,$category,$threshold,$active,$image,$data) {
        if ($id) {
            if (!one('SELECT id FROM products WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Product not found.');
            query('UPDATE products SET name=?,sku=?,unit_label=?,price_cents=?,category_id=?,low_stock=?,active=? WHERE id=?',[$name,$sku,$unit,$price,$category,$threshold,$active,$id]);
        } else {
            $id=new_key('PRD'); query('INSERT INTO products(id,name,sku,unit_label,price_cents,category_id,low_stock,active) VALUES(?,?,?,?,?,?,?,?)',[$id,$name,$sku,$unit,$price,$category,$threshold,$active]);

        }
        if ($image!==null || isset($data['remove_photo'])) {
            query('DELETE FROM product_photos WHERE product_id=?',[$id]);
            if ($image!==null) query('INSERT INTO product_photos(product_id,image_data) VALUES(?,?)',[$id,$image]);
        }
    });
}

function delete_record(array $user,array $data): void {
    require_admin($user);
    if (($data['confirm']??'')!=='yes') throw new DomainException('Confirm deletion first.');
    $id=record_key($data['id']??'',(($data['kind']??'')==='category'?'CAT':'PRD'));
    if (($data['kind']??'')==='category') {
        transaction(function() use($id) {
            // Lock the parent while checking dependants; a concurrent product cannot slip in.
            if (!one('SELECT id FROM categories WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Category not found.');
            if (one('SELECT id FROM products WHERE category_id=? LIMIT 1',[$id])) throw new DomainException('This category has products. Reassign them or deactivate the category.');
            query('DELETE FROM categories WHERE id=?',[$id]);
        });
    } elseif (($data['kind']??'')==='product') {
        transaction(function() use($id) {
            $p=one('SELECT stock_qty FROM products WHERE id=? FOR UPDATE',[$id]);
            if (!$p) throw new DomainException('Product not found.');
            if ($p['stock_qty'] || one('SELECT id FROM stock_movements WHERE product_id=? LIMIT 1',[$id]) || one('SELECT id FROM sale_items WHERE product_id=? LIMIT 1',[$id])) {
                throw new DomainException('This product has stock or recorded history. Deactivate it to preserve records.');
            }
            query('DELETE FROM products WHERE id=?',[$id]);
        });
    } else throw new DomainException('Unknown record type.');
}

function adjust_stock(array $user,array $data): void {
    require_admin($user);
    $id=record_key($data['product_id']??'','PRD');
    $qty=number_input($data['quantity']??'','Quantity');
    $direction=field($data,'direction','Direction',10);
    if (!in_array($direction,['add','deduct'],true)) throw new DomainException('Choose add or deduct.');
    $reason=field($data,'reason','Adjustment reason',180);
    $delta=$direction==='add'?$qty:-$qty;
    transaction(function() use($user,$id,$delta,$reason) {
        lock_operator($user['id']);
        $p=one('SELECT stock_qty FROM products WHERE id=? FOR UPDATE',[$id]);
        if (!$p) throw new DomainException('Product not found.');
        $after=(int)$p['stock_qty']+$delta;
        if ($after<0 || $after>1000000) throw new DomainException('Adjustment would put stock outside 0–1,000,000 units.');
        query('UPDATE products SET stock_qty=? WHERE id=?',[$after,$id]);
        query('INSERT INTO stock_movements(id,product_id,actor_id,quantity_delta,reason) VALUES(?,?,?,?,?)',[new_key('MOV'),$id,$user['id'],$delta,$reason]);
    });
}

function open_shift(array $user,array $data): void {
    $opening=parse_money($data['opening']??'','Opening cash');
    transaction(function() use($user,$opening) {
        lock_operator($user['id']);
        if (active_shift($user['id'],true)) throw new DomainException('You already have an open shift.');
        query('INSERT INTO shifts(id,user_id,opening_cents) VALUES(?,?,?)',[new_key('SHF'),$user['id'],$opening]);
    });
}

function close_shift(array $user,array $data): void {
    $counted=parse_money($data['counted']??'','Counted cash');
    transaction(function() use($user,$counted) {
        lock_operator($user['id']);
        $shift=active_shift($user['id'],true);
        if (!$shift) throw new DomainException('No open shift was found.');
        $expected=expected_cash($shift);
        query('UPDATE shifts SET closed_at=UTC_TIMESTAMP(),expected_cents=?,counted_cents=?,difference_cents=? WHERE id=?',[$expected,$counted,$counted-$expected,$shift['id']]);
    });
}

function update_user_status(array $user,array $data): void {
    require_admin($user);
    $id=record_key($data['id']??'','USR');
    $status=field($data,'status','Account status',10);
    if (!in_array($status,['active','disabled'],true)) throw new DomainException('Choose active or disabled.');
    if ($id===$user['id']) throw new DomainException('You cannot disable your own account.');
    transaction(function() use($id,$status) {
        $target=one("SELECT id FROM users WHERE id=? AND role='cashier' AND NOT EXISTS(SELECT 1 FROM retired_users r WHERE r.user_id=users.id) FOR UPDATE",[$id]);
        if (!$target) throw new DomainException('Cashier account not found.');
        if ($status==='disabled' && active_shift($id)) throw new DomainException('This cashier must close their shift before being disabled.');
        query('UPDATE users SET status=? WHERE id=?',[$status,$id]);
        if($status==='disabled') query('DELETE FROM user_presence WHERE user_id=?',[$id]);
    });
}

function update_settings(array $user,array $data): void {
    require_admin($user);
    $name=field($data,'store_name','Store name',100);
    $address=field($data,'address','Store address',180);
    query('UPDATE settings SET store_name=?,address=? LIMIT 1',[$name,$address]);
}

function delete_staff(array $user,array $data): void {
    require_admin($user);
    if(($data['confirm']??'')!=='yes') throw new DomainException('Confirm account deletion first.');
    $id=record_key($data['id']??'','USR');
    transaction(function() use($id,$user) {
        $target=one("SELECT id FROM users WHERE id=? AND role='cashier' FOR UPDATE",[$id]);
        if(!$target || $id===$user['id']) throw new DomainException('Only cashier accounts can be deleted.');
        if(active_shift($id)) throw new DomainException('This cashier must close their shift before being deleted.');
        // Keep all sales, shifts, stock movements and saved baskets available for history.
        $history=false;
        foreach(['shifts'=>'user_id','sales'=>'cashier_id','returns'=>'admin_id','stock_movements'=>'actor_id'] as $table=>$column) {
            if(one("SELECT id FROM $table WHERE $column=? LIMIT 1",[$id])) $history=true;
        }
        if(one("SELECT id FROM baskets WHERE user_id=? AND (status<>'active' OR JSON_LENGTH(items_json)>0) LIMIT 1",[$id])) $history=true;
        query('DELETE FROM user_presence WHERE user_id=?',[$id]);
        if($history) {
            query("UPDATE users SET status='disabled',password_hash=? WHERE id=?",[password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),$id]);
            query('INSERT IGNORE INTO retired_users(user_id) VALUES(?)',[$id]);
        } else {
            query('DELETE FROM baskets WHERE user_id=?',[$id]);
            query('DELETE FROM users WHERE id=?',[$id]);
        }
    });
}

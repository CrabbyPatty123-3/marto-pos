<?php
declare(strict_types=1);

function lock_operator(string $id): void {
    $row = one("SELECT id FROM users WHERE id=? AND status='active' FOR UPDATE", [$id]);
    if (!$row) throw new DomainException('This account is no longer active.');
}

function active_basket(string $userId): array {
    // Locking the owner serializes basket creation even across two browser tabs.
    return transaction(function () use ($userId) {
        lock_operator($userId);
        $basket = one("SELECT * FROM baskets WHERE user_id=? AND status='active' ORDER BY updated_at DESC LIMIT 1", [$userId]);
        if ($basket) return $basket;
        $basketId=new_key('BSK'); query("INSERT INTO baskets(id,user_id,items_json,checkout_token) VALUES(?,?, '[]', ?)", [$basketId,$userId, bin2hex(random_bytes(16))]);
        return one('SELECT * FROM baskets WHERE id=?', [$basketId]);
    });
}

function product_rows(): array {
    return query('SELECT p.*,EXISTS(SELECT 1 FROM product_photos ph WHERE ph.product_id=p.id) AS has_photo,c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 ORDER BY p.created_at,p.name')->fetchAll();
}

function basket_lines(array $basket): array {
    $items = json_decode($basket['items_json'], true, 512, JSON_THROW_ON_ERROR);
    $lines = [];
    foreach ($items as $item) {
        $p = one('SELECT p.*,c.active AS category_active FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?', [$item['id']]);
        $lines[] = [
            'id'=>$item['id'], 'qty'=>(int)$item['qty'],
            'name'=>$p['name'] ?? 'Removed product', 'unit'=>$p['unit_label'] ?? '',
            'price'=>(int)($p['price_cents'] ?? 0), 'quoted_price'=>(int)$item['price'],
            'stock'=>(int)($p['stock_qty'] ?? 0),
            'available'=>$p && $p['active'] && $p['category_active'],
        ];
    }
    return $lines;
}

function pos_state(array $user): array {
    $basket = active_basket($user['id']);
    $shift=active_shift($user['id']);
    return ['basket'=>['id'=>$basket['id'],'version'=>(int)$basket['version'],'token'=>$basket['checkout_token'],'items'=>basket_lines($basket)],
        'products'=>$shift?product_rows():[], 'shift'=>$shift,
        'held_count'=>(int)one("SELECT COUNT(*) AS n FROM baskets WHERE user_id=? AND status='held'",[$user['id']])['n'],
        'user'=>['name'=>$user['name'],'role'=>$user['role']], 'csrf'=>csrf()];
}

function locked_basket(array $user, array $data): array {
    $id = record_key($data['basket_id'] ?? '','BSK');
    $basket = one("SELECT * FROM baskets WHERE id=? AND user_id=? AND status='active' FOR UPDATE", [$id,$user['id']]);
    if (!$basket) throw new DomainException('This basket is no longer active. Refresh to load your saved sale.');
    if ((int)$basket['version'] !== number_input($data['version'] ?? '', 'Basket version')) {
        throw new DomainException('This basket changed in another tab. Refresh before continuing.');
    }
    return $basket;
}

function change_basket(array $user, array $data): void {
    transaction(function () use ($user,$data) {
        lock_operator($user['id']);
        $basket = locked_basket($user,$data);
        $items = json_decode($basket['items_json'], true);
        $operation = $data['operation'] ?? '';
        if($operation==='add' && !active_shift($user['id'],true)) throw new DomainException('Open your shift before adding products.');
        if ($operation === 'clear') $items = [];
        elseif ($operation === 'review_prices') {
            foreach ($items as &$item) {
                $p = one('SELECT price_cents FROM products WHERE id=?',[$item['id']]);
                if (!$p) throw new DomainException('Remove unavailable products first.');
                $item['price'] = (int)$p['price_cents'];
            }
            unset($item);
        } else {
            $id = record_key($data['product_id'] ?? '','PRD');
            $index = array_search($id, array_column($items,'id'), true);
            $quantity = $index === false ? 0 : $items[$index]['qty'];
            if ($operation === 'add') $quantity++;
            elseif ($operation === 'decrease') $quantity--;
            elseif ($operation === 'remove') $quantity = 0;
            else throw new DomainException('Unknown basket action.');
            if ($quantity <= 0) {
                if ($index !== false) array_splice($items,$index,1);
            } else {
                $p = one('SELECT p.*,c.active AS category_active FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?',[$id]);
                if (!$p || !$p['active'] || !$p['category_active']) throw new DomainException('This product is unavailable.');
                if ($quantity > (int)$p['stock_qty'] || $quantity > 9999) throw new DomainException('Quantity exceeds the available stock or per-item limit.');
                if ($index === false) {
                    if (count($items) >= 50) throw new DomainException('A basket can contain up to 50 different products.');
                    $items[] = ['id'=>$id,'qty'=>$quantity,'price'=>(int)$p['price_cents']];
                } else $items[$index]['qty'] = $quantity;
            }
        }
        query('UPDATE baskets SET items_json=?,version=version+1 WHERE id=?',[json_encode(array_values($items)),$basket['id']]);
    });
}

function hold_basket(array $user, array $data): void {
    transaction(function () use ($user,$data) {
        lock_operator($user['id']);
        $basket=locked_basket($user,$data);
        if (!json_decode($basket['items_json'],true)) throw new DomainException('Add items before holding a sale.');
        query("UPDATE baskets SET status='held',version=version+1 WHERE id=?",[$basket['id']]);
    });
}

function resume_basket(array $user, string $id): void {
    transaction(function () use ($user,$id) {
        lock_operator($user['id']);
        if(!active_shift($user['id'],true)) throw new DomainException('Open your shift before resuming a sale.');
        $target=one("SELECT * FROM baskets WHERE id=? AND user_id=? AND status='held' FOR UPDATE",[$id,$user['id']]);
        if (!$target) throw new DomainException('Held sale not found.');
        $active=one("SELECT * FROM baskets WHERE user_id=? AND status='active' FOR UPDATE",[$user['id']]);
        if ($active) query('UPDATE baskets SET status=?,version=version+1 WHERE id=?',[json_decode($active['items_json'],true)?'held':'discarded',$active['id']]);
        query("UPDATE baskets SET status='active',version=version+1 WHERE id=?",[$target['id']]);
    });
}

// Largest-remainder allocation preserves every centavo when a discount is refunded.
function allocate_discount(array $lineTotals, int $discount): array {
    $subtotal=array_sum($lineTotals);
    $parts=[]; $fractions=[];
    foreach ($lineTotals as $i=>$value) {
        $parts[$i]=intdiv($discount*$value,$subtotal);
        $fractions[$i]=($discount*$value)%$subtotal;
    }
    arsort($fractions);
    $remainder=$discount-array_sum($parts);
    foreach ($fractions as $i=>$fraction) { if ($remainder-- <= 0) break; $parts[$i]++; }
    ksort($parts);
    return $parts;
}

function complete_sale(array $user, array $data): string {
    return transaction(function () use ($user,$data) {
        lock_operator($user['id']);
        $token=field($data,'token','Checkout token',32);
        if (!preg_match('/^[a-f0-9]{32}$/D',$token)) throw new DomainException('Invalid checkout token.');
        // Retrying a successful request returns the same receipt, never another sale.
        $existing=one('SELECT id,cashier_id FROM sales WHERE checkout_token=?',[$token]);
        if ($existing) {
            if ($existing['cashier_id'] !== $user['id']) throw new DomainException('Invalid checkout token.');
            return $existing['id'];
        }
        $shift=active_shift($user['id'],true);
        if (!$shift) throw new DomainException('Open your shift before completing a sale.');
        $basket=locked_basket($user,$data);
        if (!hash_equals($basket['checkout_token'],$token)) throw new DomainException('Invalid checkout token.');
        $items=json_decode($basket['items_json'],true);
        if (!$items) throw new DomainException('Add items before completing a sale.');
        usort($items,fn($a,$b)=>$a['id']<=>$b['id']);
        $lines=[]; $lineTotals=[];
        foreach ($items as $item) {
            $p=one('SELECT p.*,c.active AS category_active FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? FOR UPDATE',[$item['id']]);
            if (!$p || !$p['active'] || !$p['category_active']) throw new DomainException('A product is no longer available. Remove it and try again.');
            if ((int)$p['price_cents'] !== $item['price']) throw new DomainException('A product price changed. Review current prices before paying.');
            $qty=number_input($item['qty'],'Quantity',1,9999);
            if ($qty > (int)$p['stock_qty']) throw new DomainException($p['name'] . ' has insufficient stock.');
            $p['qty']=$qty; $lines[]=$p; $lineTotals[]=$qty*(int)$p['price_cents'];
        }
        $subtotal=array_sum($lineTotals);
        if ($subtotal > 1000000000) throw new DomainException('Sale exceeds the supported total.');
        $discount=parse_money($data['discount'] ?? '0','Discount');
        if ($discount && $user['role'] !== 'admin') throw new DomainException('Only an administrator can apply a discount.');
        if ($discount >= $subtotal) throw new DomainException('Discount must be less than the subtotal.');
        $total=$subtotal-$discount;
        $method=field($data,'method','Payment method',10);
        if (!in_array($method,['Cash','GCash','Maya'],true)) throw new DomainException('Choose Cash, GCash or Maya.');
        $reference=null; $tender=$total;
        if ($method === 'Cash') {
            $tender=parse_money($data['cash'] ?? '', 'Cash received');
            if ($tender < $total) throw new DomainException('Cash received is less than the total due.');
        } else {
            $reference=field($data,'reference','Payment reference',60);
            if (($data['confirmed'] ?? false) !== true) throw new DomainException('Confirm that you checked the external payment.');
        }
        $store=settings();
        $saleId=new_key('SAL'); query('INSERT INTO sales(id,cashier_id,shift_id,basket_id,checkout_token,subtotal_cents,discount_cents,total_cents,cashier_snapshot,store_snapshot,address_snapshot) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$saleId,$user['id'],$shift['id'],$basket['id'],$token,$subtotal,$discount,$total,$user['name'],$store['store_name'],$store['address']]);
        $receiptNo=(int)db()->lastInsertId();
        $discounts=allocate_discount($lineTotals,$discount);
        foreach ($lines as $i=>$p) {
            $itemId=new_key('ITM'); query('INSERT INTO sale_items(id,line_position,sale_id,product_id,name_snapshot,unit_snapshot,quantity,unit_price_cents,discount_cents,line_total_cents) VALUES(?,?,?,?,?,?,?,?,?,?)',[$itemId,$i+1,$saleId,$p['id'],$p['name'],$p['unit_label'],$p['qty'],$p['price_cents'],$discounts[$i],$lineTotals[$i]-$discounts[$i]]);

            // Row locks serialize competing checkouts; the predicate is a second stock safeguard.
            $deduction=query('UPDATE products SET stock_qty=stock_qty-? WHERE id=? AND stock_qty>=?',[$p['qty'],$p['id'],$p['qty']]);
            if ($deduction->rowCount()!==1) throw new DomainException('Stock changed. Review the basket before paying.');
            query('INSERT INTO stock_movements(id,product_id,actor_id,quantity_delta,reason,sale_item_id) VALUES(?,?,?,?,?,?)',[new_key('MOV'),$p['id'],$user['id'],-$p['qty'],'Sale '.receipt_number($receiptNo),$itemId]);
        }
        query('INSERT INTO payments(id,sale_id,method,applied_cents,tendered_cents,change_cents,reference) VALUES(?,?,?,?,?,?,?)',[new_key('PAY'),$saleId,$method,$total,$tender,$tender-$total,$reference]);
        query("UPDATE baskets SET status='completed',version=version+1 WHERE id=?",[$basket['id']]);
        return $saleId;
    });
}

// Public receipt routes accept only random keys. sale_receipt still checks ownership.
function receipt_id(mixed $key): string {
    if (is_string($key) && preg_match('/^[a-f0-9]{32}$/D',$key)) {
        $sale=one('SELECT id FROM sales WHERE public_id=?',[$key]);
        if ($sale) return $sale['id'];
    }
    http_response_code(404);
    throw new DomainException('Receipt not found.');
}

function sale_receipt(array $user, string $id): array {
    $sale=one('SELECT s.*,p.method,p.applied_cents,p.tendered_cents,p.change_cents,p.reference FROM sales s JOIN payments p ON p.sale_id=s.id WHERE s.id=?',[$id]);
    if (!$sale || ($user['role'] !== 'admin' && $sale['cashier_id'] !== $user['id'])) {
        http_response_code(404);
        throw new DomainException('Receipt not found.');
    }
    $sale['items']=query('SELECT * FROM sale_items WHERE sale_id=? ORDER BY line_position',[$id])->fetchAll();
    $sale['returns']=query('SELECT r.*,i.name_snapshot FROM returns r JOIN sale_items i ON i.id=r.sale_item_id WHERE i.sale_id=? ORDER BY r.created_at,r.id',[$id])->fetchAll();
    $sale['number']=receipt_number((int)$sale['receipt_no']); $sale['local_date']=stamp($sale['created_at']);
    return $sale;
}

function return_item(array $user,array $data): string {
    require_admin($user);
    return transaction(function() use($user,$data) {
        lock_operator($user['id']);
        $token=field($data,'request_token','Request token',32);
        if (!preg_match('/^[a-f0-9]{32}$/D',$token)) throw new DomainException('Invalid return token.');
        $prior=one('SELECT i.sale_id FROM returns r JOIN sale_items i ON i.id=r.sale_item_id WHERE r.request_token=?',[$token]);
        if ($prior) return $prior['sale_id'];
        $shift=active_shift($user['id'],true);
        if (!$shift) throw new DomainException('Open your shift before recording a refund.');
        $id=record_key($data['sale_item_id']??'','ITM');
        $item=one('SELECT i.*,p.method FROM sale_items i JOIN payments p ON p.sale_id=i.sale_id WHERE i.id=? FOR UPDATE',[$id]);
        if (!$item) throw new DomainException('Sale item not found.');
        $qty=number_input($data['quantity']??'','Return quantity',1,9999);
        if ($qty > $item['quantity']-$item['returned_qty']) throw new DomainException('Return quantity exceeds the remaining sold quantity.');
        $condition=field($data,'condition','Item condition',20);
        if (!in_array($condition,['resalable','damaged'],true)) throw new DomainException('Choose resalable or damaged.');
        $reason=field($data,'reason','Return reason',200);
        // Cumulative allocation ensures partial refunds sum to the original net line total.
        $refund=intdiv((int)$item['line_total_cents']*((int)$item['returned_qty']+$qty),(int)$item['quantity'])-intdiv((int)$item['line_total_cents']*(int)$item['returned_qty'],(int)$item['quantity']);
        if ($condition==='resalable') {
            $product=one('SELECT stock_qty FROM products WHERE id=? FOR UPDATE',[$item['product_id']]);
            if ((int)$product['stock_qty']+$qty>1000000) throw new DomainException('Restored stock would exceed the supported limit.');
        }
        $returnId=new_key('RET'); query('INSERT INTO returns(id,sale_item_id,admin_id,shift_id,quantity,item_condition,reason,refund_cents,method,request_token) VALUES(?,?,?,?,?,?,?,?,?,?)',[$returnId,$id,$user['id'],$shift['id'],$qty,$condition,$reason,$refund,$item['method'],$token]);

        query('UPDATE sale_items SET returned_qty=returned_qty+? WHERE id=?',[$qty,$id]);
        if ($condition==='resalable') {
            query('UPDATE products SET stock_qty=stock_qty+? WHERE id=?',[$qty,$item['product_id']]);
            query('INSERT INTO stock_movements(id,product_id,actor_id,quantity_delta,reason,return_id) VALUES(?,?,?,?,?,?)',[new_key('MOV'),$item['product_id'],$user['id'],$qty,'Resalable return #'.$returnId,$returnId]);
        }
        return $item['sale_id'];
    });
}

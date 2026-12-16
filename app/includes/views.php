<?php
declare(strict_types=1);

function icon(string $name): string {
    $paths=[
        'pos'=>'M4 7h16v13H4z M7 7V4h10v3 M8 11h8 M8 15h4',
        'transactions'=>'M5 3h14v18l-3-2-4 2-4-2-3 2z M8 7h8 M8 11h8 M8 15h4',
        'held'=>'M8 5v14 M16 5v14', 'shifts'=>'M12 8v5l3 2 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
        'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'products'=>'m3 7 9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4 M12 11v10',
        'categories'=>'M3 4h7v7H3z M14 4h7v7h-7z M3 15h7v6H3z M14 15h7v6h-7z',
        'inventory'=>'M4 4h16v16H4z M4 10h16 M9 15h6',
        'users'=>'M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M2 21v-3a7 7 0 0 1 14 0v3 M17 4a4 4 0 0 1 0 8 M20 15q3 2 2 6',
        'settings'=>'M4 7h16 M4 17h16 M9 4v6 M15 14v6',
        'search'=>'m21 21-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
        'store'=>'M3 9h18l-2-6H5z M4 9v12h16V9 M9 21v-7h6v7',
        'check'=>'m5 12 4 4L19 6', 'close'=>'m6 6 12 12 M6 18 18 6',
        'download'=>'M12 3v12 m-5-5 5 5 5-5 M4 16v5h16v-5',
        'print'=>'M6 9V3h12v6 M6 18H3V9h18v9h-3 M6 14h12v7H6z',
        'cash'=>'M2 5h20v14H2z M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8',
        'online'=>'M7 2h10v20H7z M10 18h4 M10 5h4',
        'logout'=>'M9 3H3v18h6 M9 12h13 m-4-4 4 4-4 4',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.($paths[$name]??$paths['pos']).'"/></svg>';
}

function form_start(string $action,bool $multipart=false): void {
    echo '<form method="post"'.($multipart?' enctype="multipart/form-data"':'').'>'.csrf_field().'<input type="hidden" name="action" value="'.e($action).'">';
}

function input_field(string $label,string $name,mixed $value='',string $type='text',string $attributes=''): void {
    if ($type==='password') {
        $id='field-'.$name;
        echo '<div class="form-field"><label for="'.e($id).'">'.e($label).'</label><div class="password-field"><input id="'.e($id).'" type="password" name="'.e($name).'" value="'.e($value).'" '.$attributes.'><button type="button" class="password-toggle" data-password-toggle="'.e($id).'" data-label="'.e(strtolower($label)).'" aria-controls="'.e($id).'" aria-label="Show '.e(strtolower($label)).'" aria-pressed="false" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m3 3 18 18"/></svg></button></div></div>';
        return;
    }
    echo '<label class="form-field"><span>'.e($label).'</span><input type="'.e($type).'" name="'.e($name).'" value="'.e($value).'" '.$attributes.'></label>';
}

function filter_select(string $label,string $name,array $options,string $selected): void {
    echo '<label class="form-field"><span>'.e($label).'</span><select name="'.e($name).'">';
    foreach ($options as $value=>$text) echo '<option value="'.e($value).'"'.((string)$value===$selected?' selected':'').'>'.e($text).'</option>';
    echo '</select></label>';
}

function filters_start(string $page): void {
    echo '<form class="filter-bar management-filters" method="get"><input type="hidden" name="page" value="'.e($page).'">';
}

function filters_end(string $page): void {
    echo '<button class="secondary">Apply filters</button><a class="text-btn" href="index.php?page='.e($page).'">Reset</a></form>';
}

function page_heading(string $title,string $subtitle,string $action=''): void {
    echo '<div class="section-heading"><div><h1>'.e($title).'</h1><p>'.e($subtitle).'</p></div>'.$action.'</div>';
}

function nav_link(string $target,string $label,string $page): void {
    $active=$page===$target || ($target==='products'&&in_array($page,['product_edit'],true)) || ($target==='categories'&&$page==='category_edit');
    echo '<a href="index.php?page='.e($target).'" class="'.($active?'active':'').'" '.($active?'aria-current="page"':'').' title="'.e($label).'">'.icon($target).'<span class="nav-text">'.e($label).'</span></a>';
}

function render_page(string $page,?array $user,?string $error,array $old): void {
    $public=in_array($page,['login','register','unavailable'],true);
    $notice=$_SESSION['flash']??null; unset($_SESSION['flash']);
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#263C46"><title>marto. · <?=e(ucwords(str_replace('_',' ',$page)))?></title><link rel="stylesheet" href="assets/style.css"><script src="assets/app.js" defer></script></head>
<body data-page="<?=e($page)?>"<?php if($user): ?> data-csrf="<?=e(csrf())?>"<?php endif; ?>>
<?php if ($public): ?>
<main class="auth-layout"><section class="auth-story"><a class="brand" href="index.php?page=pos" aria-label="marto. — Point of sale">marto<span>.</span></a><span class="eyebrow">THE EVERYDAY STORE</span><div><span class="eyebrow">A QUIETER KIND OF CHECKOUT</span><h1>Good things.<br>Every day.</h1><p>A considered workspace for your neighborhood store. Familiar essentials, a little more organized.</p><div class="auth-art" aria-hidden="true"><span class="art-can">marto.</span><span class="art-box">everyday</span><span class="art-bottle"></span></div></div><small>LOCAL EDITION · PHP + MYSQL</small></section><section class="auth-form-wrap"><div class="auth-card">
<?php if ($error): ?><div class="alert error" role="alert"><?=e($error)?></div><?php endif; ?>
<?php if ($notice): ?><div class="alert" role="status"><?=e($notice[0])?></div><?php endif; ?>
<?php if ($page==='unavailable'): ?><h1>We need a moment.</h1><p>Start the local database service, then reload this page.</p><a class="primary" href="index.php">Try again</a>
<?php elseif ($page==='register'): ?>
<span class="eyebrow">JOIN THE STORE</span><h1>Request an account.</h1><p>Cashier accounts need an administrator’s approval before you can sign in.</p>
<?php form_start('register'); input_field('Full name','name',$old['name']??'','text','required maxlength="80" autocomplete="name"'); input_field('Email','email',$old['email']??'','email','required maxlength="190" autocomplete="email"'); input_field('Password','password','','password','required minlength="10" maxlength="72" autocomplete="new-password"'); input_field('Confirm password','confirm_password','','password','required maxlength="72" autocomplete="new-password"'); ?>
<button class="primary full" type="submit">Request cashier account</button></form><a class="auth-link" href="index.php?page=login">Back to sign in</a>
<?php else: ?>
<span class="eyebrow">YOUR STORE, IN ORDER</span><h1>Welcome back.</h1><p>Sign in to open your shift and get the day going.</p>
<?php form_start('login'); input_field('Email','email',$old['email']??($_COOKIE['marto_email']??''),'email','required maxlength="190" autocomplete="username"'); input_field('Password','password','','password','required maxlength="72" autocomplete="current-password"'); ?>
<label class="check-label"><input type="checkbox" name="remember" value="1"> Remember my email on this computer</label><button class="primary full" type="submit">Sign in <?=icon('check')?></button></form><?php if(registration_enabled()): ?><a class="auth-link" href="index.php?page=register">Request a cashier account</a><?php endif; ?><p class="notice">School project edition. Records are saved locally in MySQL. No real online payments are processed.</p>
<?php endif; ?></div></section></main>
<?php else: ?>
<div class="shell"><aside class="sidebar"><a class="brand" href="index.php?page=pos" aria-label="marto. — Point of sale">marto<span>.</span></a><div class="brand-caption">THE EVERYDAY STORE</div><div class="nav-label">WORKSPACE</div><nav class="nav" aria-label="Workspace"><?php foreach(['pos'=>'Point of sale','transactions'=>'Transactions','held'=>'Held sales','shifts'=>'My shift'] as $target=>$label) nav_link($target,$label,$page); ?></nav>
<?php if ($user && $user['role']==='admin'): ?><div class="nav-label admin-divider">MANAGEMENT</div><nav class="nav" aria-label="Administration"><?php foreach(['dashboard'=>'Dashboard','products'=>'Products','categories'=>'Categories','inventory'=>'Inventory','users'=>'Team','settings'=>'Store settings'] as $target=>$label) nav_link($target,$label,$page); ?></nav><?php endif; ?>
<div class="sidebar-bottom"><?php form_start('logout'); ?><button class="signout" type="submit" aria-label="Sign out"><?=icon('logout')?><span class="nav-text">Sign out</span></button></form><div class="store-stamp"><div class="store-mark"><?=icon('store')?></div><div><strong>Local workspace</strong><small>Register 01 · Philippines</small></div></div></div></aside>
<div class="workspace"><header class="topbar"><div class="location"><?=icon('store')?><span><?=e(settings()['store_name'])?> <span class="divider">/</span> Register 01</span></div><div class="top-right"><span class="badge">Saved in MySQL</span><span class="user-name"><?=e($user['name']??'')?><small><?=e(ucfirst($user['role']??''))?></small></span><span class="avatar"><?=e(mb_strtoupper(mb_substr($user['name']??'M',0,1)))?></span></div></header><div class="demo-strip"><span><strong>LOCAL EDITION</strong> · School project · Saved on this computer</span><span>Asia/Manila</span></div>
<?php if ($error): ?><div class="alert error page-alert" role="alert"><?=e($error)?></div><?php endif; ?>
<?php if ($notice): ?><div class="alert page-alert" role="status"><?=e($notice[0])?></div><?php endif; ?>
<main id="main">
<?php
    if ($page==='pos') render_pos($user);
    elseif ($page==='products') render_products();
    elseif ($page==='product_edit') render_product_form($old);
    elseif ($page==='categories') render_categories();
    elseif ($page==='category_edit') render_category_form($old);
    elseif ($page==='delete') render_delete();
    elseif ($page==='inventory') render_inventory($old);
    elseif ($page==='held') render_held($user);
    elseif ($page==='transactions') render_transactions($user);
    elseif ($page==='receipt') render_receipt_page($user);
    elseif ($page==='returns') render_return_form($user,$old);
    elseif ($page==='shifts') render_shifts($user,$old);
    elseif ($page==='users') render_users($user);
    elseif ($page==='settings') render_settings($old);
    elseif ($page==='dashboard') render_dashboard();
    else echo '<section class="page-content"><h1>'.($page==='forbidden'?'Access restricted.':($page==='not_found'?'Page not found.':'Please review your request.')).'</h1><p class="notice">Use the workspace navigation to continue.</p></section>';
?></main></div></div>
<?php endif; ?>
<dialog id="modal" aria-labelledby="modal-title"></dialog><div id="toast" role="status" aria-live="polite"></div></body></html>
<?php }

function render_pos(array $user): void { ?>
<div class="sale-layout"><section class="catalog"><div class="section-heading"><div><h1>A good day for the everyday.</h1><p>New sale · <?=e((new DateTimeImmutable('now',new DateTimeZone('Asia/Manila')))->format('M j, Y'))?></p></div><span class="register-label">POS / 01</span></div><div class="search-box"><?=icon('search')?><input id="search" type="search" placeholder="Search products or enter SKU" aria-label="Search products or enter SKU" autocomplete="off"><kbd>/</kbd></div><div id="categories" class="categories" role="group" aria-label="Product categories"></div><div class="catalog-meta"><span id="results-count">Loading your catalog…</span><span>Price per piece · PHP</span></div><div id="products" class="product-grid"></div><div class="catalog-foot">Scroll to browse · Individually sold essentials</div></section><aside class="checkout" aria-label="Current sale"><div class="cart-heading"><h2>Current sale</h2><span id="cart-count">0 ITEMS</span></div><div class="cart-subtitle"><span>Walk-in customer</span><button class="text-btn" id="clear-cart" type="button">Clear sale</button></div><div id="shift-status"></div><div id="cart" class="cart-list"><div class="empty">Loading your saved basket…</div></div><div id="payment" class="summary"></div></aside></div><noscript><div class="alert">JavaScript is needed for the interactive checkout. Catalog and management forms are available without it.</div></noscript>
<?php }

function render_products(): void {
    $q=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
    $categories=['all'=>'All categories'];
    foreach(query('SELECT id,name FROM categories ORDER BY name')->fetchAll() as $category) $categories[(string)$category['id']]=$category['name'];
    $statuses=['all'=>'All statuses','active'=>'Active','inactive'=>'Inactive'];
    $category=filter_choice($_GET,'category',$categories); $status=filter_choice($_GET,'status',$statuses);
    $where=['(p.name LIKE ? OR p.sku LIKE ?)']; $params=['%'.$q.'%','%'.$q.'%'];
    if($category!=='all') {$where[]='p.category_id=?';$params[]=$category;}
    if($status!=='all') {$where[]='p.active=?';$params[]=$status==='active'?1:0;}
    $rows=query('SELECT p.*,c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE '.implode(' AND ',$where).' ORDER BY p.created_at DESC,p.name',$params)->fetchAll();
    ?><section class="page-content"><?php page_heading('Everyday essentials.','Manage your catalog. Stock changes have their own inventory workflow.','<a class="primary" href="index.php?page=product_edit">Add product</a>'); ?>
<?php filters_start('products'); ?><label class="search-box"><?=icon('search')?><input name="q" value="<?=e($q)?>" placeholder="Search name or SKU" aria-label="Search products"></label><?php filter_select('Category','category',$categories,$category); filter_select('Status','status',$statuses,$status); filters_end('products'); ?><div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Manage</th></tr></thead><tbody><?php foreach($rows as $p): ?><tr><td><strong><?=e($p['name'])?></strong><small><?=e($p['sku'].' · '.$p['unit_label'])?></small></td><td><?=e($p['category'])?></td><td class="mono"><?=money((int)$p['price_cents'])?></td><td><?=e($p['stock_qty'])?></td><td><span class="pill <?=$p['active']?'':'muted'?>"><?=$p['active']?'Active':'Inactive'?></span></td><td><div class="inline-actions"><a class="table-btn" href="index.php?page=product_edit&amp;id=<?=$p['id']?>">Edit</a><a class="table-btn" href="index.php?page=delete&amp;kind=product&amp;id=<?=$p['id']?>">Delete</a></div></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6" class="empty">No matching products.</td></tr><?php endif; ?></tbody></table></div></section><?php
}

function render_product_form(array $old): void {
    $id=record_key($_GET['id']??'0','PRD',true);
    $p=$id?one('SELECT * FROM products WHERE id=?',[$id]):['name'=>'','sku'=>'','unit_label'=>'','price_cents'=>0,'category_id'=>'','low_stock'=>5,'active'=>1];
    if (!$p) throw new DomainException('Product not found.');
    $hasPhoto=$id && one('SELECT product_id FROM product_photos WHERE product_id=?',[$id]);
    $values=$old?:$p;
    $price=$old['price']??($id?number_format((int)$p['price_cents']/100,2,'.',''):'');
    ?><section class="page-content narrow"><?php page_heading($id?'Edit product.':'A new essential.','Use a unique SKU and a price per selling unit.'); form_start('save_product',true); ?><input type="hidden" name="id" value="<?=$id?>"><div class="form-panel"><div class="form-grid"><?php input_field('Product name','name',$values['name']??'','text','required maxlength="100"'); input_field('SKU / product code','sku',$values['sku']??'','text','required maxlength="40"'); input_field('Size / selling unit','unit_label',$values['unit_label']??'','text','required maxlength="60" placeholder="e.g. 330 mL · can"'); ?><label class="form-field"><span>Category</span><select name="category_id" required><option value="">Choose a category</option><?php foreach(query('SELECT * FROM categories ORDER BY name')->fetchAll() as $c): ?><option value="<?=$c['id']?>" <?=($values['category_id']??'')==$c['id']?'selected':''?>><?=e($c['name'].($c['active']?'':' (inactive)'))?></option><?php endforeach; ?></select></label><?php input_field('Selling price (₱)','price',$price,'text','inputmode="decimal" placeholder="0.00" required'); input_field('Low-stock threshold','low_stock',$values['low_stock']??5,'number','min="0" max="1000000" required'); ?></div><div class="product-photo-editor"><div class="product-photo-preview" id="product-photo-preview"><?php if($hasPhoto): ?><img src="product-photo.php?id=<?=$id?>" alt="Current product photo"><?php endif; ?></div><label class="form-field"><span>Product photo (optional)</span><input type="file" name="photo" id="product-photo-input" accept="image/jpeg,image/png" aria-describedby="photo-help"><small id="photo-help">JPG or PNG, up to 2 MB. Leave empty for a blank picture. When editing, no new file keeps the existing photo.</small></label><?php if($hasPhoto): ?><label class="check-label"><input type="checkbox" name="remove_photo" id="remove-product-photo" value="1" <?=isset($old['remove_photo'])?'checked':''?>> Remove photo</label><?php endif; ?><?php if($old): ?><p class="notice">If you selected a photo, choose it again before saving.</p><?php endif; ?></div><label class="check-label"><input type="checkbox" name="active" value="1" <?=($old?isset($old['active']):$p['active'])?'checked':''?>> Available for sale</label><p class="notice">New products start with zero stock. Use Inventory to record additions with a reason. Inactive products keep their history.</p><div class="form-actions"><a class="secondary" href="index.php?page=products">Cancel</a><button class="primary">Save product</button></div></div></form></section><?php
}

function render_categories(): void {
    $statuses=['all'=>'All statuses','active'=>'Active','inactive'=>'Inactive'];
    $status=filter_choice($_GET,'status',$statuses);
    $rows=query('SELECT c.*,COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id'.($status==='all'?'':' WHERE c.active=?').' GROUP BY c.id ORDER BY c.name',$status==='all'?[]:[$status==='active'?1:0])->fetchAll();
    ?><section class="page-content"><?php page_heading('A place for everything.','Keep product groups clear and familiar.','<a class="primary" href="index.php?page=category_edit">Add category</a>');  filters_start('categories'); filter_select('Status','status',$statuses,$status); filters_end('categories'); ?><div class="table-wrap"><table><thead><tr><th>Category</th><th>Products</th><th>Status</th><th>Manage</th></tr></thead><tbody><?php foreach($rows as $c): ?><tr><td><?=e($c['name'])?></td><td><?=$c['product_count']?></td><td><?=$c['active']?'Active':'Inactive'?></td><td><div class="inline-actions"><a class="table-btn" href="index.php?page=category_edit&amp;id=<?=$c['id']?>">Edit</a><a class="table-btn" href="index.php?page=delete&amp;kind=category&amp;id=<?=$c['id']?>">Delete</a></div></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="4" class="empty">No matching categories.</td></tr><?php endif; ?></tbody></table></div></section><?php }

function render_category_form(array $old): void {
    $id=record_key($_GET['id']??'0','CAT',true); $c=$id?one('SELECT * FROM categories WHERE id=?',[$id]):['name'=>'','active'=>1];
    if(!$c) throw new DomainException('Category not found.');
    ?><section class="page-content narrow"><?php page_heading($id?'Edit category.':'Create a category.','Inactive categories are hidden from checkout.'); form_start('save_category'); ?><input type="hidden" name="id" value="<?=$id?>"><div class="form-panel"><?php input_field('Category name','name',$old['name']??$c['name'],'text','required maxlength="60"'); ?><label class="check-label"><input type="checkbox" name="active" value="1" <?=($old?isset($old['active']):$c['active'])?'checked':''?>> Active category</label><div class="form-actions"><a class="secondary" href="index.php?page=categories">Cancel</a><button class="primary">Save category</button></div></div></form></section><?php
}

function render_delete(): void {
    $kind=$_GET['kind']??''; if(!in_array($kind,['product','category'],true))throw new DomainException('Unknown record type.');
    $id=record_key($_GET['id']??'',($kind==='category'?'CAT':'PRD'));
    $record=one($kind==='product'?'SELECT name FROM products WHERE id=?':'SELECT name FROM categories WHERE id=?',[$id]);
    if(!$record)throw new DomainException('Record not found.');
    ?><section class="page-content narrow"><?php page_heading('Delete this '.$kind.'?',$record['name']); ?><div class="form-panel"><p>This permanently removes an unused record. Products with stock or movement/sales history and categories with products cannot be deleted. You can deactivate them instead.</p><?php form_start('delete'); ?><input type="hidden" name="kind" value="<?=e($kind)?>"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="confirm" value="yes"><div class="form-actions"><a class="secondary" href="index.php?page=<?=$kind==='product'?'products':'categories'?>">Keep record</a><button class="danger">Delete unused <?=$kind?></button></div></form></div></section><?php
}

function render_inventory(array $old): void {
    $types=['all'=>'All movements','additions'=>'Stock additions','deductions'=>'Stock deductions','sales'=>'Sales','returns'=>'Resalable returns','manual'=>'Manual / opening stock'];
    $movement=filter_choice($_GET,'movement',$types);
    $where=match($movement) {'additions'=>'m.quantity_delta>0','deductions'=>'m.quantity_delta<0','sales'=>'m.sale_item_id IS NOT NULL','returns'=>'m.return_id IS NOT NULL','manual'=>'m.sale_item_id IS NULL AND m.return_id IS NULL',default=>'1=1'};
    $movements=query('SELECT m.*,p.name,u.name AS actor FROM stock_movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.actor_id WHERE '.$where.' ORDER BY m.created_at DESC,m.id DESC LIMIT 50')->fetchAll();
    ?><section class="page-content"><?php page_heading('Keep the shelves ready.','Every adjustment has a reason and an operator.'); ?><div class="split-panels"><section class="form-panel"><h2>Adjust stock</h2><?php form_start('stock'); ?><label class="form-field"><span>Product</span><select name="product_id" required><option value="">Choose a product</option><?php foreach(query('SELECT * FROM products ORDER BY name')->fetchAll() as $p): ?><option value="<?=$p['id']?>" <?=($old['product_id']??'')==$p['id']?'selected':''?>><?=e($p['name'].' · '.$p['stock_qty'].' units')?></option><?php endforeach; ?></select></label><div class="form-grid"><label class="form-field"><span>Action</span><select name="direction"><option value="add">Add stock</option><option value="deduct" <?=($old['direction']??'')==='deduct'?'selected':''?>>Deduct stock</option></select></label><?php input_field('Quantity','quantity',$old['quantity']??'','number','min="1" max="1000000" required'); ?></div><?php input_field('Reason','reason',$old['reason']??'','text','required maxlength="180" placeholder="e.g. Delivery or damaged stock"'); ?><button class="primary full">Record adjustment</button></form></section><section class="form-panel"><h2>Running low</h2><?php $low=query('SELECT * FROM products WHERE active=1 AND stock_qty<=low_stock ORDER BY stock_qty,name')->fetchAll(); foreach($low as $p): ?><button type="button" class="list-row restock-row" data-restock="<?=$p['id']?>" data-name="<?=e($p['name'])?>" aria-label="Add stock for <?=e($p['name'])?>"><span><strong><?=e($p['name'])?></strong><small>Minimum <?=e($p['low_stock'])?> · Add stock</small></span><span class="pill warm"><?=e($p['stock_qty'])?> left</span></button><?php endforeach; if(!$low): ?><p class="empty">All active products are above their minimum.</p><?php endif; ?></section></div><h2 class="table-title">Recent stock movements</h2><p class="notice">Latest 50 matching movements. This filter applies to the history below.</p><?php filters_start('inventory'); filter_select('Movement type','movement',$types,$movement); filters_end('inventory'); ?><div class="table-wrap"><table><thead><tr><th>Product</th><th>Change</th><th>Reason</th><th>Recorded by</th></tr></thead><tbody><?php foreach($movements as $m): ?><tr><td><?=e($m['name'])?><small><?=stamp($m['created_at'])?></small></td><td class="mono"><?=($m['quantity_delta']>0?'+':'').e($m['quantity_delta'])?></td><td class="wrap-cell"><?=e($m['reason'])?></td><td><?=e($m['actor'])?></td></tr><?php endforeach; if(!$movements): ?><tr><td colspan="4" class="empty">No matching stock movements.</td></tr><?php endif; ?></tbody></table></div></section><?php }

function render_held(array $user): void {
    $rows=query("SELECT * FROM baskets WHERE user_id=? AND status='held' ORDER BY updated_at DESC",[$user['id']])->fetchAll();
    ?><section class="page-content"><?php page_heading('A little pause.',count($rows).' held sales · Ready when your customer is.','<a class="secondary" href="index.php?page=pos">Back to sale</a>'); ?><div class="held-grid"><?php foreach($rows as $b): $lines=basket_lines($b); ?><article class="held-card"><span class="eyebrow">HOLD-<?=e($b['id'])?></span><h2><?=count($lines)?> product lines</h2><p><?=stamp($b['updated_at'])?></p><?php foreach($lines as $i): ?><p><?=e($i['qty'].' × '.$i['name'])?></p><?php endforeach; ?><p class="mono"><?=money(array_sum(array_map(fn($i)=>$i['qty']*$i['price'],$lines)))?></p><?php form_start('resume'); ?><input type="hidden" name="id" value="<?=$b['id']?>"><button class="primary full">Resume sale</button></form></article><?php endforeach; ?></div><?php if(!$rows): ?><div class="empty">No held sales yet. Use Hold at checkout to save a basket for later.</div><?php endif; ?><p class="notice">Your current basket is held automatically when you resume another. Prices and stock are checked again before checkout. Held sales do not reserve stock.</p></section><?php
}

function sales_table(array $rows,bool $admin=false): void {
    // Group the displayed rows by the same Manila calendar date used on receipts.
    $groups=[];
    foreach($rows as $sale) {
        $local=(new DateTimeImmutable($sale['created_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Manila'));
        $day=$local->format('Y-m-d');
        $groups[$day]['label']=$local->format('l, F j, Y');
        $groups[$day]['sales'][]=$sale;
    }
    ?><div class="table-wrap"><table><thead><tr><th>Transaction</th><th>Cashier</th><th>Payment</th><th>Original total</th><th>Receipt</th></tr></thead>
<?php foreach($groups as $day=>$group): ?><tbody class="transaction-day"><tr class="transaction-date"><th colspan="5" scope="rowgroup"><time datetime="<?=e($day)?>"><?=e($group['label'])?></time></th></tr>
<?php foreach($group['sales'] as $s): ?><tr><td><span class="mono"><?=receipt_number((int)$s['receipt_no'])?></span><small><?=stamp($s['created_at'])?></small></td><td><?=e($s['cashier_snapshot'])?></td><td><?=e($s['method'])?></td><td class="mono"><?=money((int)$s['total_cents'])?></td><td><a class="table-btn receipt-link" href="index.php?page=receipt&amp;id=<?=e($s['public_id'])?>" data-receipt="<?=e($s['public_id'])?>">View receipt</a></td></tr><?php endforeach; ?></tbody><?php endforeach; ?>
<?php if(!$rows): ?><tbody><tr><td colspan="5" class="empty">No matching completed sales.</td></tr></tbody><?php endif; ?></table></div><?php
}

function render_transactions(array $user): void {
    $q=is_string($_GET['q']??null)?trim($_GET['q']):'';
    $periods=['all'=>'All dates']+report_periods();
    $period=filter_choice($_GET,'period',$periods);
    $range=report_range($period==='all'?[]:$_GET);
    $methods=payment_filters();
    $payment=filter_choice($_GET,'payment',$methods);
    $params=[]; $where=[];
    if($user['role']!=='admin'){$where[]='s.cashier_id=?';$params[]=$user['id'];}
    if($q!==''){
        if(preg_match('/^[a-f0-9]{32}$/iD',$q)) {$where[]='s.public_id=?';$params[]=strtolower($q);}
        else {$where[]='s.receipt_no=?';$params[]=preg_match('/^(?:MT-)?0*(\d+)$/iD',$q,$m)?(int)$m[1]:0;}
    }
    if($period!=='all'){
        $where[]='s.created_at>=? AND s.created_at<?';
        $params[]=$range['start']; $params[]=$range['end'];
    }
    $sql='SELECT s.*,p.method FROM sales s JOIN payments p ON p.sale_id=s.id WHERE '.($where?implode(' AND ',$where):'1=1')
        .sale_payment_clause($payment).' ORDER BY s.created_at DESC,s.receipt_no DESC LIMIT 100';
    ?><section class="page-content"><?php
    page_heading('Transactions.',($user['role']==='admin'?'All cashiers':'Your completed sales').' · Latest 100 matches');
    filters_start('transactions'); ?>
    <label class="search-box"><?=icon('search')?><input name="q" aria-label="Receipt number or public ID" placeholder="Receipt number or public ID" value="<?=e($q)?>"></label>
    <?php filter_select('Period','period',$periods,$period);
    filter_select('Payment type','payment',$methods,$payment);
    input_field('From (custom)','from',$range['from'],'date','min="2000-01-01" max="2100-12-31"');
    input_field('To (custom)','to',$range['to'],'date','min="2000-01-01" max="2100-12-31"');
    filters_end('transactions');
    sales_table(query($sql,$params)->fetchAll()); ?>
    <p class="notice">Choose Custom dates to include both dates in Manila time. Refunds appear on the original receipt.</p></section><?php
}

function receipt_html(array $sale): void { ?><article class="receipt"><div class="receipt-brand"><?=e($sale['store_snapshot'])?></div><div class="receipt-center"><?=e($sale['address_snapshot'])?><br>DEMO SALES RECORD · NOT AN OFFICIAL INVOICE</div><div class="receipt-rule"></div><div><?=e($sale['number'])?> · <?=e($sale['local_date'])?><br>Cashier: <?=e($sale['cashier_snapshot'])?></div><div class="receipt-rule"></div><?php foreach($sale['items'] as $i): ?><div class="receipt-line"><span><?=e($i['name_snapshot'])?><br><small><?=e($i['quantity'])?> × <?=money((int)$i['unit_price_cents'])?><?php if($i['discount_cents']): ?><br>Discount <?=money((int)$i['discount_cents'])?><?php endif; ?></small></span><span><?=money((int)$i['line_total_cents'])?></span></div><?php endforeach; ?><div class="receipt-rule"></div><div class="receipt-line"><span>Subtotal</span><span><?=money((int)$sale['subtotal_cents'])?></span></div><?php if($sale['discount_cents']): ?><div class="receipt-line"><span>Discount</span><span>−<?=money((int)$sale['discount_cents'])?></span></div><?php endif; ?><div class="receipt-line receipt-total"><span>TOTAL</span><span><?=money((int)$sale['total_cents'])?></span></div><div class="receipt-line"><span><?=e($sale['method'])?></span><span><?=money((int)$sale['tendered_cents'])?></span></div><?php if($sale['method']==='Cash'): ?><div class="receipt-line"><span>Change</span><span><?=money((int)$sale['change_cents'])?></span></div><?php else: ?><p>Reference: <?=e($sale['reference'])?></p><?php endif; ?><?php if($sale['returns']): ?><div class="receipt-rule"></div><strong>Recorded refunds</strong><?php foreach($sale['returns'] as $r): ?><div class="receipt-line"><span><?=e($r['quantity'].' × '.$r['name_snapshot'])?><br><small><?=e($r['item_condition'])?> · <?=stamp($r['created_at'])?></small></span><span><?=money((int)$r['refund_cents'])?></span></div><?php endforeach; endif; ?><div class="receipt-rule"></div><div class="receipt-center">Good things, every day.<br>Thank you for dropping by.</div></article><?php }

function render_receipt_page(array $user): void {
    $sale=sale_receipt($user,receipt_id($_GET['id']??null));
    ?><section class="page-content receipt-page" data-sale-id="<?=e($sale['public_id'])?>"><?php page_heading('Receipt.',$sale['number'],'<a class="secondary" href="index.php?page=transactions">Transactions</a>'); ?><div class="receipt-tools"><button class="secondary" type="button" data-print>Print</button><button class="primary" type="button" data-download="<?=e($sale['public_id'])?>"><?=icon('download')?> Download PNG</button><?php if($user['role']==='admin'): ?><a class="secondary" href="index.php?page=returns&amp;id=<?=e($sale['public_id'])?>">Record return</a><?php endif; ?></div><?php receipt_html($sale); ?></section><?php
}

function render_return_form(array $user,array $old): void {
    $sale=sale_receipt($user,receipt_id($_GET['id']??null));
    ?><section class="page-content narrow"><?php page_heading('Record a return.',$sale['number'].' · Original net price is used for the refund.'); ?><div class="form-panel"><?php if(!active_shift($user['id'])): ?><div class="alert">Open your own shift before recording a refund. Cash refunds are reconciled with the shift that pays them.</div><a class="secondary" href="index.php?page=shifts">Open shift</a><?php endif; form_start('return'); ?><input type="hidden" name="request_token" value="<?=e($old['request_token']??bin2hex(random_bytes(16)))?>"><label class="form-field"><span>Original sale item</span><select name="sale_item_id" required><option value="">Choose an item</option><?php foreach($sale['items'] as $i): if($i['quantity']<=$i['returned_qty'])continue; ?><option value="<?=$i['id']?>" <?=($old['sale_item_id']??'')==$i['id']?'selected':''?>><?=e($i['name_snapshot'].' · '.($i['quantity']-$i['returned_qty']).' returnable')?></option><?php endforeach; ?></select></label><div class="form-grid"><?php input_field('Quantity','quantity',$old['quantity']??1,'number','min="1" max="9999" required'); ?><label class="form-field"><span>Item condition</span><select name="condition"><option value="resalable">Return item (resalable)</option><option value="damaged" <?=($old['condition']??'')==='damaged'?'selected':''?>>Damaged item</option></select></label></div><?php input_field('Reason','reason',$old['reason']??'','text','required maxlength="200"'); ?><p class="notice">Resalable goods return to stock; damaged goods do not. Refunds are recorded against the original payment method. Complete any external refund separately.</p><div class="form-actions"><a class="secondary" href="index.php?page=receipt&amp;id=<?=e($sale['public_id'])?>">Cancel</a><button class="primary">Record return and refund</button></div></form></div></section><?php
}

function render_shifts(array $user,array $old): void {
    $shift=active_shift($user['id']);
    ?><section class="page-content"><?php page_heading('Make every shift count.','Opening cash, completed sales and a clear closing balance.'); ?><div class="split-panels"><div class="form-panel"><?php if($shift): ?><span class="eyebrow">SHIFT #<?=$shift['id']?></span><h2>Close your shift</h2><div class="list-row"><span>Opened</span><span><?=stamp($shift['opened_at'])?></span></div><div class="list-row"><span>Opening cash</span><span class="mono"><?=money((int)$shift['opening_cents'])?></span></div><div class="list-row"><strong>Expected in drawer</strong><strong class="mono"><?=money(expected_cash($shift))?></strong></div><?php form_start('close_shift'); input_field('Cash counted (₱)','counted',$old['counted']??'','text','inputmode="decimal" required'); ?><button class="primary full">Close and reconcile shift</button></form><?php else: ?><h2>Open a new shift</h2><p class="notice">Enter the cash already in the drawer. Online payments do not add to this amount.</p><?php form_start('open_shift'); input_field('Opening cash (₱)','opening',$old['opening']??'0.00','text','inputmode="decimal" required'); ?><button class="primary full">Open shift</button></form><?php endif; ?></div><div class="form-panel sage-panel"><span class="eyebrow">THE CASH DRAWER</span><h2>Know where you stand.</h2><p>Expected cash = opening cash + cash kept from sales − cash refunds recorded in this shift.</p><p class="notice">Cash tender minus change is what stays in the drawer. Online payments are tracked separately. Cash-in/out entries are deferred in this version.</p></div></div><h2 class="table-title">Your shift history</h2><div class="table-wrap"><table><thead><tr><th>Shift</th><th>Opening cash</th><th>Expected</th><th>Counted</th><th>Difference</th></tr></thead><tbody><?php foreach(query('SELECT * FROM shifts WHERE user_id=? ORDER BY opened_at DESC,id DESC LIMIT 50',[$user['id']])->fetchAll() as $s): ?><tr><td>#<?=$s['id']?><small><?=stamp($s['opened_at'])?> · <?=$s['closed_at']?'Closed':'Open'?></small></td><td class="mono"><?=money((int)$s['opening_cents'])?></td><td class="mono"><?=$s['closed_at']?money((int)$s['expected_cents']):'—'?></td><td class="mono"><?=$s['closed_at']?money((int)$s['counted_cents']):'—'?></td><td class="mono"><?=$s['closed_at']?money((int)$s['difference_cents']):'—'?></td></tr><?php endforeach; ?></tbody></table></div></section><?php
}

function render_users(array $user): void {
    $roles=['all'=>'All roles','admin'=>'Admin','cashier'=>'Cashier'];
    $statuses=['all'=>'All accounts','active'=>'Active','pending'=>'Pending','disabled'=>'Disabled'];
    $role=filter_choice($_GET,'role',$roles); $status=filter_choice($_GET,'status',$statuses);
    $rows=array_filter(team_status($user),fn($row)=>($role==='all'||$row['role']===$role)&&($status==='all'||$row['status']===$status));
    ?><section class="page-content"><?php page_heading('Your everyday team.','Manage access, see who is online and check cash drawers.');  filters_start('users'); filter_select('Role','role',$roles,$role); filter_select('Account status','status',$statuses,$status); filters_end('users'); ?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Role</th><th>Account</th><th>Presence</th><th>Cash drawer</th><th>Manage</th></tr></thead><tbody><?php foreach($rows as $u): ?><tr data-team-user="<?=$u['id']?>"><td><strong><?=e($u['name'])?></strong><small><?=e($u['email'])?></small></td><td><?=e(ucfirst($u['role']))?></td><td><span class="pill <?=$u['status']==='pending'?'warm':''?>"><?=e(ucfirst($u['status']))?></span></td><td><span class="pill <?=$u['online']?'':'muted'?>" data-presence><?=$u['online']?'Online':'Offline'?></span></td><td data-drawer><?=e($u['drawer'])?></td><td><?php if($u['role']==='cashier'): ?><div class="inline-actions"><?php form_start('user_status'); ?><input type="hidden" name="id" value="<?=$u['id']?>"><input type="hidden" name="status" value="<?=$u['status']==='active'?'disabled':'active'?>"><button class="table-btn"><?=$u['status']==='active'?'Disable':($u['status']==='pending'?'Approve account':'Reactivate')?></button></form><button class="table-btn" type="button" data-delete-staff="<?=$u['id']?>" data-name="<?=e($u['name'])?>">Delete</button></div><?php else: ?><small>Administrator</small><?php endif; ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6" class="empty">No matching team members.</td></tr><?php endif; ?></tbody></table></div><p class="notice" id="team-freshness" role="status">Status updates every 30 seconds. A session expires from Online after 90 seconds without a heartbeat. Drawer amounts are expected cash, not a physical count. Close active shifts before disabling or deleting accounts.</p></section><?php }

function render_settings(array $old): void { $s=$old?:settings(); ?><section class="page-content narrow"><?php page_heading('The details that matter.','These details appear on new receipts.'); ?><div class="form-panel"><?php form_start('settings'); input_field('Store name','store_name',$s['store_name'],'text','required maxlength="100"'); input_field('Store address / branch','address',$s['address'],'text','required maxlength="180"'); ?><p class="notice">Existing receipts retain their original store details. This school application does not issue official tax invoices.</p><button class="primary">Save store details</button></form></div></section><?php }

function render_dashboard(): void {
    $range=report_range($_GET);
    $methods=payment_filters();
    $payment=filter_choice($_GET,'payment',$methods);
    $report=sales_report($range,$payment);
    ?><section class="page-content"><?php page_heading('Sales report.','Admin overview · '.$range['from'].' to '.$range['to'].' · Asia/Manila');
    filters_start('dashboard'); filter_select('Period','period',report_periods(),$range['period']); filter_select('Payment type','payment',$methods,$payment);
    input_field('From (custom)','from',$range['from'],'date','min="2000-01-01" max="2100-12-31"'); input_field('To (custom)','to',$range['to'],'date','min="2000-01-01" max="2100-12-31"'); filters_end('dashboard'); ?>
    <p class="notice">Choose Custom dates to use From and To. Weeks run Monday–Sunday; the end date is included. Online payments are manually recorded.</p>
    <div class="stats"><article class="stat"><p>Sales after discounts</p><div class="large-number"><?=money($report['sales'])?></div><small>Selected period, before refunds</small></article><article class="stat"><p>Transactions</p><div class="large-number"><?=str_pad((string)$report['count'],2,'0',STR_PAD_LEFT)?></div><small>Completed in the selected period</small></article><article class="stat"><p>Net activity</p><div class="large-number"><?=money($report['sales']-$report['refunds'])?></div><small><?=money($report['refunds'])?> refunded in this period</small></article></div>
    <h2 class="table-title">Daily sales summary</h2><div class="table-wrap"><table><thead><tr><th>Date (Manila)</th><th>Transactions</th><th>Sales after discounts</th><th>Refunds recorded</th><th>Net activity</th></tr></thead><tbody>
    <?php foreach($report['days'] as $day=>$row): ?><tr><td><?=e($day)?></td><td><?=$row['count']?></td><td class="mono"><?=money($row['sales'])?></td><td class="mono"><?=money($row['refunds'])?></td><td class="mono"><?=money($row['sales']-$row['refunds'])?></td></tr><?php endforeach; if(!$report['days']): ?><tr><td colspan="5" class="empty">No sales or refunds in this period for this payment type.</td></tr><?php endif; ?>
    </tbody></table></div><h2 class="table-title">Recent transactions</h2><p class="notice">Latest 8 matching sales. Summary totals include every matching record.</p><?php sales_table($report['recent'],true); ?><p class="notice">Totals reflect saved MySQL records. Refunds count on the date recorded, even when the original sale was earlier. Net activity is sales less refunds, not profit. Days without activity are omitted.</p></section><?php
}

<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/views.php';
$pages=['login','register','pos','held','transactions','receipt','products','product_edit','categories','category_edit','delete','inventory','shifts','users','settings','dashboard','returns'];
$page=is_string($_GET['page']??null)?$_GET['page']:'pos';
if (!in_array($page,$pages,true)) { http_response_code(404); $page='not_found'; }
$adminPages=['products','product_edit','categories','category_edit','delete','inventory','users','settings','dashboard','returns'];
$error=null; $user=null; $old=[];
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        check_csrf($_POST);
        $action=field($_POST,'action','Action',40);
        if ($action==='login') { authenticate($_POST); go('pos'); }
        if ($action==='register') { register_cashier($_POST); flash('Registration received. An administrator must approve your cashier account.'); go('login'); }
        $user=require_user();
        switch ($action) {
            case 'logout':
                forget_presence(); $_SESSION=[]; session_destroy();
                setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>secure_cookie(),'httponly'=>true,'samesite'=>'Lax']); go('login');
            case 'save_category': save_category($user,$_POST); flash('Category saved.'); go('categories');
            case 'save_product': save_product($user,$_POST,$_FILES['photo']??null); flash('Product saved.'); go('products');
            case 'delete': delete_record($user,$_POST); flash('Unused record deleted.'); go(($_POST['kind']??'')==='category'?'categories':'products');
            case 'stock': adjust_stock($user,$_POST); flash('Stock adjustment recorded.'); go('inventory');
            case 'open_shift': open_shift($user,$_POST); flash('Shift opened. Ready for your first sale.'); go('pos');
            case 'close_shift': close_shift($user,$_POST); flash('Shift closed and cash reconciliation saved.'); go('shifts');
            case 'delete_staff': delete_staff($user,$_POST); flash('Staff account deleted. Any historical records have been preserved.'); go('users');
            case 'user_status': update_user_status($user,$_POST); flash('Cashier account updated.'); go('users');
            case 'settings': update_settings($user,$_POST); flash('Store details saved. Existing receipts keep their original details.'); go('settings');
            case 'resume': resume_basket($user,record_key($_POST['id']??'','BSK')); flash('Held sale resumed. Any current basket was held automatically.'); go('pos');
            case 'return': $saleId=return_item($user,$_POST); flash('Return and refund recorded.'); go('receipt',['id'=>one('SELECT public_id FROM sales WHERE id=?',[$saleId])['public_id']]);
            default: throw new DomainException('Unknown action.');
        }
    }
    $user=current_user();
    if (in_array($page,['login','register'],true) && $user) go('pos');
    if (!in_array($page,['login','register'],true)) $user=require_user();
    if (in_array($page,$adminPages,true)) require_admin($user);
} catch (DomainException $exception) {
    $error=$exception->getMessage();
    $old=$_POST;
    unset($old['password'],$old['confirm_password'],$old['csrf']);
    if (http_response_code()===403) $page='forbidden';
    elseif (http_response_code()<400) http_response_code(422);
} catch (Throwable $exception) {
    $ref=log_error($exception);
    $error="The local service is unavailable. Please check the database and try again. Reference: $ref";
    $page='unavailable'; http_response_code(503);
}
ob_start();
try {
    // Re-check access after a rejected POST, before rendering any sensitive page.
    if (in_array($page,$adminPages,true)) {
        $user=require_user(); require_admin($user);
    }
    render_page($page,$user,$error,$old);
    ob_end_flush();
} catch (DomainException $exception) {
    ob_end_clean();
    http_response_code(http_response_code()>=400?http_response_code():404);
    render_page('message',$user,$exception->getMessage(),[]);
} catch (Throwable $exception) {
    ob_end_clean();
    $ref=log_error($exception); http_response_code(503);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>marto. · Service unavailable</title><link rel="stylesheet" href="assets/style.css"><main class="auth-card"><h1>We need a moment.</h1><p>The local database service is unavailable. Your saved records remain in MySQL.</p><p>Reference: '.e($ref).'</p><a href="index.php">Try again</a></main></html>';
}

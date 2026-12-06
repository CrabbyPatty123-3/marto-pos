<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $user=require_user();
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        if (isset($_GET['receipt'])) $result=['receipt'=>sale_receipt($user,number_input($_GET['receipt'],'Receipt'))];
        else $result=pos_state($user);
    } elseif ($_SERVER['REQUEST_METHOD']==='POST') {
        $data=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new DomainException('Invalid request.');
        check_csrf($data);
        $action=$data['action']??'';
        if ($action==='heartbeat') { $result=['team'=>$user['role']==='admin' && ($data['team']??false)?team_status($user):null]; }
        elseif ($action==='basket') { change_basket($user,$data); $result=pos_state($user); }
        elseif ($action==='hold') { hold_basket($user,$data); $result=pos_state($user); }
        elseif ($action==='checkout') { $saleId=complete_sale($user,$data); $result=pos_state($user)+['receipt'=>sale_receipt($user,$saleId)]; }
        else throw new DomainException('Unknown action.');
    } else { http_response_code(405); throw new DomainException('Method not allowed.'); }
    echo json_encode(['ok'=>true]+$result,JSON_THROW_ON_ERROR);
} catch (DomainException $error) {
    if (http_response_code()<400) http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>$error->getMessage()]);
} catch (JsonException $error) {
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Invalid request data.']);
} catch (Throwable $error) {
    $reference=log_error($error);
    http_response_code(503);
    // A connection/response failure can happen after COMMIT. Do not promise it was undone.
    echo json_encode(['ok'=>false,'error'=>"We could not confirm this request. Check Transactions before starting another sale. Retrying the same checkout will not duplicate it. Reference: $reference"]);
}

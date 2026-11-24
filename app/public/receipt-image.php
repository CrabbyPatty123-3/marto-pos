<?php
declare(strict_types=1);
require __DIR__.'/../includes/bootstrap.php';
try {
    $user=require_user();
    $sale=sale_receipt($user,number_input($_GET['id']??'','Receipt'));
    if (!extension_loaded('gd')) throw new RuntimeException('The GD extension is required for PNG receipt export.');
    $lines=[];
    $add=function(string $text='') use (&$lines): void {
        $text=str_replace(['₱','−','·','×','’'],['PHP ','-','/','x',"'"],$text);
        $text=function_exists('iconv')?(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text)?:$text):preg_replace('/[^\x20-\x7E]/','?',$text);
        foreach(explode("\n",wordwrap($text,42,"\n",true)) as $line)$lines[]=$line;
    };
    $rule=str_repeat('-',42);
    $add($sale['store_snapshot']);$add($sale['address_snapshot']);$add('DEMO RECORD / NOT AN OFFICIAL INVOICE');$add($rule);
    $add($sale['number']);$add($sale['local_date']);$add('Cashier: '.$sale['cashier_snapshot']);$add($rule);
    foreach($sale['items'] as $item){$add($item['name_snapshot']);$add($item['quantity'].' x '.money((int)$item['unit_price_cents']).' = '.money((int)$item['line_total_cents']));if($item['discount_cents'])$add('Line discount: '.money((int)$item['discount_cents']));$add();}
    $add($rule);$add('Subtotal: '.money((int)$sale['subtotal_cents']));if($sale['discount_cents'])$add('Discount: '.money((int)$sale['discount_cents']));$add('TOTAL: '.money((int)$sale['total_cents']));$add($sale['method'].': '.money((int)$sale['tendered_cents']));
    if($sale['method']==='Cash')$add('Change: '.money((int)$sale['change_cents']));else $add('Reference: '.$sale['reference']);
    if($sale['returns']){$add($rule);$add('Recorded refunds');foreach($sale['returns'] as $return){$add($return['quantity'].' x '.$return['name_snapshot']);$add($return['item_condition'].' / '.money((int)$return['refund_cents']));}}
    $add($rule);$add('Good things, every day.');$add('Thank you for dropping by.');
    $height=40+count($lines)*22;
    $canvas=imagecreatetruecolor(420,$height);$paper=imagecolorallocate($canvas,242,240,233);$ink=imagecolorallocate($canvas,38,60,70);imagefill($canvas,0,0,$paper);
    foreach($lines as $i=>$line)imagestring($canvas,5,20,20+$i*22,$line,$ink);
    $output=imagescale($canvas,840,$height*2,IMG_NEAREST_NEIGHBOUR);
    header('Content-Type: image/png');header('Content-Disposition: attachment; filename="marto-'.$sale['number'].'.png"');imagepng($output);imagedestroy($canvas);imagedestroy($output);
}catch(DomainException $error){if(http_response_code()<400)http_response_code(404);header('Content-Type: text/plain; charset=utf-8');echo $error->getMessage();}
catch(Throwable $error){$ref=log_error($error);http_response_code(503);header('Content-Type: text/plain; charset=utf-8');echo 'Receipt image unavailable. Use the printable receipt page. Reference: '.$ref;}

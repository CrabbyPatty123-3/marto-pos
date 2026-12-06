<?php
require __DIR__.'/transaction-support.php';
$input=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);
$user=one('SELECT * FROM users WHERE id=?',[$input['user']]);
echo "READY\n";fflush(STDOUT);
try { $sale=complete_sale($user,$input['pay']); echo json_encode(['sale'=>$sale])."\n"; }
catch(DomainException $e) {echo json_encode(['rejected'=>$e->getMessage()])."\n";}

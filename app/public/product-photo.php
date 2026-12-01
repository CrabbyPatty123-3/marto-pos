<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
try {
    require_user();
    $id=number_input($_GET['id']??'','Product');
    $photo=one('SELECT image_data FROM product_photos WHERE product_id=?',[$id]);
    if (!$photo) { http_response_code(404);exit; }
    session_write_close();
    header('Content-Type: image/jpeg');
    header('Content-Disposition: inline; filename="product-'.$id.'.jpg"');
    header('Content-Length: '.strlen($photo['image_data']));
    echo $photo['image_data'];
} catch (DomainException $error) {
    if (http_response_code()<400) http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');echo 'Photo unavailable.';
} catch (Throwable $error) { unavailable($error); }

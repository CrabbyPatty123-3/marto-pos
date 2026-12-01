<?php
declare(strict_types=1);

// Decode and re-encode uploads so filenames, metadata and executable bytes are never served.
function uploaded_product_photo(?array $file): ?string {
    if ($file === null) return null;
    $error=$file['error']??null;
    if (!is_int($error)) throw new DomainException('Choose one product photo.');
    if ($error===UPLOAD_ERR_NO_FILE) return null;
    if (in_array($error,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)) throw new DomainException('Choose a photo no larger than 2 MB.');
    if ($error!==UPLOAD_ERR_OK) throw new DomainException('The photo upload did not finish. Choose the file again.');
    $path=$file['tmp_name']??null;
    if (!is_string($path) || !is_uploaded_file($path)) throw new DomainException('Choose a valid uploaded photo.');
    $size=filesize($path);
    if (!$size || $size>2*1024*1024) throw new DomainException('Choose a photo no larger than 2 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime,['image/jpeg','image/png'],true)) throw new DomainException('Use a JPG or PNG photo.');
    $dimensions=@getimagesize($path);
    if (!$dimensions || $dimensions[0]<1 || $dimensions[1]<1 || $dimensions[0]>4096 || $dimensions[1]>4096 || $dimensions[0]*$dimensions[1]>12000000) {
        throw new DomainException('Use a photo up to 4096 pixels per side and 12 megapixels.');
    }
    $source=@imagecreatefromstring(file_get_contents($path));
    if (!$source) throw new DomainException('This photo could not be read. Choose another image.');
    $scale=min(1,800/max($dimensions[0],$dimensions[1]));
    $width=max(1,(int)round($dimensions[0]*$scale));$height=max(1,(int)round($dimensions[1]*$scale));
    $image=imagecreatetruecolor($width,$height);
    try {
        imagefill($image,0,0,imagecolorallocate($image,255,255,255));
        imagecopyresampled($image,$source,0,0,0,0,$width,$height,$dimensions[0],$dimensions[1]);
        ob_start();
        try { imagejpeg($image,null,85);$bytes=ob_get_contents(); }
        finally { ob_end_clean(); }
        if (!$bytes || strlen($bytes)>1024*1024) throw new DomainException('The photo is too detailed. Try a smaller image.');
        return $bytes;
    } finally { imagedestroy($source);imagedestroy($image); }
}

<?php
require __DIR__.'/includes/app.php';
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$q = db()->prepare("SELECT title,slug,category,image FROM ema_posts WHERE slug=? AND status='published' LIMIT 1");
$q->execute([$slug]);
$post = $q->fetch();
if (!$post) { http_response_code(404); exit; }
if (!function_exists('imagettftext') || !function_exists('imagejpeg')) redirect('/aset/emaelika.png');

$canvas = imagecreatetruecolor(1200,630);
$green = imagecolorallocate($canvas,20,68,64);
$cream = imagecolorallocate($canvas,255,253,243);
$gold = imagecolorallocate($canvas,239,204,141);
imagefill($canvas,0,0,$green);
$assets = __DIR__.'/aset/';
// Match the homepage: prefer the uploaded image, then the original illustration.
function uploaded_photo(string $path): GdImage|false {
    if (!preg_match('~^/uploads/[a-f0-9]+\.(jpg|png|webp)$~D',$path)) return false;
    $file = __DIR__.$path;
    if (!is_file($file)) return false;
    $info = @getimagesize($file);
    if (!$info || $info[0]>6000 || $info[1]>6000) return false;
    $loader = match ($info[2]) {
        IMAGETYPE_JPEG=>'imagecreatefromjpeg',
        IMAGETYPE_PNG=>'imagecreatefrompng',
        IMAGETYPE_WEBP=>'imagecreatefromwebp',
        default=>null
    };
    return $loader && function_exists($loader) ? @$loader($file) : false;
}
$photo = uploaded_photo($post['image'] ?? '');
if (!$photo && function_exists('imagecreatefromwebp')) {
    $home = file_get_contents(__DIR__.'/index.html');
    preg_match_all('~<article [^>]*><a href="([^"]+)"~',$home,$links);
    $name = 'teluk';
    foreach (array_slice($links[1],0,6) as $i=>$path) {
        if (str_replace('/','-',substr($path,0,-5))===$post['slug']) $name=$i;
    }
    $photo = imagecreatefromwebp($assets.$name.'.webp');
}
if ($photo) {
    $w=imagesx($photo); $h=imagesy($photo);
    $scale=max(480/$w,630/$h);
    $sw=max(1,(int)(480/$scale)); $sh=max(1,(int)(630/$scale));
    imagecopyresampled($canvas,$photo,720,0,intdiv($w-$sw,2),intdiv($h-$sh,2),480,630,$sw,$sh);
    unset($photo);
}
$font=$assets.'8.ttf';
imagettftext($canvas,20,0,56,77,$gold,$assets.'3.ttf',mb_strtoupper($post['category']));
imageline($canvas,56,111,656,111,$gold);
$title=trim(preg_replace('/\s+/u',' ',$post['title']));
for ($size=41;$size>=20;$size-=3) {
    $lines=[]; $line='';
    foreach (preg_split('//u',$title,-1,PREG_SPLIT_NO_EMPTY) as $char) {
        if (imagettfbbox($size,0,$font,$line.$char)[2]>594) {
            $break=mb_strrpos($line,' ');
            if ($break===false || $break<mb_strlen($line)/2) {
                $lines[]=trim($line); $line='';
            } else {
                $lines[]=trim(mb_substr($line,0,$break)); $line=mb_substr($line,$break+1);
            }
        }
        $line=ltrim($line.$char);
    }
    if ($line!=='') $lines[]=$line;
    $step=(int)ceil($size*1.72);
    if (count($lines)*$step<=390 || $size===20) break;
}
$y=315-(count($lines)-1)*$step/2+$size/2;
foreach ($lines as $line) {
    imagettftext($canvas,$size,0,56,(int)$y,$cream,$font,$line);
    $y+=$step;
}
imagettftext($canvas,24,0,56,567,$gold,$assets.'5.ttf','Gubuk Emaelika');
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=3600');
imagejpeg($canvas,null,88);

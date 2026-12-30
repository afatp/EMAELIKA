<?php
require __DIR__.'/includes/app.php';
require __DIR__.'/includes/rich.php';
require __DIR__.'/includes/share.php';
$path = ltrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
if (!preg_match('~^(2017|2018|2020)/[0-9]{2}/[a-z0-9-]+\.html$~D',$path) || !is_file(__DIR__.'/'.$path)) {
    http_response_code(404); exit;
}
$html = file_get_contents(__DIR__.'/'.$path);
$q = db()->prepare("SELECT title,category,slug,image,content,updated_at FROM ema_posts WHERE slug=? AND status='published' LIMIT 1");
$q->execute([str_replace('/','-',substr($path,0,-5))]);
if ($post=$q->fetch()) {
    $html = preg_replace('~<meta name="description"[^>]*>~','',$html);
    $html = str_replace('</head>',article_meta($post).'</head>',$html);
    $html = str_replace('<div class="copy',article_cover($post).share_controls().'<div class="copy',$html);
}
echo $html;

<?php
function article_image_url(array $post): string {
    $slug = rawurlencode($post['slug']);
    $image = $post['image'];
    $card = !$image || !preg_match('~^/uploads/[a-f0-9]+\.(jpg|png|webp)$~D',$image) || !is_file(dirname(__DIR__).$image);
    if ($card) {
        $image = function_exists('imagettftext') && function_exists('imagejpeg')
            ? '/thumbnail.php?slug='.$slug.'&v='.strtotime($post['updated_at'])
            : '/aset/emaelika.png';
    }
    return $image;
}

function article_cover(array $post): string {
    $src = article_image_url($post);
    $generated = str_starts_with($src, '/thumbnail.php');
    $size = $generated ? ' width="1200" height="630"' : '';
    $alt = $generated ? '' : 'Gambar untuk '.$post['title'];
    return '<img class="article-cover" src="'.e($src).'"'.$size.' alt="'.e($alt).'" fetchpriority="high">';
}

function article_meta(array $post): string {
    $origin = 'https://emaelika.co';
    $url = $origin.'/tulisan.php?slug='.rawurlencode($post['slug']);
    $description = trim(preg_replace('/\s+/u',' ',document_text($post['content'])));
    if (mb_strlen($description)>160) $description = mb_substr($description,0,157).'…';
    $image = article_image_url($post);
    $meta = '<link rel="canonical" href="'.e($url).'"><meta name="description" content="'.e($description).'">';
    $tags = ['og:type'=>'article','og:site_name'=>'Gubuk Emaelika','og:locale'=>'id_ID',
        'og:url'=>$url,'og:title'=>$post['title'],'og:description'=>$description,
        'og:image'=>$origin.$image,'og:image:alt'=>$post['title'],'article:section'=>$post['category'],
        'twitter:card'=>'summary_large_image','twitter:title'=>$post['title'],
        'twitter:description'=>$description,'twitter:image'=>$origin.$image];
    if (str_starts_with($image,'/thumbnail.php')) {
        $tags += ['og:image:width'=>'1200','og:image:height'=>'630','og:image:type'=>'image/jpeg'];
    }
    foreach ($tags as $name=>$value) {
        $attr = str_starts_with($name,'twitter:') ? 'name' : 'property';
        $meta .= '<meta '.$attr.'="'.$name.'" content="'.e($value).'">';
    }
    return $meta.'<link rel="stylesheet" href="/aset/share.css?v=2"><script defer src="/aset/share.js"></script>';
}

function share_controls(): string {
    return <<<'HTML'
<div class="share-tools">
  <button type="button" id="copy-link" hidden><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>Salin tautan</button>
  <span role="status" id="copy-status"></span>
  <input type="text" readonly hidden id="share-url" aria-label="Tautan artikel">
</div>
HTML;
}

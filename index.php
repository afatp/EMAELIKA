<?php
require __DIR__.'/includes/app.php';
require __DIR__.'/includes/rich.php';
require __DIR__.'/includes/categories.php';
header('Cache-Control: no-store');
$view = basename(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
$months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$posts = $years = [];
$rows = db()->query("SELECT title,slug,category,content,image,COALESCE(written_at,created_at) AS article_date FROM ema_posts WHERE status='published' ORDER BY article_date DESC,id DESC");
foreach ($rows as $r) {
    $stamp = strtotime($r['article_date']);
    $date = date('j',$stamp).' '.$months[(int)date('n',$stamp)].date(' Y',$stamp);
    $years[date('Y',$stamp)][] = count($posts);
    $posts[] = ['title'=>$r['title'],'slug'=>$r['slug'],'cat'=>$r['category'],'date'=>$date,
        'path'=>'tulisan.php?slug='.rawurlencode($r['slug']),
        'text'=>preg_replace('/\s+/u',' ',document_text($r['content'])),'image'=>$r['image']];
}
if ($view==='indeks.js' || isset($_GET['search_index'])) {
    header('Content-Type: application/javascript; charset=utf-8');
    $posts[] = ['title'=>'Tentang','cat'=>'Tentang','date'=>'5 November 2017','path'=>'p/selamat-datang-di-gubuk-emaelika-blog.html','text'=>'Gubuk Emaelika'];
    echo 'const tulisan=',json_encode($posts,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE),';';
    exit;
}

// Reuse the existing page chrome, illustrations and bookmark keys.
$home = file_get_contents(__DIR__.'/index.html');
preg_match_all('~<article [^>]*><a href="([^"]+)"~',$home,$links);
$legacy = [];
foreach ($links[1] as $i=>$path) {
    $legacy[str_replace('/','-',substr($path,0,-5))] = [$path,$i<6?"aset/$i.webp":null];
}
preg_match('~<button class="mark".*?</button>~s',$home,$mark);
$archive = $view==='arsip.html';
$saved = $view==='tersimpan.html';
$template = ($archive||$saved) ? file_get_contents(__DIR__.'/'.$view) : $home;
$template = str_replace('src="aset/indeks.js"','src="index.php?search_index=1"',$template);
$start = $archive ? '<div class="years">' : ($saved ? '<div hidden class="row"' : '<div class="categories">');
echo substr($template,0,strpos($template,$start));
if ($archive) {
    echo '<div class="years">';
    foreach ($years as $year=>$items) echo "<a href=\"#y$year\">$year</a>";
    echo '</div>';
} elseif (!$saved) {
    echo '<div class="categories"><button aria-pressed="true">Semua</button>';
    foreach (CATEGORIES as $cat) {
        if (in_array($cat,array_column($posts,'cat'),true))
            echo '<button aria-pressed="false">'.e($cat).'</button>';
    }
    echo '</div><label class="sort"><select aria-label="Urutkan tulisan"><option>Terbaru</option><option>Terlama</option><option>Judul A–Z</option></select></label></div><div id="grid">';
}
foreach ($years as $year=>$items) {
    if ($archive) echo "<h2 class=\"year\" id=\"y$year\">$year <small>".count($items).' tulisan</small></h2>';
    foreach ($items as $i) {
        $p=$posts[$i];
        [$key,$cover]=$legacy[$p['slug']] ?? [$p['path'],null];
        $image=$p['image'] ?: $cover;
        $card=!$saved && !$archive;
        if ($card) {
            echo '<article data-category="'.e($p['cat']).'" data-id="'.$i.'" class="'.($image?'illustrated':'simple').'"'.($i>=6?' hidden':'').'>';
        } else {
            echo '<div class="row" data-key="'.e($key).'"'.($saved?' hidden':'').'>';
        }
        echo '<a href="'.e($p['path']).'">';
        if ($card && $image) echo '<div class="picture"><img src="'.e($image).'" alt="" width="693" height="366"></div>';
        echo '<div class="meta"><span>'.e($p['cat']).'</span><time>'.$p['date'].'</time></div><h2>'.e($p['title']).'</h2>';
        if ($card) echo '<p>'.e(mb_substr($p['text'],0,145)).(mb_strlen($p['text'])>145?'…':'').'</p>';
        echo '</a>',str_replace($links[1][0],e($key),$mark[0]),$card?'</article>':'</div>';
    }
}
if (!$archive && !$saved) echo '</div><div class="more"><button hidden>Tampilkan lagi</button></div>';
echo substr($template,strrpos($template,'</section></main>'));

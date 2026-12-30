<?php
require __DIR__.'/includes/app.php';
require __DIR__.'/includes/rich.php';
require __DIR__.'/includes/share.php';
header('Cache-Control: no-store');
$slug=is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
if ($slug!=='') {
    $q=db()->prepare("SELECT title,slug,category,content,image,written_at,COALESCE(written_at,created_at) AS article_date,updated_at FROM ema_posts WHERE slug=? AND status='published' LIMIT 1"); $q->execute([$slug]); $post=$q->fetch();
    if (!$post) { http_response_code(404); page_start('Tulisan tidak ditemukan'); echo '<h1>Tulisan tidak ditemukan</h1><p class="subtext">Tulisan belum dipublikasikan atau sudah tidak tersedia.</p><a class="btn secondary" href="/tulisan.php">Kembali ke tulisan</a>'; page_end(); exit; }
    page_start($post['title'],false,article_meta($post));
    ?><article class="reader"><a class="label" href="/?kategori=<?=rawurlencode($post['category'])?>"><?=e($post['category'])?></a><h1><?=e($post['title'])?></h1><div class="by"><div><a href="/p/selamat-datang-di-gubuk-emaelika-blog.html">Mhalik A Parilele</a><span>Ditulis <?=e(date($post['written_at'] ? 'd-m-Y H:i' : 'd-m-Y',strtotime($post['article_date'])))?><?=$post['written_at']?' WITA':''?> · Diperbarui <?=e(date('d-m-Y',strtotime($post['updated_at'])))?></span></div></div><?=article_cover($post)?><?=share_controls()?><div class="copy <?=document_ops($post['content'])?'rich':''?>"><?=document_html($post['content'])?></div><a class="btn secondary" href="/tulisan.php">Semua tulisan terbaru</a></article><?php
} else {
    $page=page_number(); $q=db()->prepare("SELECT title,category,slug,content,COALESCE(written_at,created_at) AS article_date FROM ema_posts WHERE status='published' ORDER BY article_date DESC,id DESC LIMIT 11 OFFSET ?"); $q->bindValue(1,($page-1)*10,PDO::PARAM_INT); $q->execute(); $rows=$q->fetchAll(); $more=count($rows)>10; $rows=array_slice($rows,0,10);
    page_start('Tulisan terbaru');
    echo '<p class="eyebrow">Gubuk Emaelika</p><h1>Tulisan terbaru</h1><p class="subtext">Catatan dan cerita yang baru dipublikasikan. Tulisan terdahulu tetap bisa dibaca di <a href="/arsip.html">arsip</a>.</p>';
    if (!$rows) echo '<div class="empty-state"><h2>Belum ada tulisan baru</h2><p class="subtext">Sambil menunggu cerita berikutnya, jelajahi kumpulan tulisan di arsip.</p><a class="btn secondary" href="/arsip.html">Jelajahi arsip</a></div>';
    foreach ($rows as $row) { echo '<article class="row"><a href="/tulisan.php?slug='.e($row['slug']).'"><div class="meta"><span>'.e($row['category']).'</span><time>'.e(date('d-m-Y',strtotime($row['article_date']))).'</time></div><h2>'.e($row['title']).'</h2><p>'.e(mb_substr(document_text($row['content']),0,200)).'…</p></a></article>'; }
    pagination($page,$more,'/tulisan.php');
}
page_end();
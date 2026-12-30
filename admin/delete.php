<?php
require dirname(__DIR__).'/includes/app.php';
require_admin();
$id=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
$q=db()->prepare('SELECT id,title FROM ema_posts WHERE id=?'); $q->execute([$id]); $post=$q->fetch();
if (!$post) { http_response_code(404); exit('Tulisan tidak ditemukan.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') { verify_csrf(); $q=db()->prepare('DELETE FROM ema_posts WHERE id=?'); $q->execute([$id]); redirect('/admin/posts.php?deleted=1'); }
page_start('Hapus tulisan',true);
?>
<section class="delete-panel"><p class="eyebrow">Konfirmasi</p><h1>Hapus tulisan?</h1><p class="subtext">Tulisan “<?=e($post['title'])?>” akan dihapus dari database dan halaman publik. Tindakan ini tidak dapat dibatalkan.</p><form method="post"><?php token_field(); ?><div class="actions"><button class="btn">Ya, hapus tulisan</button><a class="btn secondary" href="/admin/posts.php">Batal</a></div></form></section>
<?php page_end(); ?>
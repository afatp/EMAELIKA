<?php
require dirname(__DIR__).'/includes/app.php';
require_admin();
$page=page_number(); $offset=($page-1)*20;
$q=db()->prepare('SELECT id,title,slug,category,status,COALESCE(written_at,created_at) AS article_date,updated_at FROM ema_posts ORDER BY article_date DESC,id DESC LIMIT 21 OFFSET ?'); $q->bindValue(1,$offset,PDO::PARAM_INT); $q->execute(); $rows=$q->fetchAll(); $more=count($rows)>20; $rows=array_slice($rows,0,20);
page_start('Daftar tulisan',true);
?>
<div class="page-heading"><div><p class="eyebrow">Konten</p><h1>Daftar tulisan</h1></div><a class="btn" href="/admin/edit.php">Buat tulisan baru</a></div>
<?php if (isset($_GET['saved'])): ?><p class="notice" role="status"><?= $_GET['saved']==='published'?'Tulisan sudah terbit sesuai urutan tanggal penulisan.':'Draf disimpan. Pilih Published untuk menerbitkan tulisan.' ?></p><?php endif ?>
<?php if (isset($_GET['deleted'])): ?><p class="notice" role="status">Tulisan berhasil dihapus.</p><?php endif ?>
<?php if (!$rows): ?><div class="empty-state"><h2>Belum ada tulisan di halaman ini</h2><p class="subtext">Mulai dengan membuat tulisan baru dan simpan sebagai draft.</p></div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Ditulis (WITA)</th><th>Diperbarui</th><th>Tindakan</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><a href="/admin/edit.php?id=<?=$row['id']?>"><?=e($row['title'])?></a></td><td><?=e($row['category'])?></td><td><span class="status <?=e($row['status'])?>"><?=e($row['status'])?></span></td><td><?=e(date('d-m-Y H:i',strtotime($row['article_date'])))?></td><td><?=e($row['updated_at'])?></td><td><div class="actions"><a href="/admin/edit.php?id=<?=$row['id']?>">Edit</a><?php if ($row['status']==='published'): ?><a href="/tulisan.php?slug=<?=e($row['slug'])?>">Lihat</a><?php endif ?><a href="/admin/delete.php?id=<?=$row['id']?>">Hapus</a></div></td></tr><?php endforeach ?></tbody></table></div><?php endif; pagination($page,$more,'/admin/posts.php'); page_end(); ?>
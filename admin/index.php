<?php
require dirname(__DIR__).'/includes/app.php';
$admin = require_admin();
$stats = db()->query("SELECT COUNT(*) AS total,COALESCE(SUM(status='draft'),0) AS draft,COALESCE(SUM(status='published'),0) AS published FROM ema_posts")->fetch();
page_start('Dashboard admin', true);
?>
<div class="page-heading"><div><p class="eyebrow">Panel admin</p><h1>Ruang menulis</h1><p class="subtext">Selamat datang, <?=e($admin['email'])?>.</p></div><a class="btn" href="/admin/edit.php">Buat tulisan baru</a></div>
<div class="stats"><div class="stat"><strong><?=$stats['total']?></strong><span>Total tulisan</span></div><div class="stat"><strong><?=$stats['draft']?></strong><span>Draft</span></div><div class="stat"><strong><?=$stats['published']?></strong><span>Published</span></div></div>
<h2>Kelola cerita dari satu tempat</h2><p class="subtext">Simpan sebagai draft saat masih menyusun, lalu pilih published ketika siap dibaca. Perubahan tersimpan langsung di database.</p><div class="actions"><a class="btn secondary" href="/admin/posts.php">Daftar tulisan</a><a class="btn secondary" href="/tulisan.php">Halaman publik</a></div><p class="note">Tulisan arsip lama tetap tersedia pada halaman aslinya. Panel ini mengelola tulisan baru berbasis database.</p>
<?php page_end(); ?>
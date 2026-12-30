<?php
require dirname(__DIR__).'/includes/app.php';
require dirname(__DIR__).'/includes/rich.php';
require_admin();
require dirname(__DIR__).'/includes/categories.php';
$id=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
$post=['title'=>'','slug'=>'','content'=>'','image'=>null,'category'=>'Umum','status'=>'draft'];
if ($id) { $q=db()->prepare('SELECT * FROM ema_posts WHERE id=?'); $q->execute([$id]); $post=$q->fetch(); if (!$post) { http_response_code(404); exit('Tulisan tidak ditemukan.'); } }
$writtenInput = isset($post['written_at']) ? date('Y-m-d\TH:i', strtotime($post['written_at'])) : '';
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if (isset($_POST['written_at']) && is_string($_POST['written_at'])) {
        $writtenInput = trim($_POST['written_at']);
    }
    try {
        $writtenAt = writing_time($writtenInput);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }
    foreach (['title','slug','content','status','category'] as $key) $post[$key]=trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
    if ($post['slug']==='') $post['slug']=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($post['title'])),'-');
    if ($post['title']==='' || mb_strlen($post['title'])>200) $errors[]='Judul wajib diisi, maksimal 200 karakter.';
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$post['slug']) || strlen($post['slug'])>200) $errors[]='Slug harus berisi huruf kecil, angka, dan tanda hubung; maksimal 200 karakter.';
    if (str_starts_with($post['content'], RICH_PREFIX) && !document_ops($post['content']))
        $errors[]='Format dokumen tidak valid. Kurangi pemformatan lalu coba lagi.';
    if (trim(document_text($post['content']))==='' || strlen($post['content'])>1000000) $errors[]='Isi wajib diisi, maksimal 1 MB termasuk format.';
    if (!in_array($post['category'],CATEGORIES,true)) $errors[]='Pilih kategori yang tersedia.';
    if (!in_array($post['status'],['draft','published'],true)) $errors[]='Status publikasi tidak valid.';
    $q=db()->prepare('SELECT id FROM ema_posts WHERE slug=? AND id<>? LIMIT 1'); $q->execute([$post['slug'],$id]); if ($q->fetch()) $errors[]='Slug sudah digunakan. Pilih slug lain.';
    $image=$post['image'];
    if (!empty($_POST['remove_image'])) $image=null;
    $upload=$_FILES['image'] ?? null; $extension=null;
    if ($upload && $upload['error']!==UPLOAD_ERR_NO_FILE) {
        if ($upload['error']!==UPLOAD_ERR_OK || $upload['size']>2097152 || !is_uploaded_file($upload['tmp_name'])) $errors[]='Gambar gagal diunggah. Batas ukuran 2 MB.';
        else {
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
            $size=@getimagesize($upload['tmp_name']);
            if (!$extension || !$size || $size[0]>6000 || $size[1]>6000) $errors[]='Gunakan gambar JPG, PNG, atau WebP dengan dimensi maksimal 6000 × 6000.';
        }
    }
    if (!$errors) {
        $newFile=null;
        if ($extension) {
            $image='/uploads/'.bin2hex(random_bytes(20)).'.'.$extension;
            $newFile=dirname(__DIR__).$image;
            if (!move_uploaded_file($upload['tmp_name'],$newFile)) { $errors[]='Gambar tidak dapat disimpan. Coba lagi.'; }
        }
        if (!$errors) {
            try {
                $values = [$post['title'],$post['slug'],$post['content'],$image,$post['status'],$post['category'],$writtenAt];
                if ($id) {
                    $q=db()->prepare('UPDATE ema_posts SET title=?,slug=?,content=?,image=?,status=?,category=?,written_at=? WHERE id=?');
                    $values[]=$id;
                } else {
                    $q=db()->prepare('INSERT INTO ema_posts(title,slug,content,image,status,category,written_at) VALUES(?,?,?,?,?,?,?)');
                }
                $q->execute($values);
                redirect('/admin/posts.php?saved='.$post['status']);
            } catch (PDOException $ex) {
                if ($newFile) unlink($newFile);
                if ($ex->getCode()==='23000') $errors[]='Slug sudah digunakan. Pilih slug lain.'; else throw $ex;
            }
        }
    }
}
page_start($id?'Edit tulisan':'Buat tulisan',true);
?>
<div class="page-heading"><div><p class="eyebrow">Ruang menulis</p><h1><?=$id?'Edit tulisan':'Buat tulisan baru'?></h1></div><a class="btn secondary" href="/admin/posts.php">Kembali ke daftar</a></div>
<?php if ($errors): ?><div class="notice error" role="alert"><?php foreach ($errors as $error): ?><p><?=e($error)?></p><?php endforeach ?></div><?php endif ?>
<form class="form-panel" method="post" enctype="multipart/form-data"><?php token_field(); ?>
<div class="field"><label for="title">Judul</label><input id="title" name="title" maxlength="200" value="<?=e($post['title'])?>" required></div>
<div class="field"><label for="category">Kategori tulisan</label><select id="category" name="category" required><?php foreach (CATEGORIES as $category): ?><option <?=$post['category']===$category?'selected':''?>><?=e($category)?></option><?php endforeach ?></select></div>
<div class="field"><label for="slug">Slug</label><input id="slug" name="slug" maxlength="200" value="<?=e($post['slug'])?>" pattern="[a-z0-9]+(-[a-z0-9]+)*"><small>Kosongkan untuk membuat dari judul. Mengubah slug akan mengubah alamat tulisan.</small></div>
<link rel="stylesheet" href="/aset/quill/quill.snow.css">
<link rel="stylesheet" href="/aset/editor.css">
<div class="field">
  <label for="written_at">Tanggal dan waktu penulisan (WITA)</label>
  <input type="datetime-local" id="written_at" name="written_at" step="60" value="<?=e($writtenInput)?>" aria-describedby="date-help">
  <small id="date-help">Isi sesuai waktu tulisan dibuat agar masuk ke tahun dan urutan yang tepat. Jika kosong, situs memakai <?=isset($post['created_at']) ? 'tanggal tersimpan, '.e(date('d-m-Y H:i',strtotime($post['created_at']))).' WITA' : 'waktu unggah pertama'?>.</small>
</div>
<section class="writer">
  <div class="writer-top"><strong id="caption">Isi tulisan</strong><button class="btn secondary" type="button" id="preview" hidden>Pratinjau</button></div>
  <div id="paper" hidden></div>
  <?php if (document_ops($post['content'])): ?>
    <input id="content" name="content" type="hidden" value="<?=e($post['content'])?>">
    <div id="fallback">Editor memerlukan JavaScript. Muat ulang jika editor belum muncul.</div>
  <?php else: ?>
    <textarea id="content" name="content" required aria-labelledby="caption"><?=e($post['content'])?></textarea>
  <?php endif ?>
  <div class="writer-foot"><span id="count"></span><span>Ctrl+B tebal · Ctrl+I miring · Ctrl+U garis bawah</span></div>
</section>
<script defer src="/aset/quill/quill.js"></script>
<script defer src="/aset/editor.js"></script>
<div class="field"><label for="image">Gambar (opsional)</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WebP. Maksimal 2 MB, 6000 × 6000 piksel.</small><?php if ($post['image']): ?><img class="preview-image" src="<?=e($post['image'])?>" alt="Gambar tulisan saat ini" width="640" height="360"><label><input type="checkbox" name="remove_image" value="1">Hapus gambar dari tulisan</label><?php endif ?></div>
<div class="field"><label for="status">Status publikasi</label><select id="status" name="status"><option value="draft" <?=$post['status']==='draft'?'selected':''?>>Draft — hanya admin</option><option value="published" <?=$post['status']==='published'?'selected':''?>>Published — tampil di halaman publik</option></select></div>
<div class="actions"><button class="btn" id="save-post"><?=$post['status']==='published'?'Simpan dan terbitkan':'Simpan draf'?></button><a class="btn secondary" href="/admin/posts.php">Batal</a></div></form>
<?php page_end(); ?>

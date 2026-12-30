<?php
require dirname(__DIR__).'/includes/app.php';
$admin = require_admin();
$master = $admin['role']==='master' && strtolower($admin['email'])==='kofs@daus.com';
$error = '';
$email = '';
$create = false;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $create = $action==='create';
    if (($create && !$master) || (!$create && $action!=='password')) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk tindakan ini.');
    }
    $field = static fn($key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $email = strtolower(trim($field('email')));
    $password = $field('password');
    $current = $field('current');
    $q = db()->prepare('SELECT password_hash FROM ema_admins WHERE id=?');
    $q->execute([$admin['id']]);
    $old = $q->fetchColumn();
    if (!$old || strlen($current)>72 || !password_verify($current,$old)) {
        $error = 'Kata sandi Anda tidak sesuai.';
    } elseif ($create && (strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL))) {
        $error = 'Masukkan alamat email yang valid.';
    } elseif (strlen($password)>72 || !preg_match('/^.{12,}$/usD',trim($password)) || str_contains($password,chr(0))) {
        $error = 'Gunakan minimal 12 karakter dan maksimal 72 byte untuk kata sandi baru.';
    } elseif ($password!==$field('confirm')) {
        $error = 'Konfirmasi kata sandi belum cocok.';
    } elseif (password_verify($password,$old)) {
        $error = 'Gunakan kata sandi yang berbeda dari kata sandi Anda saat ini.';
    } else {
        $hash = password_hash($password,PASSWORD_DEFAULT);
        if ($create) {
            try {
                $q = db()->prepare("INSERT INTO ema_admins(email,password_hash,role) VALUES(?,?,'super_admin')");
                $q->execute([$email,$hash]);
                redirect('/admin/accounts.php?added=1');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? null)!==1062) throw $ex;
                $error = 'Email ini sudah terdaftar.';
            }
        } else {
            $q = db()->prepare('UPDATE ema_admins SET password_hash=? WHERE id=? AND password_hash=?');
            $q->execute([$hash,$admin['id'],$old]);
            if ($q->rowCount()!==1) { $_SESSION=[]; redirect('/admin/login.php'); }
            session_regenerate_id(true);
            $_SESSION['auth_version'] = hash('sha256',$hash);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirect('/admin/accounts.php?changed=1');
        }
    }
}
page_start('Pengaturan akun',true);
?>
<p class="eyebrow">Ruang pengelola</p>
<h1>Pengaturan akun</h1>
<p class="subtext"><?=e($admin['email'])?> · <?=$master?'Master':'Super Admin'?></p>
<?php if ($error): ?><p role="alert" class="notice error"><?=e($error)?></p>
<?php elseif (isset($_GET['added']) && $master): ?><p role="status" class="notice">Super Admin berhasil ditambahkan.</p>
<?php elseif (isset($_GET['changed'])): ?><p role="status" class="notice">Kata sandi diperbarui. Perangkat lain perlu masuk kembali.</p><?php endif ?>
<?php if ($master): ?>
<h2>Pengguna</h2>
<div class="table-wrap"><table><thead><tr><th>Email</th><th>Peran</th><th>Terdaftar</th></tr></thead><tbody>
<?php foreach (db()->query('SELECT email,role,created_at FROM ema_admins ORDER BY id') as $user): ?>
<tr><td><?=e($user['email'])?></td><td><?=$user['role']==='master'?'Master':'Super Admin'?></td><td><?=e(date('d-m-Y',strtotime($user['created_at'])))?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p class="subtext">Super Admin dapat membuat, mengedit, menerbitkan, dan menghapus tulisan. Hanya Master yang dapat menambahkan pengguna.</p>
<?php endif ?>
<?php foreach (($master ? ['create','password'] : ['password']) as $mode):
    $add = $mode==='create'; ?>
<details class="form-panel" <?=($error ? $create===$add : $master===$add)?'open':''?>>
<summary class="btn secondary"><?=$add?'Tambah Super Admin':'Ganti kata sandi saya'?></summary>
<form method="post">
<?php token_field(); ?>
<input type="hidden" name="action" value="<?=$mode?>">
<p class="subtext">Gunakan minimal 12 karakter untuk kata sandi baru.</p>
<?php if ($add): ?>
<div class="field"><label for="account-email">Email Super Admin</label><input id="account-email" type="email" name="email" maxlength="190" autocomplete="off" value="<?=e($email)?>" required></div>
<?php endif ?>
<div class="field"><label for="<?=$mode?>-new"><?=$add?'Kata sandi Super Admin':'Kata sandi baru'?></label><input id="<?=$mode?>-new" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
<div class="field"><label for="<?=$mode?>-confirm">Konfirmasi kata sandi baru</label><input id="<?=$mode?>-confirm" type="password" name="confirm" autocomplete="new-password" minlength="12" maxlength="72" required></div>
<div class="field"><label for="<?=$mode?>-current"><?=$add?'Kata sandi Master Anda':'Kata sandi saat ini'?></label><input id="<?=$mode?>-current" type="password" name="current" autocomplete="current-password" maxlength="72" required></div>
<button class="btn"><?=$add?'Tambahkan pengguna':'Simpan kata sandi'?></button>
</form>
</details>
<?php endforeach ?>
<?php page_end(); ?>

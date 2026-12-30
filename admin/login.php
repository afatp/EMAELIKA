<?php
require dirname(__DIR__).'/includes/app.php';
session_open();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (!empty($_SESSION['admin_id'])) redirect('/admin/');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $bucket = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $now = time();
    $q = db()->prepare('INSERT INTO ema_login_limits(bucket,attempts,window_start) VALUES (?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(window_start < ?,1,attempts+1), window_start=IF(window_start < ?,VALUES(window_start),window_start)');
    $q->execute([$bucket,$now,$now-900,$now-900]);
    $q = db()->prepare('SELECT attempts FROM ema_login_limits WHERE bucket=?'); $q->execute([$bucket]);
    if ((int)$q->fetchColumn() > 10) {
        http_response_code(429); $error='Terlalu banyak percobaan. Tunggu 15 menit sebelum mencoba lagi.';
    } else {
        $q = db()->prepare('SELECT id,password_hash FROM ema_admins WHERE email=?'); $q->execute([substr($email,0,190)]); $user=$q->fetch();
        $valid = password_verify($password, $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi');
        if ($user && $valid && strlen($password)<=72 && filter_var($email,FILTER_VALIDATE_EMAIL)) {
            session_regenerate_id(true);
            $_SESSION = ['admin_id'=>(int)$user['id'],'auth_version'=>hash('sha256',$user['password_hash']),'login_at'=>$now,'last_active'=>$now,'csrf'=>bin2hex(random_bytes(32))];
            redirect('/admin/');
        }
        $error='Email atau kata sandi tidak sesuai.';
    }
}
page_start('Login admin', true);
?>
<section class="login-panel"><p class="eyebrow">Ruang pengelola</p><h1>Login admin</h1><p class="subtext">Masuk untuk menulis dan mengelola publikasi Gubuk Emaelika.</p>
<?php if ($error): ?><p class="notice error" role="alert"><?=e($error)?></p><?php endif ?>
<form method="post"><?php token_field(); ?><div class="field"><label for="email">Email admin</label><input id="email" name="email" type="email" maxlength="190" autocomplete="username" required></div><div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required></div><button class="btn">Masuk</button></form><p class="subtext">Akses khusus admin. Akun disiapkan oleh pemilik melalui server.</p></section>
<?php page_end(); ?>

<?php
// Create or reset an admin account from the server terminal.
// Only callable from the CLI; this directory refuses web requests (.htaccess: Require all denied).
// Does NOT use system()/stty (disabled on Hostinger). Password is read from STDIN
// or a file you name with --password-file, so it never lives in source, logs or history.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/includes/app.php';

$argv = $_SERVER['argv'] ?? [];
array_shift($argv); // script name
$email = '';
$passwordFile = '';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--password-file=')) {
        $passwordFile = substr($arg, 16);
    } elseif ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, "Penggunaan: php database/admin-user.php <email> [--password-file=<path>]\n");
        fwrite(STDOUT, "Tanpa --password-file, kata sandi dibaca dari STDIN (akan terlihat saat diketik).\n");
        exit(0);
    } elseif ($email === '' && !str_starts_with($arg, '--')) {
        $email = $arg;
    }
}

$email = strtolower(trim($email));
if ($email === '') { fwrite(STDERR, "Penggunaan: php database/admin-user.php <email> [--password-file=<path>]\n"); exit(1); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Email tidak valid.\n");
    exit(1);
}

if ($passwordFile !== '') {
    $real = realpath($passwordFile);
    if ($real === false || !is_file($real) || !is_readable($real)) {
        fwrite(STDERR, "Berkas kata sandi tidak dapat dibaca: {$passwordFile}\n");
        exit(1);
    }
    $password = rtrim(file_get_contents($real), "\r\n");
} else {
    fwrite(STDOUT, "Kata sandi baru (12–72 byte; akan terlihat saat diketik): ");
    $password = rtrim(fgets(STDIN) ?: '', "\r\n");
    fwrite(STDOUT, "Ulangi kata sandi: ");
    $confirm = rtrim(fgets(STDIN) ?: '', "\r\n");
    if (!hash_equals($password, $confirm)) {
        fwrite(STDERR, "Kata sandi tidak cocok. Coba lagi.\n");
        exit(1);
    }
}

if (strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Kata sandi harus 12–72 byte.\n");
    exit(1);
}

$q = db()->prepare('SELECT id FROM ema_admins WHERE email=?');
$q->execute([$email]);
$id = $q->fetchColumn();

if ($id) {
    fwrite(STDOUT, "Akun untuk {$email} sudah ada. Ganti kata sandi? Ketik YA: ");
    if (trim(fgets(STDIN) ?: '') !== 'YA') {
        fwrite(STDOUT, "Dibatalkan. Tidak ada perubahan.\n");
        exit(0);
    }
    $q = db()->prepare('UPDATE ema_admins SET password_hash=? WHERE id=?');
    $q->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
} else {
    $q = db()->prepare('INSERT INTO ema_admins(email,password_hash,role) VALUES(?,?,?)');
    $q->execute([$email, password_hash($password, PASSWORD_DEFAULT), strtolower($email)==='kofs@daus.com'?'master':'super_admin']);
}

// Never keep the plaintext password in memory longer than needed.
$password = ''; $confirm = '';

fwrite(STDOUT, "Akun admin siap untuk {$email}. Login di /admin/login.php.\n");

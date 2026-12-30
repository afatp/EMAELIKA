<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Makassar');
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = [];
        foreach (file(dirname(__DIR__, 2).'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $c[trim($key)] = trim(trim($value), "\"'");
        }
        $pdo = new PDO("mysql:host={$c['DB_HOST']};dbname={$c['DB_NAME']};charset=utf8mb4", $c['DB_USER'], $c['DB_PASSWORD'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $pdo->exec("SET time_zone = '+08:00'");
    }
    return $pdo;
}

function writing_time(string $input): ?string {
    if ($input === '') return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input);
    if (!$date || $date->format('Y-m-d\TH:i') !== $input || (int)$date->format('Y') < 1000) {
        throw new InvalidArgumentException('Tanggal atau jam penulisan tidak valid.');
    }
    if ($date > new DateTimeImmutable()) {
        throw new InvalidArgumentException('Tanggal penulisan tidak boleh melewati waktu sekarang (WITA).');
    }
    return $date->format('Y-m-d H:i:s');
}
set_exception_handler(function(Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Layanan sementara tidak tersedia. Silakan coba lagi nanti.';
});
function e(?string $text): string { return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): never { header('Location: '.$url, true, 303); exit; }
function session_open(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_name('ema_admin');
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Strict']);
    session_start();
}
function csrf(): string { session_open(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verify_csrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) {
        http_response_code(403); exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }
}
function token_field(): void { echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function require_admin(): array {
    session_open();
    if (empty($_SESSION['admin_id']) || time() - ($_SESSION['last_active'] ?? 0) > 1800 || time() - ($_SESSION['login_at'] ?? 0) > 28800) {
        $_SESSION = []; redirect('/admin/login.php');
    }
    $q = db()->prepare('SELECT id,email,role,password_hash FROM ema_admins WHERE id=?');
    $q->execute([$_SESSION['admin_id']]);
    $admin = $q->fetch();
    if (!$admin || !hash_equals(hash('sha256',$admin['password_hash']), $_SESSION['auth_version'] ?? '')) {
        $_SESSION=[]; redirect('/admin/login.php');
    }
    unset($admin['password_hash']);
    $_SESSION['last_active'] = time();
    return $admin;
}
function page_start(string $title, bool $admin = false, string $head = ''): void {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    if ($admin) { header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); }
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.e($title).' · Emaelika</title>'.$head.'<link rel="icon" href="/aset/gubuk.svg"><link rel="stylesheet" href="/aset/situs.css"><link rel="stylesheet" href="/aset/panel.css"><link rel="stylesheet" href="/aset/format.css"></head><body><header><div class="frame panel-head"><a class="brand" href="/index.html"><img src="/aset/gubuk.svg" width="48" height="44" alt="">Emaelika</a><div class="panel-nav" aria-label="Navigasi">';
    if ($admin && !empty($_SESSION['admin_id'])) {
        echo '<a href="/admin/">Dashboard</a><a href="/admin/posts.php">Tulisan</a><a href="/admin/accounts.php">Pengaturan akun</a><a href="/tulisan.php">Lihat situs</a><form method="post" action="/admin/logout.php">'; token_field(); echo '<button class="link-button">Logout</button></form>';
    } else {
        echo '<a href="/index.html">Beranda</a><a href="/arsip.html">Arsip</a><a href="/tulisan.php">Tulisan terbaru</a>';
    }
    echo '</div></div></header><main class="panel-main'.($admin?'':' public-main').'">';
}
function page_end(): void { echo '</main><footer><div class="frame"><a class="brand" href="/index.html">Emaelika</a><span>© Mhalik A Parilele</span></div></footer></body></html>'; }
function page_number(): int { return max(1,min(100000,(int)($_GET['page'] ?? 1))); }
function pagination(int $page, bool $more, string $path): void {
    echo '<div class="pagination">';
    if ($page>1) echo '<a class="btn secondary" href="'.e($path).'?page='.($page-1).'">Sebelumnya</a>';
    echo '<span>Halaman '.$page.'</span>';
    if ($more) echo '<a class="btn secondary" href="'.e($path).'?page='.($page+1).'">Berikutnya</a>';
    echo '</div>';
}

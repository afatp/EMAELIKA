<?php
require dirname(__DIR__).'/includes/app.php';
session_open();
if ($_SERVER['REQUEST_METHOD']!=='POST') { header('Allow: POST'); http_response_code(405); exit('Gunakan tombol Logout di panel admin.'); }
verify_csrf();
$_SESSION=[];
setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_destroy();
redirect('/admin/login.php');
<?php
// logout.php
require 'config.php';

// Tüm oturum değişkenlerini temizle
$_SESSION = [];

// Oturum çerezini (cookie) sil
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Oturumu sunucuda sonlandır
session_destroy();

header('Location: login.php');
exit;
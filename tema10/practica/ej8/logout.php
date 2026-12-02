<?php
session_start();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookies(
        session_name(),
        '',
        time() -42000,
        $_p['path'],
        $_p['domain'],
        $_p['secure'],
        $_p['httponly']
    );

    session_destroy();
}
header('Location: ../ej7/login.php');
exit;
?>
<?php
session_start();

$tiempoMax = 10 * 60;
$ultimoAcceso = $_SESSION['ultimo_acceso'] ?? time();

if (time() - $ultimoAcceso > $tiempoMax) {
    $_SESSION = [];

    if(ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookies(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );

        session_destroy();
        header('Location: ../ej7/login.php?expirada=1');
        exit;
    }
}

$_SESSION['ultimo_acceso'] = time();
?>
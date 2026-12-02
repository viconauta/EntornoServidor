<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {

}
$tiempoMax = 10 * 60;

$ultimoAcceso = $_SESSION['ultimo_acceso'] ?? time();

if (time() - $ultimoAcceso > $tiempoMax) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
    header('Location: ../ej7/login.php');
    exit;
}
$_SESSION['ultimo_acceso'] = time();

?>
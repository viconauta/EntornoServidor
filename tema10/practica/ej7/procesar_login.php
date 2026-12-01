<?php
session_start();

$usuario = $_POST['usuario'] ?? '';
$clave = $POST['clave'] ?? '';

if($usuario === 'ana' && $clave === '1234') {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = 1;
    $_SESSION['usuario'] = 'ana';
    $_SESSION['ultimo_acceso'] = time();
    header('Location: panel.php');
    exit;
}

header('Location: login.php?error=1');
exit;
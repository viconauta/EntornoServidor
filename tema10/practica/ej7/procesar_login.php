<?php
session_start();

$entradaUser = $_POST['usuario'] ?? '';
$entradaClave = $_POST['clave'] ?? '';

if ($entradaUser === 'ana' && $entradaClave === '1234') {
    session_regenerate_id();
    $_SESSION['usuario_id'] = 1;
    $_SESSION['nombre'] = 'Ana';
    $_SESSION['ultimo_acceso'] = time();

    header('Location: ../ej5/panel.php');
    exit;
}

header('Location: login.php?error=1');
exit;
?>
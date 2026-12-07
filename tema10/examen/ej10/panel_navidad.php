<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../ej7/login.php');
    exit;
}

$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

$nombre = $_SESSION['visitante'] ?? 'invitado';

$entrada = $_GET['decoracion'] ?? '';
$permitido = ['arbol', 'luces', 'estrella'];

if (in_array($entrada, $permitido, true)) {
    $_SESSION['decoracion'] = $entrada;
}

$decoracion = $_SESSION['decoracion'] ?? 'arbol';
?>
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <p>Feliz Navidad, <?= htmlspecialchars($nombre, ENT_QUOTES, 'utf-8') ?></p>
    <p>Visitas: <?= $_SESSION['visitas'] ?></p>
    <p>Decoracion de <?= htmlspecialchars($decoracion, ENT_QUOTES, 'utf-8') ?></p>
    <a href="?decoracion=arbol"></a>
    <a href="?decoracion=estrella"></a>
    <a href="?decoracion=luces"></a>
</body>
</html>
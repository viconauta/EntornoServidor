<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
}
$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

$nombre = $_SESSION['usuario'] ?? 'invitado';

$entrada = $_GET['tema'] ?? '';
$permitido = ['claro', 'oscuro'];

if(in_array($entrada, $permitido, true)) {
    $_SESSION['tema'] = $entrada;
}

$temaActual = $_SESSION['tema'] ?? 'claro';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <p>Visitas: <?= $_SESSION['visitas'] ?></p>
    <p>Nombre: <?= $nombre ?></p>
    <p>Tema: <?= $temaActual ?></p>
    <a href="?tema=claro">Tema claro</a>
    <a href="?tema=oscuro">Tema oscuro</a>
    <a href="../ej8/logout.php">Logout</a>
</body>
</html>

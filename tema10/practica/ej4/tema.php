<?php
session_start();

$permitidos = ['claro', 'oscuro'];
$entrada = $_GET['tema'] ?? null;

if(in_array($entrada, $permitidos, true)) {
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
    <p>Tema: <?= htmlspecialchars($temaActual, ENT_QUOTES, 'utf-8') ?></p>
    <a href="?tema=claro">Tema claro</a>
    <a href="?tema=oscuro">Tema oscuro</a>
</body>
</html>
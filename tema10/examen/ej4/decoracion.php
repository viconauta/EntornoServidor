<?php
session_start();

$entrada = $_GET['decoracion'] ?? '';
$permitido = ['arbol', 'luces', 'estrella'];

if (in_array($entrada, $permitido, true)) {
    $_SESSION['decoracion'] = $entrada;
}

$decoracion = $_SESSION['decoracion'] ?? 'arbol';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <p>Decoracion de <?= htmlspecialchars($decoracion, ENT_QUOTES, 'utf-8') ?></p>
</body>
</html>
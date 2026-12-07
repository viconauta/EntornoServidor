<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <p>Nombre: <?= htmlspecialchars($_SESSION['nombre'], ENT_QUOTES, 'utf-8') ?></p>
    <p>Rol: <?= htmlspecialchars($_SESSION['rol'], ENT_QUOTES,  'utf-8') ?></p>
</body>
</html>
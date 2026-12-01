<?php
session_start();

$nombre = $_SESSION['nombre'] ?? 'invitado';
$rol = $_SESSION['rol'] ?? 'sin rol';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <p>Nombre: <?= htmlspecialchars($nombre, ENT_QUOTES, 'utf-8') ?></p>
    <p>Rol: <?= htmlspecialchars($rol, ENT_QUOTES, 'utf-8') ?></p>
</body>
</html>
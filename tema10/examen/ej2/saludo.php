<?php
session_start();

$nombre = $_SESSION['visitante'] ?? 'invitado';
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
</body>
</html>
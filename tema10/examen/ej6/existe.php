<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../ej7/login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>Taller de navidad</h1>
</body>
</html>
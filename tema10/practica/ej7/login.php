<?php
$hayError = $_GET['error'] ?? '';
$expirada = $_GET['expirada'] ?? '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <?php if($hayError) : ?>
        <p>Error login</p>
    <?php endif; ?>
    <?php if($expirada) : ?>
        <p>Sesion expirada</p>
    <?php endif; ?>
</body>
</html>
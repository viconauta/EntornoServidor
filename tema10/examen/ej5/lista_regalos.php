<?php
session_start();

$regalos = $_SESSION['regalos'] ?? [];

if (count($regalos) === 0) {
    $listaVacia = true;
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
    <?php if ($listaVacia) : ?>
        <p>Lista vacia</p>
    <?php endif; ?>
    <?php if (!$listaVacia) {
            foreach ($regalo as $regalos) {
                echo $regalo;
            }
        }
    ?>
</body>
</html>

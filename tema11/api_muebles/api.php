<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/respuestas.php';

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo !== 'GET') {
    responder(405, ['Error' => 'Metodo no permitido']);
}

$conexion = conectar();
$sql = 'select id, title, company, image, price from mobiliario';
$resultado = $conexion->query($sql);
$muebles = $resultado->fetch_all(MYSQLI_ASSOC);

responder(200, ['data' => $muebles]);
?>
<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function conectar_bd(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conexion->set_charset(DB_CHARSET);

    return $conexion;
}

function cerrar_bd(?mysqli $conexion): void
{
    if ($conexion instanceof mysqli) {
        $conexion->close();
    }
}

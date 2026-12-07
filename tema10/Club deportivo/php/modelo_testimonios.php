<?php
declare(strict_types=1);


function obtener_testimonios(mysqli $conexion): array
{
    $sql = 'SELECT t.Id, t.Autor, t.Contenido, t.fecha, s.Nombre AS nombre_socio
            FROM testimonio t
            INNER JOIN socio s ON t.Autor = s.Id
            ORDER BY t.fecha DESC, t.Id DESC';
    $resultado = $conexion->query($sql);
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();

    return $filas;
}

function obtener_testimonio_aleatorio(mysqli $conexion): ?array
{
    $testimonios = obtener_testimonios($conexion);
    $total = count($testimonios);

    if ($total === 0) {
        return null;
    }

    $indice = random_int(0, $total - 1);
    return $testimonios[$indice];
}

function insertar_testimonio(mysqli $conexion, int $autor_id, string $contenido, string $fecha): int
{
    $sql = 'INSERT INTO testimonio (Autor, Contenido, fecha)
            VALUES (?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('iss', $autor_id, $contenido, $fecha);
    $stmt->execute();

    $nuevo_id = $stmt->insert_id;
    $stmt->close();

    return $nuevo_id;
}

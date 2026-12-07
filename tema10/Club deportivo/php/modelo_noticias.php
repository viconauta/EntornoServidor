<?php
declare(strict_types=1);


function obtener_ultimas_noticias_publicadas(mysqli $conexion, int $limite = 3): array
{
    $sql = 'SELECT Id, Titulo, Contenido, Imagen, Fecha
            FROM noticia
            WHERE Fecha <= CURDATE()
            ORDER BY Fecha DESC, Id DESC
            LIMIT ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $limite);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function contar_noticias(mysqli $conexion): int
{
    $sql = 'SELECT COUNT(*) AS total FROM noticia';
    $resultado = $conexion->query($sql);
    $fila = $resultado->fetch_assoc();
    $resultado->free();

    return is_array($fila) ? (int) $fila['total'] : 0;
}

function obtener_noticias_paginadas(mysqli $conexion, int $limite, int $offset): array
{
    $sql = 'SELECT Id, Titulo, Contenido, Imagen, Fecha
            FROM noticia
            ORDER BY Fecha DESC, Id DESC
            LIMIT ? OFFSET ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $limite, $offset);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_noticia_por_id(mysqli $conexion, int $id): ?array
{
    $sql = 'SELECT Id, Titulo, Contenido, Imagen, Fecha
            FROM noticia
            WHERE Id = ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $resultado->free();
    $stmt->close();

    return is_array($fila) ? $fila : null;
}

function insertar_noticia(
    mysqli $conexion,
    string $titulo,
    string $contenido,
    string $imagen,
    string $fecha
): int {
    $sql = 'INSERT INTO noticia (Titulo, Contenido, Imagen, Fecha)
            VALUES (?, ?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ssss', $titulo, $contenido, $imagen, $fecha);
    $stmt->execute();

    $nuevo_id = $stmt->insert_id;
    $stmt->close();

    return $nuevo_id;
}

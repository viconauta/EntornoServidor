<?php
declare(strict_types=1);


function obtener_servicios(mysqli $conexion, string $busqueda_nombre = ''): array
{
    $busqueda_nombre = trim($busqueda_nombre);

    if ($busqueda_nombre === '') {
        $sql = 'SELECT Id, `Descripción`, `Duración`, Precio
                FROM servicio
                ORDER BY `Descripción` ASC, Id ASC';
        $resultado = $conexion->query($sql);
        $filas = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();
        return $filas;
    }

    $sql = 'SELECT Id, `Descripción`, `Duración`, Precio
            FROM servicio
            WHERE `Descripción` LIKE ?
            ORDER BY `Descripción` ASC, Id ASC';
    $stmt = $conexion->prepare($sql);
    $patron = '%' . $busqueda_nombre . '%';
    $stmt->bind_param('s', $patron);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_servicio_por_id(mysqli $conexion, int $id): ?array
{
    $sql = 'SELECT Id, `Descripción`, `Duración`, Precio
            FROM servicio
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

function insertar_servicio(mysqli $conexion, string $descripcion, int $duracion, float $precio): int
{
    $sql = 'INSERT INTO servicio (`Descripción`, `Duración`, Precio)
            VALUES (?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('sid', $descripcion, $duracion, $precio);
    $stmt->execute();

    $nuevo_id = $stmt->insert_id;
    $stmt->close();

    return $nuevo_id;
}

function actualizar_servicio(mysqli $conexion, int $id, string $descripcion, int $duracion, float $precio): bool
{
    $sql = 'UPDATE servicio
            SET `Descripción` = ?, `Duración` = ?, Precio = ?
            WHERE Id = ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('sidi', $descripcion, $duracion, $precio, $id);

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

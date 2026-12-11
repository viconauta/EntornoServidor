<?php
declare(strict_types=1);


function obtener_citas_mes(mysqli $conexion, int $anio, int $mes): array
{
    $sql = 'SELECT c.socio, c.servicio, c.Fecha, c.Hora,
                   s.Nombre AS nombre_socio, s.`Teléfono` AS telefono_socio,
                   sv.`Descripción` AS nombre_servicio, sv.`Duración` AS duracion, sv.Precio AS precio
            FROM citas c
            INNER JOIN socio s ON c.socio = s.Id
            INNER JOIN servicio sv ON c.servicio = sv.Id
            WHERE YEAR(c.Fecha) = ? AND MONTH(c.Fecha) = ?
            ORDER BY c.Fecha ASC, c.Hora ASC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $anio, $mes);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_citas_dia(mysqli $conexion, string $fecha): array
{
    $sql = 'SELECT c.socio, c.servicio, c.Fecha, c.Hora,
                   s.Nombre AS nombre_socio, s.`Teléfono` AS telefono_socio,
                   sv.`Descripción` AS nombre_servicio, sv.`Duración` AS duracion, sv.Precio AS precio
            FROM citas c
            INNER JOIN socio s ON c.socio = s.Id
            INNER JOIN servicio sv ON c.servicio = sv.Id
            WHERE c.Fecha = ?
            ORDER BY c.Hora ASC, s.Nombre ASC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('s', $fecha);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_citas_mes_socio(mysqli $conexion, int $socio_id, int $anio, int $mes): array
{
    $sql = 'SELECT c.Fecha, c.Hora, sv.`Descripción` AS nombre_servicio
            FROM citas c
            INNER JOIN servicio sv ON c.servicio = sv.Id
            WHERE c.socio = ? AND YEAR(c.Fecha) = ? AND MONTH(c.Fecha) = ?
            ORDER BY c.Fecha ASC, c.Hora ASC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('iii', $socio_id, $anio, $mes);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_citas_dia_socio(mysqli $conexion, int $socio_id, string $fecha): array
{
    $sql = 'SELECT c.Fecha, c.Hora, sv.`Descripción` AS nombre_servicio
            FROM citas c
            INNER JOIN servicio sv ON c.servicio = sv.Id
            WHERE c.socio = ? AND c.Fecha = ?
            ORDER BY c.Hora ASC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('is', $socio_id, $fecha);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function buscar_citas(mysqli $conexion, string $criterio, string $valor): array
{
    $valor = trim($valor);
    if ($valor === '') {
        return [];
    }

    if ($criterio === 'socio') {
        $condicion = 's.Nombre LIKE ?';
    } elseif ($criterio === 'servicio') {
        $condicion = 'sv.`Descripción` LIKE ?';
    } elseif ($criterio === 'fecha') {
        $condicion = 'c.Fecha = ?';
    } else {
        $condicion = '';
    }

    if ($condicion === '') {
        return [];
    }

    $parametro = ($criterio === 'fecha') ? $valor : '%' . $valor . '%';

    $sql = 'SELECT c.socio, c.servicio, c.Fecha, c.Hora,
                   s.Nombre AS nombre_socio, s.`Teléfono` AS telefono_socio,
                   sv.`Descripción` AS nombre_servicio, sv.`Duración` AS duracion, sv.Precio AS precio
            FROM citas c
            INNER JOIN socio s ON c.socio = s.Id
            INNER JOIN servicio sv ON c.servicio = sv.Id
            WHERE ' . $condicion . '
            ORDER BY c.Fecha DESC, c.Hora ASC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('s', $parametro);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function existe_cita_socio_fecha_hora(mysqli $conexion, int $socio_id, string $fecha, string $hora): bool
{
    $sql = 'SELECT 1 FROM citas WHERE socio = ? AND Fecha = ? AND Hora = ? LIMIT 1';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('iss', $socio_id, $fecha, $hora);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $existe = $resultado->num_rows > 0;
    $resultado->free();
    $stmt->close();

    return $existe;
}

function insertar_cita(mysqli $conexion, int $socio_id, int $servicio_id, string $fecha, string $hora): bool
{
    $sql = 'INSERT INTO citas (socio, servicio, Fecha, Hora)
            VALUES (?, ?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('iiss', $socio_id, $servicio_id, $fecha, $hora);

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function es_cita_cancelable(string $fecha): bool
{
    return $fecha > date('Y-m-d');
}

function borrar_cita(mysqli $conexion, int $socio_id, string $fecha, string $hora): int
{
    $sql = 'DELETE FROM citas
            WHERE socio = ? AND Fecha = ? AND Hora = ? AND Fecha > CURDATE()';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('iss', $socio_id, $fecha, $hora);
    $stmt->execute();

    $afectadas = $stmt->affected_rows;
    $stmt->close();

    return $afectadas;
}

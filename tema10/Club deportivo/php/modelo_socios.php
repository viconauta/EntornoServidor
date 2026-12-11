<?php
declare(strict_types=1);


function obtener_socios(mysqli $conexion, string $busqueda = ''): array
{
    $busqueda = trim($busqueda);

    if ($busqueda === '') {
        $sql = 'SELECT Id, Nombre, DNI, Edad, usuario, `Teléfono`, Foto
                FROM socio
                WHERE Id > 0
                ORDER BY Nombre ASC, Id ASC';
        $resultado = $conexion->query($sql);
        $filas = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();
        return $filas;
    }

    $sql = 'SELECT Id, Nombre, DNI, Edad, usuario, `Teléfono`, Foto
            FROM socio
            WHERE Id > 0 AND (Nombre LIKE ? OR `Teléfono` LIKE ?)
            ORDER BY Nombre ASC, Id ASC';
    $stmt = $conexion->prepare($sql);
    $patron = '%' . $busqueda . '%';
    $stmt->bind_param('ss', $patron, $patron);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $stmt->close();

    return $filas;
}

function obtener_socios_desplegable(mysqli $conexion): array
{
    $sql = 'SELECT Id, Nombre, `Teléfono` FROM socio WHERE Id > 0 ORDER BY Nombre ASC';
    $resultado = $conexion->query($sql);
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    return $filas;
}

function obtener_socio_por_id(mysqli $conexion, int $id): ?array
{
    $sql = 'SELECT Id, Nombre, DNI, Edad, usuario, `Teléfono`, Foto
            FROM socio
            WHERE Id = ? AND Id > 0';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $resultado->free();
    $stmt->close();

    return is_array($fila) ? $fila : null;
}

function obtener_socio_por_usuario(mysqli $conexion, string $usuario): ?array
{
    $sql = 'SELECT Id, Nombre, usuario, password
            FROM socio
            WHERE usuario = ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('s', $usuario);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $resultado->free();
    $stmt->close();

    return is_array($fila) ? $fila : null;
}

function obtener_datos_personales(mysqli $conexion, int $id): ?array
{
    $sql = 'SELECT Id, Nombre, DNI, Edad, usuario, `Teléfono`, Foto
            FROM socio
            WHERE Id = ? AND Id > 0';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $resultado->free();
    $stmt->close();

    return is_array($fila) ? $fila : null;
}

function existe_usuario_socio(mysqli $conexion, string $usuario, int $excluir_id = -1): bool
{
    $sql = 'SELECT Id FROM socio WHERE usuario = ? AND Id <> ? LIMIT 1';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('si', $usuario, $excluir_id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $existe = $resultado->num_rows > 0;
    $resultado->free();
    $stmt->close();

    return $existe;
}

function insertar_socio(
    mysqli $conexion,
    string $nombre,
    string $dni,
    int $edad,
    string $usuario,
    string $password_plano,
    string $telefono,
    string $ruta_foto
): int {
    $hash = password_hash($password_plano, PASSWORD_DEFAULT);

    $sql = 'INSERT INTO socio (Nombre, DNI, Edad, usuario, password, `Teléfono`, Foto)
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ssissss', $nombre, $dni, $edad, $usuario, $hash, $telefono, $ruta_foto);
    $stmt->execute();

    $nuevo_id = $stmt->insert_id;
    $stmt->close();

    return $nuevo_id;
}

function actualizar_socio(
    mysqli $conexion,
    int $id,
    string $nombre,
    string $dni,
    int $edad,
    string $usuario,
    string $password_plano,
    string $telefono,
    ?string $nueva_foto = null
): bool {
    $cambiar_password = trim($password_plano) !== '';
    $cambiar_foto = $nueva_foto !== null && $nueva_foto !== '';

    if ($cambiar_password && $cambiar_foto) {
        $hash = password_hash($password_plano, PASSWORD_DEFAULT);
        $sql = 'UPDATE socio
                SET Nombre = ?, DNI = ?, Edad = ?, usuario = ?, password = ?, `Teléfono` = ?, Foto = ?
                WHERE Id = ?';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssissssi', $nombre, $dni, $edad, $usuario, $hash, $telefono, $nueva_foto, $id);
    } elseif ($cambiar_password) {
        $hash = password_hash($password_plano, PASSWORD_DEFAULT);
        $sql = 'UPDATE socio
                SET Nombre = ?, DNI = ?, Edad = ?, usuario = ?, password = ?, `Teléfono` = ?
                WHERE Id = ?';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssisssi', $nombre, $dni, $edad, $usuario, $hash, $telefono, $id);
    } elseif ($cambiar_foto) {
        $sql = 'UPDATE socio
                SET Nombre = ?, DNI = ?, Edad = ?, usuario = ?, `Teléfono` = ?, Foto = ?
                WHERE Id = ?';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssisssi', $nombre, $dni, $edad, $usuario, $telefono, $nueva_foto, $id);
    } else {
        $sql = 'UPDATE socio
                SET Nombre = ?, DNI = ?, Edad = ?, usuario = ?, `Teléfono` = ?
                WHERE Id = ?';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssissi', $nombre, $dni, $edad, $usuario, $telefono, $id);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function actualizar_datos_personales(
    mysqli $conexion,
    int $id,
    string $password_plano,
    string $telefono,
    ?string $nueva_foto
): bool {
    $cambiar_password = trim($password_plano) !== '';
    $cambiar_foto = $nueva_foto !== null && $nueva_foto !== '';

    if ($cambiar_password && $cambiar_foto) {
        $hash = password_hash($password_plano, PASSWORD_DEFAULT);
        $sql = 'UPDATE socio SET password = ?, `Teléfono` = ?, Foto = ? WHERE Id = ? AND Id > 0';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('sssi', $hash, $telefono, $nueva_foto, $id);
    } elseif ($cambiar_password) {
        $hash = password_hash($password_plano, PASSWORD_DEFAULT);
        $sql = 'UPDATE socio SET password = ?, `Teléfono` = ? WHERE Id = ? AND Id > 0';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssi', $hash, $telefono, $id);
    } elseif ($cambiar_foto) {
        $sql = 'UPDATE socio SET `Teléfono` = ?, Foto = ? WHERE Id = ? AND Id > 0';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssi', $telefono, $nueva_foto, $id);
    } else {
        $sql = 'UPDATE socio SET `Teléfono` = ? WHERE Id = ? AND Id > 0';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('si', $telefono, $id);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

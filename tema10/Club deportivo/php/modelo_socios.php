<?php
declare(strict_types=1);


function obtener_socios(mysqli $conexion, string $busqueda = ''): array
{
    $busqueda = trim($busqueda);

    if ($busqueda === '') {
        $sql = 'SELECT Id, Nombre, Edad, usuario, `Teléfono`, Foto
                FROM socio
                ORDER BY Nombre ASC, Id ASC';
        $resultado = $conexion->query($sql);
        $filas = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();
        return $filas;
    }

    $sql = 'SELECT Id, Nombre, Edad, usuario, `Teléfono`, Foto
            FROM socio
            WHERE Nombre LIKE ? OR `Teléfono` LIKE ?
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
    $sql = 'SELECT Id, Nombre, `Teléfono` FROM socio ORDER BY Nombre ASC';
    $resultado = $conexion->query($sql);
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    return $filas;
}

function obtener_socio_por_id(mysqli $conexion, int $id): ?array
{
    $sql = 'SELECT Id, Nombre, Edad, usuario, `Teléfono`, Foto
            FROM socio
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

function existe_usuario_socio(mysqli $conexion, string $usuario, int $excluir_id = 0): bool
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
    int $edad,
    string $usuario,
    string $password_plano,
    string $telefono,
    string $ruta_foto
): int {
    $hash = password_hash($password_plano, PASSWORD_DEFAULT);

    $sql = 'INSERT INTO socio (Nombre, Edad, usuario, password, `Teléfono`, Foto)
            VALUES (?, ?, ?, ?, ?, ?)';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('sissss', $nombre, $edad, $usuario, $hash, $telefono, $ruta_foto);
    $stmt->execute();

    $nuevo_id = $stmt->insert_id;
    $stmt->close();

    return $nuevo_id;
}

function actualizar_socio(
    mysqli $conexion,
    int $id,
    string $nombre,
    int $edad,
    string $usuario,
    string $password_plano,
    string $telefono,
    ?string $nueva_foto = null
): bool {
    $campos = ['Nombre = ?', 'Edad = ?', 'usuario = ?', '`Teléfono` = ?'];
    $tipos = 'siss';
    $valores = [$nombre, $edad, $usuario, $telefono];

    if (trim($password_plano) !== '') {
        $campos[] = 'password = ?';
        $tipos .= 's';
        $valores[] = password_hash($password_plano, PASSWORD_DEFAULT);
    }

    if ($nueva_foto !== null && $nueva_foto !== '') {
        $campos[] = 'Foto = ?';
        $tipos .= 's';
        $valores[] = $nueva_foto;
    }

    $tipos .= 'i';
    $valores[] = $id;

    $sql = 'UPDATE socio SET ' . implode(', ', $campos) . ' WHERE Id = ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$valores);

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

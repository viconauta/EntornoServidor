<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function escapar_html(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatear_texto_html(string $texto): string
{
    return nl2br(escapar_html($texto));
}

function recortar_texto(string $texto, int $limite = 140): string
{
    $limpio = trim(str_replace(["\r\n", "\r", "\n"], ' ', $texto));
    if (mb_strlen($limpio, 'UTF-8') <= $limite) {
        return $limpio;
    }

    return rtrim(mb_substr($limpio, 0, $limite, 'UTF-8')) . '...';
}

function validar_fecha(string $fecha): bool
{
    $partes = explode('-', trim($fecha));
    if (count($partes) !== 3) {
        return false;
    }

    $anio = $partes[0];
    $mes = $partes[1];
    $dia = $partes[2];
    if (
        mb_strlen($anio, 'UTF-8') !== 4 ||
        mb_strlen($mes, 'UTF-8') !== 2 ||
        mb_strlen($dia, 'UTF-8') !== 2 ||
        !ctype_digit($anio) ||
        !ctype_digit($mes) ||
        !ctype_digit($dia)
    ) {
        return false;
    }

    return checkdate((int) $mes, (int) $dia, (int) $anio);
}

function validar_hora(string $hora): bool
{
    $partes = explode(':', trim($hora));
    if (count($partes) !== 2 && count($partes) !== 3) {
        return false;
    }

    foreach ($partes as $parte) {
        if (mb_strlen($parte, 'UTF-8') !== 2 || !ctype_digit($parte)) {
            return false;
        }
    }

    $horas = (int) $partes[0];
    $minutos = (int) $partes[1];
    $segundos = isset($partes[2]) ? (int) $partes[2] : 0;

    return $horas >= 0 && $horas <= 23
        && $minutos >= 0 && $minutos <= 59
        && $segundos >= 0 && $segundos <= 59;
}

function normalizar_hora_bd(string $hora): string
{
    $partes = explode(':', trim($hora));
    return sprintf('%02d:%02d:%02d', (int) $partes[0], (int) $partes[1], isset($partes[2]) ? (int) $partes[2] : 0);
}

function formatear_fecha_es(string $fecha): string
{
    if (!validar_fecha($fecha)) {
        return $fecha;
    }

    $partes = explode('-', $fecha);
    $anio = $partes[0];
    $mes = $partes[1];
    $dia = $partes[2];
    $marca = mktime(0, 0, 0, (int) $mes, (int) $dia, (int) $anio);
    return $marca !== false ? date('d/m/Y', $marca) : $fecha;
}

function formatear_hora_corta(string $hora): string
{
    return mb_substr(trim($hora), 0, 5, 'UTF-8');
}

function obtener_nombre_mes_es(int $mes): string
{
    $meses = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    if (isset($meses[$mes])) {
        return $meses[$mes];
    }

    return '';
}

function subir_imagen(array $archivo, string $subcarpeta, bool $obligatoria = true): array
{
    if (!in_array($subcarpeta, ['socios', 'noticias'], true)) {
        return ['ok' => false, 'ruta' => null, 'error' => 'Carpeta de destino no válida.'];
    }

    if (!isset($archivo['error']) || !is_int($archivo['error'])) {
        return ['ok' => false, 'ruta' => null, 'error' => 'Datos de archivo no válidos.'];
    }

    if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {
        if ($obligatoria) {
            return ['ok' => false, 'ruta' => null, 'error' => 'Debes seleccionar una imagen para subir.'];
        }
        return ['ok' => true, 'ruta' => null, 'error' => null];
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'ruta' => null, 'error' => 'Error al recibir la imagen en el servidor (código ' . $archivo['error'] . ').'];
    }

    $tamano = isset($archivo['size']) && is_int($archivo['size']) ? $archivo['size'] : 0;
    if ($tamano <= 0 || $tamano > MAX_TAMANO_IMAGEN) {
        return ['ok' => false, 'ruta' => null, 'error' => 'La imagen debe pesar como máximo 2 MB.'];
    }

    $tmp_name = isset($archivo['tmp_name']) && is_string($archivo['tmp_name']) ? $archivo['tmp_name'] : '';
    if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
        return ['ok' => false, 'ruta' => null, 'error' => 'Archivo temporal de subida no válido.'];
    }

    // Verificación del tipo MIME real del fichero en el servidor
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return ['ok' => false, 'ruta' => null, 'error' => 'No se pudo comprobar el formato real de la imagen.'];
    }

    $mime_real = finfo_file($finfo, $tmp_name);
    unset($finfo);

    $mimes_permitidos = MIMES_IMAGEN_PERMITIDOS;
    if (!is_string($mime_real) || !array_key_exists($mime_real, $mimes_permitidos)) {
        return ['ok' => false, 'ruta' => null, 'error' => 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.'];
    }

    $extension = $mimes_permitidos[$mime_real];
    $nombre_unico = $subcarpeta . '_' . date('Ymd_His') . '_' . random_int(1000, 9999) . '.' . $extension;

    $directorio_destino = __DIR__ . '/../imagenes/' . $subcarpeta;
    if (!is_dir($directorio_destino) && !mkdir($directorio_destino, 0755, true)) {
        return ['ok' => false, 'ruta' => null, 'error' => 'No se pudo preparar la carpeta de imágenes.'];
    }

    $destino_fisico = $directorio_destino . '/' . $nombre_unico;
    if (!move_uploaded_file($tmp_name, $destino_fisico)) {
        return ['ok' => false, 'ruta' => null, 'error' => 'No se pudo guardar la imagen en el servidor.'];
    }

    return [
        'ok'    => true,
        'ruta'  => 'imagenes/' . $subcarpeta . '/' . $nombre_unico,
        'error' => null,
    ];
}

function redirigir_prg(string $url_relativa): never
{
    header('Location: ' . $url_relativa, true, 303);
    exit;
}

function obtener_get_cadena(string $clave, string $defecto = ''): string
{
    if (!isset($_GET[$clave]) || !is_string($_GET[$clave])) {
        return $defecto;
    }

    return trim($_GET[$clave]);
}

function obtener_get_entero(string $clave): ?int
{
    if (!isset($_GET[$clave]) || !is_string($_GET[$clave])) {
        return null;
    }

    $valor = filter_var(trim($_GET[$clave]), FILTER_VALIDATE_INT);
    return ($valor !== false && $valor > 0) ? $valor : null;
}

function obtener_post_cadena(string $clave, string $defecto = ''): string
{
    if (!isset($_POST[$clave]) || !is_string($_POST[$clave])) {
        return $defecto;
    }

    return trim($_POST[$clave]);
}

<?php
declare(strict_types=1);


define('DB_HOST', 'localhost');
define('DB_USER', 'user');
define('DB_PASS', 'clave');
define('DB_NAME', 'club_deportivo');
define('DB_CHARSET', 'utf8mb4');

// Tamaño máximo permitido para imágenes subidas (2 MB en bytes)
define('MAX_TAMANO_IMAGEN', 2 * 1024 * 1024);

// Tipos MIME reales permitidos para fotos de socios y noticias
define('MIMES_IMAGEN_PERMITIDOS', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// Número de noticias por página en el listado paginado
define('NOTICIAS_POR_PAGINA', 4);

<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_noticias.php';

exigir_acceso();

$conexion = null;
$noticia = null;
$errores = [];

$id = obtener_get_entero('id');

if ($id === null) {
    $errores[] = 'No se ha indicado una noticia válida para mostrar.';
} else {
    try {
        $conexion = conectar_bd();
        $noticia = obtener_noticia_por_id($conexion, $id);
        if ($noticia === null) {
            $errores[] = 'La noticia solicitada no existe.';
        }
    } catch (mysqli_sql_exception $e) {
        $errores[] = 'Error en la base de datos al cargar la noticia.';
    } finally {
        cerrar_bd($conexion);
    }
}

$titulo_pagina = $noticia !== null ? (string) $noticia['Titulo'] : 'Noticia no encontrada';
mostrar_cabecera($titulo_pagina, 'noticias', '../');
?>

<div class="barra-retorno">
    <a class="boton boton-secundario" href="noticias.php">&larr; Volver a Noticias</a>
    <a class="boton boton-secundario" href="../index.php">Ir a Portada</a>
</div>

<?php mostrar_mensajes_estado('', $errores); ?>

<?php if ($noticia !== null) : ?>
    <article class="tarjeta detalle-noticia">
        <header class="detalle-noticia-cabecera">
            <span class="etiqueta-fecha">
                Fecha de publicación: <?php echo escapar_html(formatear_fecha_es((string) $noticia['Fecha'])); ?>
            </span>
            <h1><?php echo escapar_html((string) $noticia['Titulo']); ?></h1>
        </header>

        <img class="detalle-noticia-imagen"
             src="../<?php echo escapar_html((string) $noticia['Imagen']); ?>"
             alt="<?php echo escapar_html((string) $noticia['Titulo']); ?>">

        <div class="detalle-noticia-cuerpo">
            <?php echo formatear_texto_html((string) $noticia['Contenido']); ?>
        </div>
    </article>
<?php endif; ?>

<?php
mostrar_pie('../');

<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_noticias.php';

exigir_acceso();

$conexion = null;
$noticias = [];
$errores = [];
$mensaje_exito = '';

$ok_get = obtener_get_cadena('ok');
if ($ok_get === 'creada') {
    $mensaje_exito = 'Noticia guardada correctamente.';
}

$pagina_actual = obtener_get_entero('pagina');
if ($pagina_actual === null) {
    $pagina_actual = 1;
}
$total_noticias = 0;
$total_paginas = 1;

$form_datos = [
    'titulo'    => '',
    'contenido' => '',
    'fecha'     => date('Y-m-d'),
];

try {
    $conexion = conectar_bd();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigir_administrador();
        $titulo = obtener_post_cadena('titulo');
        $contenido = obtener_post_cadena('contenido');
        $fecha = obtener_post_cadena('fecha');

        if ($titulo === '' || mb_strlen($titulo, 'UTF-8') > 200) {
            $errores[] = 'El título de la noticia es obligatorio (máximo 200 caracteres).';
        }
        if ($contenido === '' || mb_strlen($contenido, 'UTF-8') < 15) {
            $errores[] = 'El contenido de la noticia es obligatorio (mínimo 15 caracteres).';
        }
        if (!validar_fecha($fecha)) {
            $errores[] = 'Debes indicar una fecha de publicación válida.';
        }

        $ruta_imagen = '';
        if (count($errores) === 0) {
            $archivo_img = isset($_FILES['imagen']) && is_array($_FILES['imagen']) ? $_FILES['imagen'] : [];
            $subida = subir_imagen($archivo_img, 'noticias', true);
            if (!$subida['ok']) {
                $errores[] = (string) $subida['error'];
            } else {
                $ruta_imagen = (string) $subida['ruta'];
            }
        }

        if (count($errores) === 0) {
            insertar_noticia($conexion, $titulo, $contenido, $ruta_imagen, $fecha);
            redirigir_prg('noticias.php?ok=creada');
        }

        $form_datos = [
            'titulo'    => $titulo,
            'contenido' => $contenido,
            'fecha'     => $fecha,
        ];
    }

    $total_noticias = contar_noticias($conexion);
    $total_paginas = max(1, (int) ceil($total_noticias / NOTICIAS_POR_PAGINA));
    if ($pagina_actual > $total_paginas) {
        $pagina_actual = $total_paginas;
    }

    $offset = ($pagina_actual - 1) * NOTICIAS_POR_PAGINA;
    $noticias = obtener_noticias_paginadas($conexion, NOTICIAS_POR_PAGINA, $offset);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al gestionar noticias.';
} finally {
    cerrar_bd($conexion);
}

$hoy = date('Y-m-d');
mostrar_cabecera('Noticias', 'noticias', '../');
?>

<div class="cabecera-seccion">
    <h1>Noticias del Club</h1>
    <p><?php echo es_administrador()
        ? 'Publica novedades para los socios y navega por todas las noticias registradas (4 por página).'
        : 'Consulta todas las noticias registradas (4 por página).'; ?></p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<?php if (es_administrador()) : ?>
<section class="tarjeta" aria-labelledby="titulo-form-noticia">
    <h2 id="titulo-form-noticia">Publicar nueva noticia</h2>

    <form class="formulario-rejilla" action="noticias.php" method="post" enctype="multipart/form-data">
        <div class="campo campo-ancho">
            <label for="noticia-titulo">Título de la noticia</label>
            <input type="text" id="noticia-titulo" name="titulo" maxlength="200" required
                   value="<?php echo escapar_html($form_datos['titulo']); ?>">
        </div>

        <div class="campo">
            <label for="noticia-fecha">Fecha de publicación</label>
            <input type="date" id="noticia-fecha" name="fecha" required
                   value="<?php echo escapar_html($form_datos['fecha']); ?>">
        </div>

        <div class="campo">
            <label for="noticia-imagen">Imagen asociada (JPG, PNG o WEBP, máx. 2 MB)</label>
            <input type="file" id="noticia-imagen" name="imagen" accept="image/jpeg,image/png,image/webp" required>
        </div>

        <div class="campo campo-completo">
            <label for="noticia-contenido">Contenido</label>
            <textarea id="noticia-contenido" name="contenido" rows="5" required
                      placeholder="Redacta el cuerpo completo de la noticia..."><?php echo escapar_html($form_datos['contenido']); ?></textarea>
        </div>

        <div class="campo-acciones">
            <button type="submit" class="boton boton-primario">Guardar noticia</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="tarjeta" aria-labelledby="titulo-listado-noticias">
    <div class="cabecera-bloque cabecera-con-enlace">
        <div>
            <h2 id="titulo-listado-noticias">Listado de noticias (<?php echo $total_noticias; ?>)</h2>
            <p class="subtitulo-bloque">Página <?php echo $pagina_actual; ?> de <?php echo $total_paginas; ?>.</p>
        </div>
    </div>

    <?php if (count($noticias) === 0) : ?>
        <p class="texto-vacio">Todavía no hay noticias registradas.</p>
    <?php else : ?>
        <div class="rejilla-noticias-listado">
            <?php foreach ($noticias as $noticia) : ?>
                <?php $es_futura = ((string) $noticia['Fecha']) > $hoy; ?>
                <article class="tarjeta-noticia">
                    <img class="noticia-imagen"
                         src="../<?php echo escapar_html((string) $noticia['Imagen']); ?>"
                         alt="<?php echo escapar_html((string) $noticia['Titulo']); ?>">
                    <div class="noticia-cuerpo">
                        <div class="noticia-etiquetas">
                            <span class="etiqueta-fecha">
                                Fecha publicación: <?php echo escapar_html(formatear_fecha_es((string) $noticia['Fecha'])); ?>
                            </span>
                            <?php if ($es_futura) : ?>
                                <span class="etiqueta-estado etiqueta-programada">Programada</span>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo escapar_html((string) $noticia['Titulo']); ?></h3>
                        <p><?php echo escapar_html(recortar_texto((string) $noticia['Contenido'], 150)); ?></p>
                        <a class="boton boton-secundario"
                           href="noticia_detalle.php?id=<?php echo (int) $noticia['Id']; ?>">
                            Leer noticia completa
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($total_paginas > 1) : ?>
            <nav class="paginacion" aria-label="Paginación de noticias">
                <?php if ($pagina_actual > 1) : ?>
                    <a class="boton boton-secundario"
                       href="noticias.php?pagina=<?php echo $pagina_actual - 1; ?>">&larr; Anterior</a>
                <?php else : ?>
                    <span class="boton boton-deshabilitado">&larr; Anterior</span>
                <?php endif; ?>

                <div class="paginacion-numeros">
                    <?php for ($p = 1; $p <= $total_paginas; $p++) : ?>
                        <a class="pagina-enlace <?php echo $p === $pagina_actual ? 'activa' : ''; ?>"
                           href="noticias.php?pagina=<?php echo $p; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>
                </div>

                <?php if ($pagina_actual < $total_paginas) : ?>
                    <a class="boton boton-secundario"
                       href="noticias.php?pagina=<?php echo $pagina_actual + 1; ?>">Siguiente &rarr;</a>
                <?php else : ?>
                    <span class="boton boton-deshabilitado">Siguiente &rarr;</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

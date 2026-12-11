<?php
declare(strict_types=1);


require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/plantilla.php';
require_once __DIR__ . '/php/modelo_noticias.php';
require_once __DIR__ . '/php/modelo_testimonios.php';

$conexion = null;
$ultimas_noticias = [];
$testimonio_aleatorio = null;
$errores = [];

try {
    $conexion = conectar_bd();
    // Solo las 3 últimas noticias cuya fecha de publicación sea <= fecha actual
    $ultimas_noticias = obtener_ultimas_noticias_publicadas($conexion, 3);
    // Un testimonio distinto de forma aleatoria con random_int()
    $testimonio_aleatorio = obtener_testimonio_aleatorio($conexion);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'No se ha podido conectar con la base de datos. Comprueba que MySQL está activo e importa database.sql.';
} finally {
    cerrar_bd($conexion);
}

mostrar_cabecera('Inicio', 'inicio', '');
?>

<section class="portada-bienvenida">
    <div>
        <h1>Bienvenido al Club Deportivo Atlántida</h1>
        <p>Consulta las noticias, los servicios y la actividad del Club Deportivo Atlántida.</p>
    </div>
    <div class="accesos-rapidos">
        <?php if (es_administrador()) : ?>
            <a class="boton boton-primario" href="php/citas.php">Ver calendario de citas</a>
            <a class="boton boton-secundario" href="php/socios.php">Gestionar socios</a>
        <?php elseif (es_socio()) : ?>
            <a class="boton boton-primario" href="php/mis_citas.php">Consultar mis citas</a>
            <a class="boton boton-secundario" href="php/datos_personales.php">Mis datos personales</a>
        <?php else : ?>
            <a class="boton boton-primario" href="php/acceder.php">Acceder</a>
        <?php endif; ?>
    </div>
</section>

<?php mostrar_mensajes_estado('', $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-ultimas-noticias">
    <div class="cabecera-bloque cabecera-con-enlace">
        <div>
            <h2 id="titulo-ultimas-noticias">Últimas noticias publicadas</h2>
            <p class="subtitulo-bloque">Las 3 publicaciones más recientes ya activas en el club.</p>
        </div>
        <?php if (isset($_SESSION['usuario_id'])) : ?>
            <a class="enlace-ver-todo" href="php/noticias.php">Ver todas las noticias &rarr;</a>
        <?php endif; ?>
    </div>

    <?php if (count($ultimas_noticias) === 0) : ?>
        <p class="texto-vacio">Todavía no hay noticias publicadas disponibles.</p>
    <?php else : ?>
        <div class="rejilla-noticias">
            <?php foreach ($ultimas_noticias as $noticia) : ?>
                <article class="tarjeta-noticia">
                    <img class="noticia-imagen"
                         src="<?php echo escapar_html((string) $noticia['Imagen']); ?>"
                         alt="<?php echo escapar_html((string) $noticia['Titulo']); ?>">
                    <div class="noticia-cuerpo">
                        <span class="etiqueta-fecha">
                            Publicada el <?php echo escapar_html(formatear_fecha_es((string) $noticia['Fecha'])); ?>
                        </span>
                        <h3><?php echo escapar_html((string) $noticia['Titulo']); ?></h3>
                        <p><?php echo escapar_html(recortar_texto((string) $noticia['Contenido'], 140)); ?></p>
                        <?php if (isset($_SESSION['usuario_id'])) : ?>
                            <a class="boton boton-secundario"
                               href="php/noticia_detalle.php?id=<?php echo (int) $noticia['Id']; ?>">
                                Leer noticia completa
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="tarjeta seccion-testimonio-destacado" aria-labelledby="titulo-testimonio-dia">
    <div class="cabecera-bloque cabecera-con-enlace">
        <div>
            <h2 id="titulo-testimonio-dia">Testimonio de nuestros socios</h2>
            <p class="subtitulo-bloque">Opinión aleatoria seleccionada en cada visita a la portada.</p>
        </div>
        <a class="enlace-ver-todo" href="php/testimonios.php">Ver todos los testimonios &rarr;</a>
    </div>

    <?php if ($testimonio_aleatorio === null) : ?>
        <p class="texto-vacio">Aún no hay testimonios registrados.</p>
    <?php else : ?>
        <blockquote class="cita-testimonio">
            <p>&ldquo;<?php echo formatear_texto_html((string) $testimonio_aleatorio['Contenido']); ?>&rdquo;</p>
            <footer>
                <strong><?php echo escapar_html((string) $testimonio_aleatorio['nombre_socio']); ?></strong>
                <span>&middot; <?php echo escapar_html(formatear_fecha_es((string) $testimonio_aleatorio['fecha'])); ?></span>
            </footer>
        </blockquote>
    <?php endif; ?>
</section>

<?php
include __DIR__ . '/html/contacto.html';
mostrar_pie('');

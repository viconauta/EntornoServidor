<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_testimonios.php';
require_once __DIR__ . '/modelo_socios.php';

$conexion = null;
$testimonios = [];
$socios = [];
$errores = [];
$mensaje_exito = '';

$ok_get = obtener_get_cadena('ok');
if ($ok_get === 'creado') {
    $mensaje_exito = 'Testimonio publicado correctamente.';
}

$form_datos = [
    'autor'     => '',
    'contenido' => '',
    'fecha'     => date('Y-m-d'),
];

try {
    $conexion = conectar_bd();
    $socios = obtener_socios_desplegable($conexion);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigir_acceso();
        $autor_texto = es_administrador()
            ? obtener_post_cadena('autor')
            : (string) $_SESSION['usuario_id'];
        $contenido = obtener_post_cadena('contenido');
        $fecha = obtener_post_cadena('fecha');

        $autor_id = filter_var($autor_texto, FILTER_VALIDATE_INT);

        if ($autor_id === false || $autor_id <= 0 || obtener_socio_por_id($conexion, $autor_id) === null) {
            $errores[] = 'Debes seleccionar un socio válido como autor del testimonio.';
        }
        if ($contenido === '' || mb_strlen($contenido, 'UTF-8') < 10) {
            $errores[] = 'El contenido del testimonio es obligatorio y debe tener al menos 10 caracteres.';
        }
        if (!validar_fecha($fecha)) {
            $errores[] = 'Debes indicar una fecha válida (YYYY-MM-DD).';
        }

        if (count($errores) === 0 && is_int($autor_id)) {
            insertar_testimonio($conexion, $autor_id, $contenido, $fecha);
            redirigir_prg('testimonios.php?ok=creado');
        }

        $form_datos = [
            'autor'     => $autor_texto,
            'contenido' => $contenido,
            'fecha'     => $fecha,
        ];
    }

    $testimonios = obtener_testimonios($conexion);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al gestionar testimonios.';
} finally {
    cerrar_bd($conexion);
}

mostrar_cabecera('Testimonios', 'testimonios', '../');
?>

<div class="cabecera-seccion">
    <h1>Testimonios de Socios</h1>
    <p>Recopilación de opiniones de nuestros socios ordenadas de la más reciente a la más antigua.</p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-form-testimonio">
    <h2 id="titulo-form-testimonio">Añadir nuevo testimonio</h2>

    <?php if (!isset($_SESSION['usuario_id'])) : ?>
        <p class="texto-vacio">Inicia sesión para enviar un testimonio.</p>
    <?php elseif (count($socios) === 0) : ?>
        <p class="texto-vacio">Necesitas registrar al menos un socio antes de añadir testimonios.</p>
    <?php else : ?>
        <form class="formulario-rejilla" action="testimonios.php" method="post">
            <?php if (es_administrador()) : ?>
            <div class="campo">
                <label for="testimonio-autor">Socio autor</label>
                <select id="testimonio-autor" name="autor" required>
                    <option value="">-- Selecciona un socio --</option>
                    <?php foreach ($socios as $socio) : ?>
                        <option value="<?php echo (int) $socio['Id']; ?>"
                            <?php echo $form_datos['autor'] === (string) $socio['Id'] ? 'selected' : ''; ?>>
                            <?php echo escapar_html((string) $socio['Nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="campo">
                <label for="testimonio-fecha">Fecha</label>
                <input type="date" id="testimonio-fecha" name="fecha" required
                       value="<?php echo escapar_html($form_datos['fecha']); ?>">
            </div>

            <div class="campo campo-completo">
                <label for="testimonio-contenido">Contenido del testimonio</label>
                <textarea id="testimonio-contenido" name="contenido" rows="4" required
                          placeholder="Escribe aquí la experiencia o valoración del socio..."><?php echo escapar_html($form_datos['contenido']); ?></textarea>
            </div>

            <div class="campo-acciones">
                <button type="submit" class="boton boton-primario">Guardar testimonio</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="tarjeta" aria-labelledby="titulo-listado-testimonios">
    <div class="cabecera-bloque">
        <h2 id="titulo-listado-testimonios">Todos los testimonios (<?php echo count($testimonios); ?>)</h2>
        <p class="subtitulo-bloque">Ordenados por fecha descendente.</p>
    </div>

    <?php if (count($testimonios) === 0) : ?>
        <p class="texto-vacio">Todavía no hay testimonios registrados.</p>
    <?php else : ?>
        <div class="lista-testimonios">
            <?php foreach ($testimonios as $testimonio) : ?>
                <article class="tarjeta-testimonio">
                    <div class="testimonio-meta">
                        <strong>#<?php echo (int) $testimonio['Id']; ?> &middot; <?php echo escapar_html((string) $testimonio['nombre_socio']); ?></strong>
                        <span class="etiqueta-fecha">
                            Fecha: <?php echo escapar_html(formatear_fecha_es((string) $testimonio['fecha'])); ?>
                        </span>
                    </div>
                    <p class="testimonio-texto"><?php echo formatear_texto_html((string) $testimonio['Contenido']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

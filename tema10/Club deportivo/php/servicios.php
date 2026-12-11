<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_servicios.php';

$conexion = null;
$servicios = [];
$errores = [];
$mensaje_exito = '';

$busqueda_nombre = obtener_get_cadena('buscar');
$editar_id = obtener_get_entero('editar');
$ok_get = obtener_get_cadena('ok');

$mensajes_ok = [
    'creado'      => 'Servicio creado correctamente.',
    'actualizado' => 'Servicio actualizado correctamente.',
];
if (isset($mensajes_ok[$ok_get])) {
    $mensaje_exito = $mensajes_ok[$ok_get];
}

$form_datos = [
    'id'          => '',
    'descripcion' => '',
    'duracion'    => '',
    'precio'      => '',
];
$modo_edicion = false;
$es_admin = es_administrador();

try {
    $conexion = conectar_bd();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigir_administrador();
        $accion = obtener_post_cadena('accion');
        $descripcion = obtener_post_cadena('descripcion');
        $duracion_texto = obtener_post_cadena('duracion');
        $precio_texto = str_replace(',', '.', obtener_post_cadena('precio'));

        $duracion_val = filter_var($duracion_texto, FILTER_VALIDATE_INT);
        $precio_val = filter_var($precio_texto, FILTER_VALIDATE_FLOAT);

        if ($descripcion === '' || mb_strlen($descripcion, 'UTF-8') > 150) {
            $errores[] = 'La descripción del servicio es obligatoria (máximo 150 caracteres).';
        }
        if ($duracion_val === false || $duracion_val < 1 || $duracion_val > 600) {
            $errores[] = 'La duración debe ser un número entero en minutos (entre 1 y 600).';
        }
        if ($precio_val === false || $precio_val < 0 || $precio_val > 99999.99) {
            $errores[] = 'El precio debe ser una cantidad numérica válida mayor o igual a 0.';
        }

        if ($accion === 'crear') {
            if (count($errores) === 0 && is_int($duracion_val) && is_float($precio_val)) {
                insertar_servicio($conexion, $descripcion, $duracion_val, round($precio_val, 2));
                redirigir_prg('servicios.php?ok=creado');
            }

            $form_datos = [
                'id'          => '',
                'descripcion' => $descripcion,
                'duracion'    => $duracion_texto,
                'precio'      => $precio_texto,
            ];
        } elseif ($accion === 'actualizar') {
            $id_post = filter_var(obtener_post_cadena('id'), FILTER_VALIDATE_INT);
            if ($id_post === false || $id_post <= 0 || obtener_servicio_por_id($conexion, $id_post) === null) {
                $errores[] = 'El servicio que intentas modificar no existe.';
            }

            if (count($errores) === 0 && is_int($id_post) && is_int($duracion_val) && is_float($precio_val)) {
                actualizar_servicio($conexion, $id_post, $descripcion, $duracion_val, round($precio_val, 2));
                redirigir_prg('servicios.php?ok=actualizado');
            }

            $modo_edicion = true;
            $form_datos = [
                'id'          => is_int($id_post) ? (string) $id_post : '',
                'descripcion' => $descripcion,
                'duracion'    => $duracion_texto,
                'precio'      => $precio_texto,
            ];
        }
    } elseif ($editar_id !== null && $es_admin) {
        $servicio_editar = obtener_servicio_por_id($conexion, $editar_id);
        if ($servicio_editar !== null) {
            $modo_edicion = true;
            $form_datos = [
                'id'          => (string) $servicio_editar['Id'],
                'descripcion' => (string) $servicio_editar['Descripción'],
                'duracion'    => (string) $servicio_editar['Duración'],
                'precio'      => (string) $servicio_editar['Precio'],
            ];
        } else {
            $errores[] = 'No se ha encontrado el servicio indicado.';
        }
    }

    $servicios = obtener_servicios($conexion, $busqueda_nombre);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al gestionar servicios.';
} finally {
    cerrar_bd($conexion);
}

mostrar_cabecera('Servicios', 'servicios', '../');
?>

<div class="cabecera-seccion">
    <h1>Servicios del Club</h1>
    <p><?php echo $es_admin
        ? 'Administra la oferta de actividades y sesiones del club. Los servicios disponibles no se pueden eliminar.'
        : 'Consulta la oferta de actividades y sesiones del club.'; ?></p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<?php if ($es_admin) : ?>
<section class="tarjeta" aria-labelledby="titulo-form-servicio">
    <div class="cabecera-bloque cabecera-con-enlace">
        <h2 id="titulo-form-servicio">
            <?php echo $modo_edicion ? 'Modificar servicio #' . escapar_html($form_datos['id']) : 'Nuevo servicio'; ?>
        </h2>
        <?php if ($modo_edicion) : ?>
            <a class="boton boton-secundario" href="servicios.php">Cancelar edición</a>
        <?php endif; ?>
    </div>

    <form class="formulario-rejilla" action="servicios.php" method="post">
        <input type="hidden" name="accion" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion) : ?>
            <input type="hidden" name="id" value="<?php echo escapar_html($form_datos['id']); ?>">
        <?php endif; ?>

        <div class="campo campo-ancho">
            <label for="servicio-descripcion">Nombre / Descripción del servicio</label>
            <input type="text" id="servicio-descripcion" name="descripcion" maxlength="150" required
                   value="<?php echo escapar_html($form_datos['descripcion']); ?>">
        </div>

        <div class="campo">
            <label for="servicio-duracion">Duración (minutos)</label>
            <input type="number" id="servicio-duracion" name="duracion" min="1" max="600" required
                   value="<?php echo escapar_html($form_datos['duracion']); ?>">
        </div>

        <div class="campo">
            <label for="servicio-precio">Precio (&euro;)</label>
            <input type="number" id="servicio-precio" name="precio" min="0" step="0.01" required
                   value="<?php echo escapar_html($form_datos['precio']); ?>">
        </div>

        <div class="campo-acciones">
            <button type="submit" class="boton boton-primario">
                <?php echo $modo_edicion ? 'Guardar cambios del servicio' : 'Añadir servicio'; ?>
            </button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="tarjeta" aria-labelledby="titulo-buscador-servicios">
    <h2 id="titulo-buscador-servicios">Buscar servicio por nombre</h2>
    <form class="barra-busqueda" action="servicios.php" method="get">
        <label class="etiqueta-oculta" for="buscar-servicio">Nombre del servicio</label>
        <input type="text" id="buscar-servicio" name="buscar"
               placeholder="Introduce el nombre del servicio..."
               value="<?php echo escapar_html($busqueda_nombre); ?>">
        <button type="submit" class="boton boton-primario">Buscar</button>
        <?php if ($busqueda_nombre !== '') : ?>
            <a class="boton boton-secundario" href="servicios.php">Mostrar todos</a>
        <?php endif; ?>
    </form>
</section>

<section class="tarjeta" aria-labelledby="titulo-listado-servicios">
    <div class="cabecera-bloque">
        <h2 id="titulo-listado-servicios">Servicios disponibles (<?php echo count($servicios); ?>)</h2>
        <p class="subtitulo-bloque">Ordenados alfabéticamente por nombre para facilitar su consulta.</p>
    </div>

    <?php if (count($servicios) === 0) : ?>
        <p class="texto-vacio">No hay servicios que coincidan con el nombre buscado.</p>
    <?php else : ?>
        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Duración</th>
                        <th>Precio</th>
                        <?php if ($es_admin) : ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servicios as $servicio) : ?>
                        <tr>
                            <td><?php echo (int) $servicio['Id']; ?></td>
                            <td><strong><?php echo escapar_html((string) $servicio['Descripción']); ?></strong></td>
                            <td><?php echo (int) $servicio['Duración']; ?> min</td>
                            <td><?php echo number_format((float) $servicio['Precio'], 2, ',', '.'); ?> &euro;</td>
                            <?php if ($es_admin) : ?>
                                <td>
                                    <a class="boton boton-secundario boton-pequeno"
                                       href="servicios.php?editar=<?php echo (int) $servicio['Id']; ?>">
                                        Modificar
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

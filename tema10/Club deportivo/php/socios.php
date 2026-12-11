<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_socios.php';

exigir_administrador();

$conexion = null;
$socios = [];
$socio_editar = null;
$errores = [];
$mensaje_exito = '';

$busqueda = obtener_get_cadena('buscar');
$editar_id = obtener_get_entero('editar');
$ok_get = obtener_get_cadena('ok');

$mensajes_ok = [
    'creado'      => 'Socio registrado correctamente.',
    'actualizado' => 'Datos del socio actualizados correctamente.',
];
if (isset($mensajes_ok[$ok_get])) {
    $mensaje_exito = $mensajes_ok[$ok_get];
}

// Valores del formulario para conservar entradas en caso de error
$form_datos = [
    'id'       => '',
    'nombre'   => '',
    'dni'      => '',
    'edad'     => '',
    'usuario'  => '',
    'telefono' => '',
];
$modo_edicion = false;

try {
    $conexion = conectar_bd();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = obtener_post_cadena('accion');
        $nombre = obtener_post_cadena('nombre');
        $dni = obtener_post_cadena('dni');
        $edad_texto = obtener_post_cadena('edad');
        $usuario = obtener_post_cadena('usuario');
        $password = obtener_post_cadena('password');
        $telefono = obtener_post_cadena('telefono');

        $edad_val = filter_var($edad_texto, FILTER_VALIDATE_INT);

        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 100) {
            $errores[] = 'El nombre es obligatorio y no puede superar los 100 caracteres.';
        }
        if ($dni === '' || mb_strlen($dni, 'UTF-8') > 20) {
            $errores[] = 'El DNI es obligatorio y no puede superar los 20 caracteres.';
        }
        if ($edad_val === false || $edad_val < 1 || $edad_val > 120) {
            $errores[] = 'La edad debe ser un número entero entre 1 y 120 años.';
        }
        if ($usuario === '' || mb_strlen($usuario, 'UTF-8') > 50) {
            $errores[] = 'El nombre de usuario es obligatorio (máximo 50 caracteres).';
        }
        if ($telefono === '' || mb_strlen($telefono, 'UTF-8') > 20) {
            $errores[] = 'El teléfono es obligatorio (máximo 20 caracteres).';
        }

        if ($accion === 'crear') {
            if (mb_strlen($password, 'UTF-8') < 4) {
                $errores[] = 'La contraseña es obligatoria y debe tener al menos 4 caracteres.';
            }
            if ($usuario !== '' && existe_usuario_socio($conexion, $usuario)) {
                $errores[] = 'Ese nombre de usuario ya está asignado a otro socio.';
            }

            $ruta_foto = '';
            if (count($errores) === 0) {
                $archivo_foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : [];
                $subida = subir_imagen($archivo_foto, 'socios', true);
                if (!$subida['ok']) {
                    $errores[] = (string) $subida['error'];
                } else {
                    $ruta_foto = (string) $subida['ruta'];
                }
            }

            if (count($errores) === 0 && is_int($edad_val)) {
                insertar_socio($conexion, $nombre, $dni, $edad_val, $usuario, $password, $telefono, $ruta_foto);
                redirigir_prg('socios.php?ok=creado');
            }

            $form_datos = [
                'id'       => '',
                'nombre'   => $nombre,
                'dni'      => $dni,
                'edad'     => $edad_texto,
                'usuario'  => $usuario,
                'telefono' => $telefono,
            ];
        } elseif ($accion === 'actualizar') {
            $id_post = filter_var(obtener_post_cadena('id'), FILTER_VALIDATE_INT);
            if ($id_post === false || $id_post <= 0) {
                $errores[] = 'Identificador de socio no válido.';
            } else {
                $socio_editar = obtener_socio_por_id($conexion, $id_post);
                if ($socio_editar === null) {
                    $errores[] = 'El socio indicado no existe.';
                }
            }

            if ($password !== '' && mb_strlen($password, 'UTF-8') < 4) {
                $errores[] = 'Si decides cambiar la contraseña, debe tener al menos 4 caracteres.';
            }
            if ($usuario !== '' && is_int($id_post) && existe_usuario_socio($conexion, $usuario, $id_post)) {
                $errores[] = 'Ese nombre de usuario ya pertenece a otro socio.';
            }

            $nueva_foto = null;
            if (count($errores) === 0) {
                $archivo_foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : [];
                $subida = subir_imagen($archivo_foto, 'socios', false);
                if (!$subida['ok']) {
                    $errores[] = (string) $subida['error'];
                } else {
                    $nueva_foto = $subida['ruta'];
                }
            }

            if (count($errores) === 0 && is_int($id_post) && is_int($edad_val)) {
                actualizar_socio($conexion, $id_post, $nombre, $dni, $edad_val, $usuario, $password, $telefono, $nueva_foto);
                redirigir_prg('socios.php?ok=actualizado');
            }

            $modo_edicion = true;
            $form_datos = [
                'id'       => is_int($id_post) ? (string) $id_post : '',
                'nombre'   => $nombre,
                'dni'      => $dni,
                'edad'     => $edad_texto,
                'usuario'  => $usuario,
                'telefono' => $telefono,
            ];
        }
    } elseif ($editar_id !== null) {
        $socio_editar = obtener_socio_por_id($conexion, $editar_id);
        if ($socio_editar !== null) {
            $modo_edicion = true;
            $form_datos = [
                'id'       => (string) $socio_editar['Id'],
                'nombre'   => (string) $socio_editar['Nombre'],
                'dni'      => (string) $socio_editar['DNI'],
                'edad'     => (string) $socio_editar['Edad'],
                'usuario'  => (string) $socio_editar['usuario'],
                'telefono' => (string) $socio_editar['Teléfono'],
            ];
        } else {
            $errores[] = 'No se ha encontrado el socio solicitado para modificar.';
        }
    }

    $socios = obtener_socios($conexion, $busqueda);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al gestionar socios.';
} finally {
    cerrar_bd($conexion);
}

mostrar_cabecera('Socios', 'socios', '../');
?>

<div class="cabecera-seccion">
    <h1>Gestión de Socios</h1>
    <p>Consulta el directorio del club, busca por nombre o teléfono, da de alta nuevos socios o actualiza sus fichas.</p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-form-socio">
    <div class="cabecera-bloque cabecera-con-enlace">
        <h2 id="titulo-form-socio">
            <?php echo $modo_edicion ? 'Modificar socio #' . escapar_html($form_datos['id']) : 'Nuevo socio'; ?>
        </h2>
        <?php if ($modo_edicion) : ?>
            <a class="boton boton-secundario" href="socios.php">Cancelar edición</a>
        <?php endif; ?>
    </div>

    <form class="formulario-rejilla" action="socios.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="accion" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion) : ?>
            <input type="hidden" name="id" value="<?php echo escapar_html($form_datos['id']); ?>">
        <?php endif; ?>

        <div class="campo">
            <label for="socio-nombre">Nombre completo</label>
            <input type="text" id="socio-nombre" name="nombre" maxlength="100" required
                   value="<?php echo escapar_html($form_datos['nombre']); ?>">
        </div>

        <div class="campo">
            <label for="socio-dni">DNI</label>
            <input type="text" id="socio-dni" name="dni" maxlength="20" required
                   value="<?php echo escapar_html($form_datos['dni']); ?>">
        </div>

        <div class="campo">
            <label for="socio-edad">Edad</label>
            <input type="number" id="socio-edad" name="edad" min="1" max="120" required
                   value="<?php echo escapar_html($form_datos['edad']); ?>">
        </div>

        <div class="campo">
            <label for="socio-usuario">Usuario</label>
            <input type="text" id="socio-usuario" name="usuario" maxlength="50" required
                   value="<?php echo escapar_html($form_datos['usuario']); ?>">
        </div>

        <div class="campo">
            <label for="socio-password">
                Contraseña <?php echo $modo_edicion ? '(opcional para mantener la actual)' : ''; ?>
            </label>
            <input type="password" id="socio-password" name="password"
                   <?php echo $modo_edicion ? '' : 'required'; ?>
                   placeholder="<?php echo $modo_edicion ? 'Dejar vacía si no cambia' : 'Mínimo 4 caracteres'; ?>">
        </div>

        <div class="campo">
            <label for="socio-telefono">Teléfono</label>
            <input type="tel" id="socio-telefono" name="telefono" maxlength="20" required
                   value="<?php echo escapar_html($form_datos['telefono']); ?>">
        </div>

        <div class="campo">
            <label for="socio-foto">
                Foto del socio <?php echo $modo_edicion ? '(opcional para conservar la actual)' : '(JPG, PNG o WEBP, máx. 2 MB)'; ?>
            </label>
            <input type="file" id="socio-foto" name="foto" accept="image/jpeg,image/png,image/webp"
                   <?php echo $modo_edicion ? '' : 'required'; ?>>
            <?php if ($modo_edicion && $socio_editar !== null) : ?>
                <div class="vista-previa-edicion">
                    <img class="miniatura-socio"
                         src="../<?php echo escapar_html((string) $socio_editar['Foto']); ?>"
                         alt="Foto actual">
                    <span>Foto actual</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="campo-acciones">
            <button type="submit" class="boton boton-primario">
                <?php echo $modo_edicion ? 'Guardar cambios del socio' : 'Registrar socio'; ?>
            </button>
        </div>
    </form>
</section>

<section class="tarjeta" aria-labelledby="titulo-buscador-socios">
    <h2 id="titulo-buscador-socios">Buscar socios</h2>
    <form class="barra-busqueda" action="socios.php" method="get">
        <label class="etiqueta-oculta" for="buscar-socio">Buscar por nombre o teléfono</label>
        <input type="text" id="buscar-socio" name="buscar"
               placeholder="Escribe nombre o teléfono del socio..."
               value="<?php echo escapar_html($busqueda); ?>">
        <button type="submit" class="boton boton-primario">Buscar</button>
        <?php if ($busqueda !== '') : ?>
            <a class="boton boton-secundario" href="socios.php">Mostrar todos</a>
        <?php endif; ?>
    </form>
</section>

<section class="tarjeta" aria-labelledby="titulo-listado-socios">
    <div class="cabecera-bloque">
        <h2 id="titulo-listado-socios">Listado de socios (<?php echo count($socios); ?>)</h2>
    </div>

    <?php if (count($socios) === 0) : ?>
        <p class="texto-vacio">No se han encontrado socios con los criterios indicados.</p>
    <?php else : ?>
        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Id</th>
                        <th>Nombre</th>
                        <th>DNI</th>
                        <th>Edad</th>
                        <th>Usuario</th>
                        <th>Teléfono</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($socios as $socio) : ?>
                        <tr>
                            <td>
                                <img class="miniatura-socio"
                                     src="../<?php echo escapar_html((string) $socio['Foto']); ?>"
                                     alt="Foto de <?php echo escapar_html((string) $socio['Nombre']); ?>">
                            </td>
                            <td><?php echo (int) $socio['Id']; ?></td>
                            <td><strong><?php echo escapar_html((string) $socio['Nombre']); ?></strong></td>
                            <td><?php echo escapar_html((string) $socio['DNI']); ?></td>
                            <td><?php echo (int) $socio['Edad']; ?> años</td>
                            <td><?php echo escapar_html((string) $socio['usuario']); ?></td>
                            <td><?php echo escapar_html((string) $socio['Teléfono']); ?></td>
                            <td>
                                <a class="boton boton-secundario boton-pequeno"
                                   href="socios.php?editar=<?php echo (int) $socio['Id']; ?>">
                                    Modificar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

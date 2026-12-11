<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_socios.php';

exigir_socio();

$conexion = null;
$errores = [];
$mensaje_exito = '';
$socio_id = (int) $_SESSION['usuario_id'];
$password = '';
$telefono = '';
$datos = null;

if (obtener_get_cadena('ok') === 'actualizado') {
    $mensaje_exito = 'Tus datos se han actualizado correctamente.';
}

try {
    $conexion = conectar_bd();
    $datos = obtener_datos_personales($conexion, $socio_id);

    if ($datos === null) {
        session_destroy();
        header('Location: ../index.php');
        exit;
    }

    $telefono = (string) $datos['Teléfono'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $telefono = obtener_post_cadena('telefono');
        $password = obtener_post_cadena('password');

        if ($telefono === '' || mb_strlen($telefono, 'UTF-8') > 20) {
            $errores[] = 'El teléfono es obligatorio y no puede superar los 20 caracteres.';
        }
        if ($password !== '' && mb_strlen($password, 'UTF-8') < 4) {
            $errores[] = 'La contraseña nueva debe tener al menos 4 caracteres.';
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

        if (count($errores) === 0) {
            if (actualizar_datos_personales($conexion, $socio_id, $password, $telefono, $nueva_foto)) {
                redirigir_prg('datos_personales.php?ok=actualizado');
            }
            $errores[] = 'No se pudieron guardar tus cambios.';
        }
    }
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al cargar o actualizar tus datos.';
} finally {
    cerrar_bd($conexion);
}

mostrar_cabecera('Mis datos personales', 'datos', '../');
?>

<div class="cabecera-seccion">
    <h1>Mis datos personales</h1>
    <p>Puedes cambiar tu teléfono, contraseña y foto. El resto de datos solo los modifica el administrador.</p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<?php if ($datos !== null) : ?>
    <section class="tarjeta" aria-labelledby="titulo-datos-socio">
        <h2 id="titulo-datos-socio">Datos registrados en el club</h2>
        <form class="formulario-rejilla" action="datos_personales.php" method="post" enctype="multipart/form-data">
            <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" value="<?php echo escapar_html((string) $datos['Nombre']); ?>" readonly>
            </div>
            <div class="campo">
                <label for="dni">DNI</label>
                <input type="text" id="dni" value="<?php echo escapar_html((string) $datos['DNI']); ?>" readonly>
            </div>
            <div class="campo">
                <label for="usuario">Nombre de usuario</label>
                <input type="text" id="usuario" value="<?php echo escapar_html((string) $datos['usuario']); ?>" readonly>
            </div>
            <div class="campo">
                <label for="edad">Edad</label>
                <input type="text" id="edad" value="<?php echo (int) $datos['Edad']; ?>" readonly>
            </div>
            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" maxlength="20" required
                       value="<?php echo escapar_html($telefono); ?>">
            </div>
            <div class="campo">
                <label for="password">Nueva contraseña (opcional)</label>
                <input type="password" id="password" name="password" placeholder="Dejar vacía para conservarla">
            </div>
            <div class="campo">
                <label for="foto">Cambiar foto (opcional, JPG/PNG/WEBP, máx. 2 MB)</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <img class="miniatura-socio" src="../<?php echo escapar_html((string) $datos['Foto']); ?>"
                     alt="Foto actual">
            </div>
            <div class="campo-acciones">
                <button type="submit" class="boton boton-primario">Guardar cambios</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php
mostrar_pie('../');

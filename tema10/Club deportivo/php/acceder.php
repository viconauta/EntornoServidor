<?php
declare(strict_types=1);

require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_socios.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

$errores = [];
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = obtener_post_cadena('usuario');
    $password = obtener_post_cadena('password');
    $conexion = null;

    try {
        $conexion = conectar_bd();
        $socio = obtener_socio_por_usuario($conexion, $usuario);

        if ($socio !== null && password_verify($password, (string) $socio['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $socio['Id'];
            $_SESSION['nombre'] = (string) $socio['Nombre'];
            $_SESSION['rol'] = (int) $socio['Id'] === 0 ? 'administrador' : 'socio';

            header('Location: ../index.php');
            exit;
        }

        $errores[] = 'El usuario o la contraseña no son correctos.';
    } catch (mysqli_sql_exception $e) {
        $errores[] = 'No se ha podido comprobar el acceso en la base de datos.';
    } finally {
        cerrar_bd($conexion);
    }
}

mostrar_cabecera('Acceder', 'acceder', '../');
?>

<div class="cabecera-seccion">
    <h1>Acceder</h1>
    <p>Introduce tu usuario y contraseña para entrar en tu zona del club.</p>
</div>

<?php mostrar_mensajes_estado('', $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-form-acceso">
    <h2 id="titulo-form-acceso">Iniciar sesión</h2>
    <form class="formulario-rejilla" action="acceder.php" method="post">
        <div class="campo">
            <label for="usuario">Nombre de usuario</label>
            <input type="text" id="usuario" name="usuario" required
                   value="<?php echo escapar_html($usuario); ?>">
        </div>
        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="campo-acciones">
            <button type="submit" class="boton boton-primario">Acceder</button>
        </div>
    </form>
</section>

<?php
mostrar_pie('../');

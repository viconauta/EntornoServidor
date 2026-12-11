<?php
declare(strict_types=1);

require_once __DIR__ . '/funciones_comunes.php';
require_once __DIR__ . '/sesion.php';

function obtener_enlaces_menu(string $prefijo_ruta): array
{
    $prefijo_php = ($prefijo_ruta === '') ? 'php/' : '';

    $menu = [
        'inicio'      => ['texto' => 'Inicio',      'href' => $prefijo_ruta . 'index.php'],
        'servicios'   => ['texto' => 'Servicios',   'href' => $prefijo_php . 'servicios.php'],
        'testimonios' => ['texto' => 'Testimonios', 'href' => $prefijo_php . 'testimonios.php'],
    ];

    if (!isset($_SESSION['usuario_id'])) {
        $menu['acceder'] = ['texto' => 'Acceder', 'href' => $prefijo_php . 'acceder.php'];
    } elseif (es_administrador()) {
        $menu['socios'] = ['texto' => 'Socios', 'href' => $prefijo_php . 'socios.php'];
        $menu['noticias'] = ['texto' => 'Noticias', 'href' => $prefijo_php . 'noticias.php'];
        $menu['citas'] = ['texto' => 'Citas', 'href' => $prefijo_php . 'citas.php'];
    } else {
        $menu['noticias'] = ['texto' => 'Noticias', 'href' => $prefijo_php . 'noticias.php'];
        $menu['datos'] = ['texto' => 'Mis datos personales', 'href' => $prefijo_php . 'datos_personales.php'];
        $menu['mis_citas'] = ['texto' => 'Mis citas', 'href' => $prefijo_php . 'mis_citas.php'];
    }

    return $menu;
}

function mostrar_cabecera(string $titulo, string $seccion_activa, string $prefijo_ruta = ''): void
{
    $prefijo_php = ($prefijo_ruta === '') ? 'php/' : '';
    $menu = obtener_enlaces_menu($prefijo_ruta);
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapar_html($titulo); ?> - Club Deportivo Atlántida</title>
    <link rel="stylesheet" href="<?php echo escapar_html($prefijo_ruta); ?>estilos/estilos.css">
</head>
<body>
    <header class="cabecera-principal">
        <div class="contenedor cabecera-contenido">
            <a class="marca-club" href="<?php echo escapar_html($prefijo_ruta); ?>index.php">
                <span class="marca-icono" aria-hidden="true">CD</span>
                <span>
                    <strong>Club Deportivo Atlántida</strong>
                    <small>Gestión integral de socios, servicios y citas</small>
                </span>
            </a>

            <nav class="menu-principal" aria-label="Navegación principal">
                <ul>
                    <?php foreach ($menu as $clave => $enlace) : ?>
                        <li>
                            <a href="<?php echo escapar_html($enlace['href']); ?>"
                               class="<?php echo $seccion_activa === $clave ? 'activo' : ''; ?>">
                                <?php echo escapar_html($enlace['texto']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <?php if (isset($_SESSION['usuario_id'])) : ?>
                <a class="boton boton-secundario boton-pequeno"
                   href="<?php echo escapar_html($prefijo_php); ?>cerrar_sesion.php">
                    Cerrar sesión de <?php echo escapar_html((string) $_SESSION['nombre']); ?>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="contenedor zona-central">
    <?php
}

function mostrar_pie(string $prefijo_ruta = ''): void
{
    $menu = obtener_enlaces_menu($prefijo_ruta);
    ?>
    </main>

    <footer class="pie-principal">
        <div class="contenedor pie-contenido">
            <div>
                <strong>Club Deportivo Atlántida</strong>
                <p>Aplicación web de gestión interna en PHP 8.2+ y MySQL (DWES).</p>
            </div>
            <div class="pie-enlaces">
                <?php foreach ($menu as $enlace) : ?>
                    <a href="<?php echo escapar_html($enlace['href']); ?>">
                        <?php echo escapar_html($enlace['texto']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <p class="pie-copy">&copy; <?php echo date('Y'); ?> Club Deportivo Atlántida. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script src="<?php echo escapar_html($prefijo_ruta); ?>javascript/app.js"></script>
</body>
</html>
    <?php
}

function mostrar_mensajes_estado(string $mensaje_exito = '', array $errores = []): void
{
    if ($mensaje_exito !== '') : ?>
        <div class="alerta alerta-exito" role="status">
            <?php echo escapar_html($mensaje_exito); ?>
        </div>
    <?php endif;

    if (count($errores) > 0) : ?>
        <div class="alerta alerta-error" role="alert">
            <strong>Revisa los siguientes avisos:</strong>
            <ul>
                <?php foreach ($errores as $error) : ?>
                    <li><?php echo escapar_html($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif;
}

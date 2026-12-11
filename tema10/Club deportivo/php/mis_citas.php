<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_citas.php';

exigir_socio();

$conexion = null;
$errores = [];
$citas_por_dia = [];
$socio_id = (int) $_SESSION['usuario_id'];
$hoy = date('Y-m-d');
$anio_actual = (int) date('Y');
$mes_actual = (int) date('n');

$anio = obtener_get_entero('anio');
if ($anio === null || $anio < 2000 || $anio > 2100) {
    $anio = $anio_actual;
}
$mes = obtener_get_entero('mes');
if ($mes === null || $mes < 1 || $mes > 12) {
    $mes = $mes_actual;
}

$dia_seleccionado = obtener_get_cadena('dia');
if (
    !validar_fecha($dia_seleccionado)
    || (int) substr($dia_seleccionado, 0, 4) !== $anio
    || (int) substr($dia_seleccionado, 5, 2) !== $mes
) {
    if ($anio === $anio_actual && $mes === $mes_actual) {
        $dia_seleccionado = $hoy;
    } else {
        $dia_seleccionado = sprintf('%04d-%02d-01', $anio, $mes);
    }
}

try {
    $conexion = conectar_bd();
    $citas_mes = obtener_citas_mes_socio($conexion, $socio_id, $anio, $mes);
    foreach ($citas_mes as $cita) {
        $citas_por_dia[(string) $cita['Fecha']][] = $cita;
    }
    $citas_dia = obtener_citas_dia_socio($conexion, $socio_id, $dia_seleccionado);
} catch (mysqli_sql_exception $e) {
    $errores[] = 'No se han podido consultar tus citas.';
    $citas_dia = [];
} finally {
    cerrar_bd($conexion);
}

$marca_primer_dia = mktime(0, 0, 0, $mes, 1, $anio);
$dias_en_mes = (int) date('t', $marca_primer_dia);
$primer_dia_semana = (int) date('N', $marca_primer_dia);

$mes_anterior = $mes - 1;
$anio_anterior = $anio;
if ($mes_anterior < 1) {
    $mes_anterior = 12;
    $anio_anterior--;
}

$mes_siguiente = $mes + 1;
$anio_siguiente = $anio;
if ($mes_siguiente > 12) {
    $mes_siguiente = 1;
    $anio_siguiente++;
}

mostrar_cabecera('Mis citas', 'mis_citas', '../');
?>

<div class="cabecera-seccion">
    <h1>Mis citas</h1>
    <p>Consulta tus citas pasadas y futuras. Desde aquí no se pueden modificar ni cancelar.</p>
</div>

<?php mostrar_mensajes_estado('', $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-calendario-personal">
    <div class="calendario-cabecera">
        <div>
            <h2 id="titulo-calendario-personal">
                Calendario de <?php echo escapar_html(obtener_nombre_mes_es($mes) . ' ' . $anio); ?>
            </h2>
            <p class="subtitulo-bloque">Selecciona un día para consultar sus citas.</p>
        </div>
        <div class="calendario-controles">
            <a class="boton boton-secundario"
               href="mis_citas.php?anio=<?php echo $anio_anterior; ?>&mes=<?php echo $mes_anterior; ?>">&larr; Mes anterior</a>
            <a class="boton boton-secundario"
               href="mis_citas.php?anio=<?php echo $anio_actual; ?>&mes=<?php echo $mes_actual; ?>&dia=<?php echo escapar_html($hoy); ?>">Mes actual</a>
            <a class="boton boton-secundario"
               href="mis_citas.php?anio=<?php echo $anio_siguiente; ?>&mes=<?php echo $mes_siguiente; ?>">Mes siguiente &rarr;</a>
        </div>
    </div>

    <div class="tabla-contenedor">
        <table class="calendario-tabla">
            <thead>
                <tr>
                    <th>Lunes</th><th>Martes</th><th>Miércoles</th><th>Jueves</th>
                    <th>Viernes</th><th>Sábado</th><th>Domingo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php
                    $celda = 1;
                    for ($vacia = 1; $vacia < $primer_dia_semana; $vacia++) {
                        echo '<td class="celda-vacia"></td>';
                        $celda++;
                    }
                    for ($dia_num = 1; $dia_num <= $dias_en_mes; $dia_num++) :
                        $fecha_celda = sprintf('%04d-%02d-%02d', $anio, $mes, $dia_num);
                        $num_citas = isset($citas_por_dia[$fecha_celda]) ? count($citas_por_dia[$fecha_celda]) : 0;
                        $clases = 'celda-dia';
                        if ($fecha_celda === $hoy) {
                            $clases .= ' es-hoy';
                        }
                        if ($fecha_celda === $dia_seleccionado) {
                            $clases .= ' seleccionada';
                        }
                        if ($num_citas > 0) {
                            $clases .= ' tiene-citas';
                        }
                        ?>
                        <td class="<?php echo escapar_html($clases); ?>">
                            <a class="enlace-dia"
                               href="mis_citas.php?anio=<?php echo $anio; ?>&mes=<?php echo $mes; ?>&dia=<?php echo escapar_html($fecha_celda); ?>#detalle-dia">
                                <span class="numero-dia"><?php echo $dia_num; ?></span>
                                <?php if ($num_citas > 0) : ?>
                                    <span class="insignia-citas"><?php echo $num_citas; ?>
                                        <?php echo $num_citas === 1 ? 'cita' : 'citas'; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </td>
                        <?php
                        if ($celda % 7 === 0 && $dia_num < $dias_en_mes) {
                            echo '</tr><tr>';
                        }
                        $celda++;
                    endfor;
                    while (($celda - 1) % 7 !== 0) {
                        echo '<td class="celda-vacia"></td>';
                        $celda++;
                    }
                    ?>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<section id="detalle-dia" class="tarjeta" aria-labelledby="titulo-citas-dia">
    <div class="cabecera-bloque">
        <h2 id="titulo-citas-dia">Citas del día <?php echo escapar_html(formatear_fecha_es($dia_seleccionado)); ?></h2>
    </div>
    <?php if (count($citas_dia) === 0) : ?>
        <p class="texto-vacio">No tienes citas para el día seleccionado.</p>
    <?php else : ?>
        <div class="tabla-contenedor">
            <table class="tabla-datos">
                <thead><tr><th>Servicio</th><th>Fecha</th><th>Hora</th></tr></thead>
                <tbody>
                    <?php foreach ($citas_dia as $cita) : ?>
                        <tr>
                            <td><?php echo escapar_html((string) $cita['nombre_servicio']); ?></td>
                            <td><?php echo escapar_html(formatear_fecha_es((string) $cita['Fecha'])); ?></td>
                            <td><?php echo escapar_html(formatear_hora_corta((string) $cita['Hora'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

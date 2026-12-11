<?php
declare(strict_types=1);


require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/modelo_citas.php';
require_once __DIR__ . '/modelo_socios.php';
require_once __DIR__ . '/modelo_servicios.php';

exigir_administrador();

function mostrar_tabla_citas(array $lista_citas, int $anio_cal, int $mes_cal, string $dia_sel): void
{
    $hoy = date('Y-m-d');
    ?>
    <div class="tabla-contenedor">
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>Día</th>
                    <th>Hora</th>
                    <th>Socio</th>
                    <th>Teléfono</th>
                    <th>Servicio</th>
                    <th>Estado / Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista_citas as $cita) :
                    $fecha_cita = (string) $cita['Fecha'];
                    $hora_cita = (string) $cita['Hora'];
                    $cancelable = es_cita_cancelable($fecha_cita);
                    ?>
                    <tr>
                        <td><?php echo escapar_html(formatear_fecha_es($fecha_cita)); ?></td>
                        <td><strong><?php echo escapar_html(formatear_hora_corta($hora_cita)); ?></strong></td>
                        <td><?php echo escapar_html((string) $cita['nombre_socio']); ?></td>
                        <td><?php echo escapar_html((string) $cita['telefono_socio']); ?></td>
                        <td>
                            <?php echo escapar_html((string) $cita['nombre_servicio']); ?>
                            <small class="texto-secundario">
                                (<?php echo (int) $cita['duracion']; ?> min &middot;
                                <?php echo number_format((float) $cita['precio'], 2, ',', '.'); ?> &euro;)
                            </small>
                        </td>
                        <td>
                            <?php if ($cancelable) : ?>
                                <form class="form-inline js-confirmar-borrado" action="citas.php" method="post">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="socio" value="<?php echo (int) $cita['socio']; ?>">
                                    <input type="hidden" name="fecha" value="<?php echo escapar_html($fecha_cita); ?>">
                                    <input type="hidden" name="hora" value="<?php echo escapar_html($hora_cita); ?>">
                                    <input type="hidden" name="anio_cal" value="<?php echo $anio_cal; ?>">
                                    <input type="hidden" name="mes_cal" value="<?php echo $mes_cal; ?>">
                                    <input type="hidden" name="dia_sel" value="<?php echo escapar_html($dia_sel); ?>">
                                    <button type="submit" class="boton boton-peligro boton-pequeno">
                                        Cancelar cita
                                    </button>
                                </form>
                            <?php elseif ($fecha_cita === $hoy) : ?>
                                <span class="etiqueta-estado etiqueta-hoy">Hoy (sin antelación)</span>
                            <?php else : ?>
                                <span class="etiqueta-estado etiqueta-historico">Histórico</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

$conexion = null;
$socios = [];
$servicios = [];
$citas_mes = [];
$citas_por_dia = [];
$citas_dia_seleccionado = [];
$resultados_busqueda = [];
$errores = [];
$mensaje_exito = '';

$hoy = date('Y-m-d');
$anio_actual = (int) date('Y');
$mes_actual = (int) date('n');

$anio = obtener_get_entero('anio');
if ($anio === null) {
    $anio = $anio_actual;
}
$mes = obtener_get_entero('mes');
if ($mes === null) {
    $mes = $mes_actual;
}
if ($anio < 2000 || $anio > 2100) {
    $anio = $anio_actual;
}
if ($mes < 1 || $mes > 12) {
    $mes = $mes_actual;
}

$dia_seleccionado = obtener_get_cadena('dia');
if (!validar_fecha($dia_seleccionado)) {
    $dia_seleccionado = ($anio === $anio_actual && $mes === $mes_actual)
        ? $hoy
        : sprintf('%04d-%02d-01', $anio, $mes);
}

$criterio_busqueda = obtener_get_cadena('criterio', 'socio');
$valor_busqueda = obtener_get_cadena('valor');
$hay_busqueda = $valor_busqueda !== '';

$ok_get = obtener_get_cadena('ok');
$mensajes_ok = [
    'creada'    => 'Cita registrada correctamente.',
    'cancelada' => 'Cita futura cancelada y eliminada correctamente.',
];
if (isset($mensajes_ok[$ok_get])) {
    $mensaje_exito = $mensajes_ok[$ok_get];
}

$form_datos = [
    'socio'    => '',
    'servicio' => '',
    'fecha'    => $hoy,
    'hora'     => '10:00',
];

try {
    $conexion = conectar_bd();
    $socios = obtener_socios_desplegable($conexion);
    $servicios = obtener_servicios($conexion);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = obtener_post_cadena('accion');

        if ($accion === 'crear') {
            $socio_texto = obtener_post_cadena('socio');
            $servicio_texto = obtener_post_cadena('servicio');
            $fecha = obtener_post_cadena('fecha');
            $hora = obtener_post_cadena('hora');

            $socio_id = filter_var($socio_texto, FILTER_VALIDATE_INT);
            $servicio_id = filter_var($servicio_texto, FILTER_VALIDATE_INT);

            if ($socio_id === false || $socio_id <= 0 || obtener_socio_por_id($conexion, $socio_id) === null) {
                $errores[] = 'Debes seleccionar un socio válido.';
            }
            if ($servicio_id === false || $servicio_id <= 0 || obtener_servicio_por_id($conexion, $servicio_id) === null) {
                $errores[] = 'Debes seleccionar un servicio válido.';
            }
            if (!validar_fecha($fecha)) {
                $errores[] = 'La fecha de la cita no es válida.';
            } elseif ($fecha < $hoy) {
                $errores[] = 'No está permitido crear una cita en una fecha ya pasada.';
            }
            if (!validar_hora($hora)) {
                $errores[] = 'La hora de la cita no tiene un formato válido (HH:MM).';
            }

            if (count($errores) === 0 && is_int($socio_id) && is_int($servicio_id)) {
                $hora_bd = normalizar_hora_bd($hora);
                if (existe_cita_socio_fecha_hora($conexion, $socio_id, $fecha, $hora_bd)) {
                    $errores[] = 'Ese socio ya tiene otra cita asignada en la misma fecha y hora.';
                } else {
                    insertar_cita($conexion, $socio_id, $servicio_id, $fecha, $hora_bd);
                    $partes_fecha = explode('-', $fecha);
                    $anio_c = $partes_fecha[0];
                    $mes_c = $partes_fecha[1];
                    redirigir_prg(
                        'citas.php?anio=' . (int) $anio_c
                        . '&mes=' . (int) $mes_c
                        . '&dia=' . rawurlencode($fecha)
                        . '&ok=creada'
                    );
                }
            }

            $form_datos = [
                'socio'    => $socio_texto,
                'servicio' => $servicio_texto,
                'fecha'    => $fecha,
                'hora'     => $hora,
            ];
        } elseif ($accion === 'borrar') {
            $socio_id = filter_var(obtener_post_cadena('socio'), FILTER_VALIDATE_INT);
            $fecha = obtener_post_cadena('fecha');
            $hora = obtener_post_cadena('hora');
            $anio_ret = filter_var(obtener_post_cadena('anio_cal'), FILTER_VALIDATE_INT) ?: $anio_actual;
            $mes_ret = filter_var(obtener_post_cadena('mes_cal'), FILTER_VALIDATE_INT) ?: $mes_actual;
            $dia_ret = obtener_post_cadena('dia_sel');

            if ($socio_id === false || $socio_id <= 0 || !validar_fecha($fecha) || !validar_hora($hora)) {
                $errores[] = 'Datos no válidos para cancelar la cita.';
            } elseif (!es_cita_cancelable($fecha)) {
                $errores[] = 'Solo se pueden cancelar citas futuras con antelación hasta el día anterior (no pasadas ni del día actual).';
            } else {
                $hora_bd = normalizar_hora_bd($hora);
                $borradas = borrar_cita($conexion, $socio_id, $fecha, $hora_bd);
                if ($borradas > 0) {
                    $destino = 'citas.php?anio=' . $anio_ret . '&mes=' . $mes_ret;
                    if (validar_fecha($dia_ret)) {
                        $destino .= '&dia=' . rawurlencode($dia_ret);
                    }
                    $destino .= '&ok=cancelada';
                    redirigir_prg($destino);
                }
                $errores[] = 'No se pudo cancelar la cita indicada.';
            }
        }
    }

    // Cargar citas del mes visible en el calendario
    $citas_mes = obtener_citas_mes($conexion, $anio, $mes);
    foreach ($citas_mes as $cita) {
        $fecha_clave = (string) $cita['Fecha'];
        $citas_por_dia[$fecha_clave][] = $cita;
    }

    // Citas exactas del día seleccionado
    $citas_dia_seleccionado = obtener_citas_dia($conexion, $dia_seleccionado);

    // Si hay una búsqueda activa, validar y ejecutarla
    if ($hay_busqueda) {
        if (!in_array($criterio_busqueda, ['socio', 'servicio', 'fecha'], true)) {
            $errores[] = 'Criterio de búsqueda de citas no válido.';
        } elseif ($criterio_busqueda === 'fecha' && !validar_fecha($valor_busqueda)) {
            $errores[] = 'Para buscar por fecha debes usar el formato YYYY-MM-DD (ejemplo: ' . $hoy . ').';
        } else {
            $resultados_busqueda = buscar_citas($conexion, $criterio_busqueda, $valor_busqueda);
        }
    }
} catch (mysqli_sql_exception $e) {
    $errores[] = 'Error en la base de datos al gestionar las citas.';
} finally {
    cerrar_bd($conexion);
}

// Cálculos del calendario mensual (lunes = 1 ... domingo = 7)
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

mostrar_cabecera('Citas', 'citas', '../');
?>

<div class="cabecera-seccion">
    <h1>Agenda y Gestión de Citas</h1>
    <p>Consulta el calendario mensual, revisa las citas de cada día, reserva nuevas citas o cancela citas futuras con antelación.</p>
</div>

<?php mostrar_mensajes_estado($mensaje_exito, $errores); ?>

<section class="tarjeta" aria-labelledby="titulo-calendario">
    <div class="calendario-cabecera">
        <div>
            <h2 id="titulo-calendario">
                Calendario de <?php echo escapar_html(obtener_nombre_mes_es($mes) . ' ' . $anio); ?>
            </h2>
            <p class="subtitulo-bloque">Pulsa sobre cualquier día para ver sus citas exactas debajo del calendario.</p>
        </div>

        <div class="calendario-controles">
            <a class="boton boton-secundario"
               href="citas.php?anio=<?php echo $anio_anterior; ?>&mes=<?php echo $mes_anterior; ?>">&larr; Mes anterior</a>
            <a class="boton boton-secundario"
               href="citas.php?anio=<?php echo $anio_actual; ?>&mes=<?php echo $mes_actual; ?>&dia=<?php echo escapar_html($hoy); ?>">Mes actual</a>
            <a class="boton boton-secundario"
               href="citas.php?anio=<?php echo $anio_siguiente; ?>&mes=<?php echo $mes_siguiente; ?>">Mes siguiente &rarr;</a>
        </div>
    </div>

    <form class="calendario-salto" action="citas.php" method="get">
        <label for="salto-mes">Ir a mes:</label>
        <select id="salto-mes" name="mes">
            <?php for ($m = 1; $m <= 12; $m++) : ?>
                <option value="<?php echo $m; ?>" <?php echo $m === $mes ? 'selected' : ''; ?>>
                    <?php echo escapar_html(obtener_nombre_mes_es($m)); ?>
                </option>
            <?php endfor; ?>
        </select>
        <label for="salto-anio">Año:</label>
        <input type="number" id="salto-anio" name="anio" min="2000" max="2100" value="<?php echo $anio; ?>">
        <button type="submit" class="boton boton-primario boton-pequeno">Ver mes</button>
    </form>

    <div class="tabla-contenedor">
        <table class="calendario-tabla">
            <thead>
                <tr>
                    <th>Lunes</th>
                    <th>Martes</th>
                    <th>Miércoles</th>
                    <th>Jueves</th>
                    <th>Viernes</th>
                    <th>Sábado</th>
                    <th>Domingo</th>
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
                        $citas_del_dia = isset($citas_por_dia[$fecha_celda])
                            ? $citas_por_dia[$fecha_celda]
                            : [];
                        $num_citas = count($citas_del_dia);

                        $clases = ['celda-dia'];
                        if ($fecha_celda === $hoy) {
                            $clases[] = 'es-hoy';
                        }
                        if ($fecha_celda === $dia_seleccionado) {
                            $clases[] = 'seleccionada';
                        }
                        if ($num_citas > 0) {
                            $clases[] = 'tiene-citas';
                        }
                        ?>
                        <td class="<?php echo implode(' ', $clases); ?>">
                            <a class="enlace-dia"
                               href="citas.php?anio=<?php echo $anio; ?>&mes=<?php echo $mes; ?>&dia=<?php echo escapar_html($fecha_celda); ?>#detalle-dia">
                                <span class="numero-dia"><?php echo $dia_num; ?></span>
                                <?php if ($num_citas > 0) : ?>
                                    <span class="insignia-citas">
                                        <?php echo $num_citas; ?> <?php echo $num_citas === 1 ? 'cita' : 'citas'; ?>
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
        <h2 id="titulo-citas-dia">
            Citas del día <?php echo escapar_html(formatear_fecha_es($dia_seleccionado)); ?>
            (<?php echo count($citas_dia_seleccionado); ?>)
        </h2>
        <p class="subtitulo-bloque">
            Solo se permiten cancelaciones hasta el día anterior a la cita. Las citas de hoy o pasadas no se pueden borrar.
        </p>
    </div>

    <?php if (count($citas_dia_seleccionado) === 0) : ?>
        <p class="texto-vacio">No hay citas programadas para el día seleccionado.</p>
    <?php else : ?>
        <?php mostrar_tabla_citas($citas_dia_seleccionado, $anio, $mes, $dia_seleccionado); ?>
    <?php endif; ?>
</section>

<section class="tarjeta" aria-labelledby="titulo-nueva-cita">
    <h2 id="titulo-nueva-cita">Asignar nueva cita</h2>

    <?php if (count($socios) === 0 || count($servicios) === 0) : ?>
        <p class="texto-vacio">Debe existir al menos un socio y un servicio registrado para crear citas.</p>
    <?php else : ?>
        <form class="formulario-rejilla" action="citas.php?anio=<?php echo $anio; ?>&mes=<?php echo $mes; ?>" method="post">
            <input type="hidden" name="accion" value="crear">

            <div class="campo">
                <label for="cita-socio">Socio</label>
                <select id="cita-socio" name="socio" required>
                    <option value="">-- Selecciona un socio --</option>
                    <?php foreach ($socios as $socio) : ?>
                        <option value="<?php echo (int) $socio['Id']; ?>"
                            <?php echo $form_datos['socio'] === (string) $socio['Id'] ? 'selected' : ''; ?>>
                            <?php echo escapar_html((string) $socio['Nombre'] . ' (' . (string) $socio['Teléfono'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="cita-servicio">Servicio</label>
                <select id="cita-servicio" name="servicio" required>
                    <option value="">-- Selecciona un servicio --</option>
                    <?php foreach ($servicios as $servicio) : ?>
                        <option value="<?php echo (int) $servicio['Id']; ?>"
                            <?php echo $form_datos['servicio'] === (string) $servicio['Id'] ? 'selected' : ''; ?>>
                            <?php echo escapar_html((string) $servicio['Descripción'] . ' (' . (int) $servicio['Duración'] . ' min)'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="cita-fecha">Fecha (no puede ser pasada)</label>
                <input type="date" id="cita-fecha" name="fecha" min="<?php echo escapar_html($hoy); ?>" required
                       value="<?php echo escapar_html($form_datos['fecha']); ?>">
            </div>

            <div class="campo">
                <label for="cita-hora">Hora</label>
                <input type="time" id="cita-hora" name="hora" required
                       value="<?php echo escapar_html($form_datos['hora']); ?>">
            </div>

            <div class="campo-acciones">
                <button type="submit" class="boton boton-primario">Registrar cita</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="tarjeta" aria-labelledby="titulo-buscador-citas">
    <h2 id="titulo-buscador-citas">Buscar citas</h2>
    <form class="barra-busqueda" action="citas.php#resultados-busqueda" method="get">
        <input type="hidden" name="anio" value="<?php echo $anio; ?>">
        <input type="hidden" name="mes" value="<?php echo $mes; ?>">

        <label class="etiqueta-oculta" for="criterio-cita">Buscar por</label>
        <select id="criterio-cita" name="criterio">
            <option value="socio" <?php echo $criterio_busqueda === 'socio' ? 'selected' : ''; ?>>Nombre del socio</option>
            <option value="servicio" <?php echo $criterio_busqueda === 'servicio' ? 'selected' : ''; ?>>Servicio contratado</option>
            <option value="fecha" <?php echo $criterio_busqueda === 'fecha' ? 'selected' : ''; ?>>Fecha (YYYY-MM-DD)</option>
        </select>

        <label class="etiqueta-oculta" for="valor-cita">Término de búsqueda</label>
        <input type="<?php echo $criterio_busqueda === 'fecha' ? 'date' : 'text'; ?>"
               id="valor-cita" name="valor"
               placeholder="Escribe nombre, servicio o YYYY-MM-DD..."
               value="<?php echo escapar_html($valor_busqueda); ?>">

        <button type="submit" class="boton boton-primario">Buscar cita</button>
        <?php if ($hay_busqueda) : ?>
            <a class="boton boton-secundario" href="citas.php?anio=<?php echo $anio; ?>&mes=<?php echo $mes; ?>">Limpiar búsqueda</a>
        <?php endif; ?>
    </form>

    <?php if ($hay_busqueda && count($errores) === 0) : ?>
        <div id="resultados-busqueda" class="bloque-resultados">
            <h3>Resultados de la búsqueda (<?php echo count($resultados_busqueda); ?>)</h3>
            <?php if (count($resultados_busqueda) === 0) : ?>
                <p class="texto-vacio">No se han encontrado citas que coincidan con la búsqueda.</p>
            <?php else : ?>
                <?php mostrar_tabla_citas($resultados_busqueda, $anio, $mes, $dia_seleccionado); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php
mostrar_pie('../');

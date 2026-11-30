<?php
// Define una función para escapar valores dinámicos antes de mostrarlos en la página.
$escaparTablero = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita interpretar datos de la base como marcado.
// Normaliza el conjunto de columnas para que la vista no dependa de valores externos.
$columnasTablero = [ // Asocia cada valor real del ENUM con su etiqueta y color de interfaz.
    'POR_ASIGNAR' => ['etiqueta' => 'Asignado', 'color' => 'primary', 'icono' => '🔵'], // Traduce el estado real de nueva asignación a la etiqueta funcional.
    'EN_CAMINO' => ['etiqueta' => 'En ruta', 'color' => 'warning', 'icono' => '🟡'], // Traduce el estado EN_CAMINO del esquema existente.
    'ENTREGADO' => ['etiqueta' => 'Entregado', 'color' => 'success', 'icono' => '🟢'], // Presenta las entregas completadas en verde.
    'NO_ENTREGADO' => ['etiqueta' => 'No entregado', 'color' => 'danger', 'icono' => '🔴'], // Presenta las entregas fallidas en rojo.
]; // Finaliza la configuración fija de las cuatro columnas.
// Normaliza los registros agrupados que entrega el controlador.
$entregasEstadoVista = isset($entregasPorEstado) && is_array($entregasPorEstado) ? $entregasPorEstado : []; // Mantiene una estructura vacía válida.
// Normaliza los repartidores disponibles para filtrar el tablero.
$repartidoresEstadoVista = isset($repartidoresDisponibles) && is_array($repartidoresDisponibles) ? $repartidoresDisponibles : []; // Evita advertencias en el selector.
// Conserva la sesión validada que utiliza el menú lateral común.
$sesionTableroVista = isset($usuarioSesion) && is_array($usuarioSesion) ? $usuarioSesion : []; // Usa únicamente la identidad de sesión.
// Calcula el total de entregas en todas las columnas para el aviso de estado vacío.
$totalEntregasVista = array_sum(array_map(static fn (array $entregas): int => count($entregas), $entregasEstadoVista)); // Resume todos los grupos conocidos.
?>
<!-- Declara el documento HTML5 del tablero de entregas. -->
<!DOCTYPE html>
<!-- Establece el idioma de la pantalla en español. -->
<html lang="es">
<!-- Inicia la cabecera con metadatos y archivos comunes del sistema. -->
<head>
    <!-- Define la codificación de caracteres para el contenido en español. -->
    <meta charset="UTF-8">
    <!-- Adapta el tablero a teléfonos, tabletas y escritorio. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Describe la vista de seguimiento de entregas. -->
    <meta name="description" content="Monitorea el estado de las entregas y filtra por fecha o repartidor.">
    <!-- Define un color cálido para la interfaz del navegador. -->
    <meta name="theme-color" content="#FAF7F2">
    <!-- Presenta el nombre de la pantalla en la pestaña del navegador. -->
    <title>Estado de entregas | El Puerquito Digital</title>
    <!-- Carga Bootstrap 5.3 para la cuadrícula Kanban, filtros y tarjetas. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Reutiliza el layout y los estilos de las pantallas administrativas existentes. -->
    <link href="assets/css/empleados.css" rel="stylesheet">
    <!-- Mantiene la paleta cálida actual del sistema. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Aplica el color azul propio del estado asignado en el tablero. -->
    <link href="assets/css/distribucion.css?v=estado-asignado-azul-1" rel="stylesheet">
    <!-- Carga el comportamiento compartido de navegación lateral. -->
    <script src="assets/js/navegacion.js?v=menu-persistente-2" defer></script>
    <!-- Carga el comportamiento externo de filtros del módulo de distribución. -->
    <script src="assets/js/distribucion.js" defer></script>
<!-- Finaliza la cabecera del documento. -->
</head>
<!-- Inicia la página con el fondo común del sistema. -->
<body class="pagina-empleados">
    <!-- Conserva la estructura compartida de barra lateral y contenido. -->
    <div class="contenedor-empleados d-flex min-vh-100">
        <!-- Reutiliza la navegación lateral fija de los módulos existentes. -->
        <aside class="barra-empleados d-flex flex-column p-3" aria-label="Navegación del sistema">
            <!-- Conserva el enlace de marca hacia el inicio. -->
            <a class="marca-empleados d-flex align-items-center gap-3 text-decoration-none" href="index.php" aria-label="El Güero, inicio">
                <!-- Presenta el logotipo existente. -->
                <img class="logo-sistema" src="assets/logoPIG.png" alt="Logotipo de El Güero">
                <!-- Agrupa el nombre comercial y su descriptor. -->
                <span class="d-flex flex-column">
                    <!-- Muestra la marca principal del sistema. -->
                    <span class="fw-bold">El Güero</span>
                    <!-- Conserva el descriptor de marca existente. -->
                    <span class="small text-secondary">Tocinería · Sistema</span>
                <!-- Cierra el bloque textual. -->
                </span>
            <!-- Cierra el enlace de marca. -->
            </a>
            <!-- Conserva el enlace de inicio de la navegación. -->
            <a class="enlace-inicio-navegacion" href="index.php" aria-label="Ir a la pantalla principal">⌂ <span>Inicio</span></a>
            <!-- Incluye el menú lateral compartido sin modificar su contenido existente. -->
            <?php require dirname(__DIR__) . '/partials/menu_lateral.php'; ?>
            <!-- Muestra los datos de sesión al pie de la barra lateral. -->
            <div class="sesion-empleado d-flex align-items-center gap-2 mt-auto pt-3 border-top">
                <!-- Agrupa el identificador de usuario y el rol. -->
                <span class="d-flex flex-column overflow-hidden">
                    <!-- Escapa el usuario autenticado antes de insertarlo en el HTML. -->
                    <span class="small fw-semibold text-truncate"><?= $escaparTablero((string) ($sesionTableroVista['usuario'] ?? 'Usuario')) ?></span>
                    <!-- Escapa el rol para presentarlo como texto. -->
                    <span class="small text-secondary"><?= $escaparTablero((string) ($sesionTableroVista['rol'] ?? '')) ?></span>
                <!-- Cierra la identidad de sesión. -->
                </span>
                <!-- Conserva el enlace de cierre de sesión del sistema. -->
                <a class="btn btn-sm btn-outline-secondary enlace-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Cerrar sesión</a>
            <!-- Cierra el pie de la barra lateral. -->
            </div>
        <!-- Cierra la navegación lateral. -->
        </aside>
        <!-- Inicia el área de trabajo con espaciado adaptable. -->
        <main class="contenido-empleados flex-grow-1 p-3 p-md-4 p-xl-5">
            <!-- Presenta la ubicación y el propósito del tablero. -->
            <header class="encabezado-productos mb-4">
                <!-- Indica la sección actual en la navegación descriptiva. -->
                <p class="miga-pan text-secondary small mb-2">Distribución / Estado de entregas</p>
                <!-- Nombra el tablero para personal de distribución. -->
                <h1 class="h2 fw-bold mb-2">Estado de entregas</h1>
                <!-- Explica los filtros disponibles. -->
                <p class="text-secondary mb-0">Consulta las asignaciones por fecha y repartidor.</p>
                <!-- Facilita la navegación entre las dos pantallas del módulo sin alterar el menú compartido existente. -->
                <nav class="d-flex flex-wrap gap-2 mt-3" aria-label="Navegación de distribución">
                    <!-- Enlaza a la selección de pedidos y repartidor. -->
                    <a class="btn btn-sm btn-outline-success" href="index.php?c=distribucion&amp;a=asignar">Asignar pedidos</a>
                    <!-- Indica que el tablero es la pantalla activa. -->
                    <a class="btn btn-sm btn-success" href="index.php?c=distribucion&amp;a=estado" aria-current="page">Estado de entregas</a>
                <!-- Cierra la navegación interna del módulo. -->
                </nav>
            <!-- Cierra el encabezado del tablero. -->
            </header>
            <!-- Permite filtrar el tablero por fecha de asignación y repartidor. -->
            <form class="card border-0 shadow-sm rounded-4 mb-4" action="index.php" method="get" data-filtros-tablero>
                <!-- Conserva el controlador y acción en el envío GET de filtros. -->
                <input type="hidden" name="c" value="distribucion">
                <input type="hidden" name="a" value="estado">
                <!-- Distribuye los filtros en una cuadrícula adaptable. -->
                <div class="card-body row g-3 align-items-end">
                    <!-- Reserva media anchura para el selector de fecha en pantallas medianas. -->
                    <div class="col-12 col-md-5">
                        <!-- Asocia una etiqueta al control de fecha. -->
                        <label class="form-label fw-semibold" for="filtro-fecha">Fecha de asignación</label>
                        <!-- Filtra con un campo fecha compatible con el navegador. -->
                        <input class="form-control rounded-3" id="filtro-fecha" type="date" name="fecha" value="<?= $escaparTablero((string) ($fechaSeleccionada ?? '')) ?>" data-filtro-fecha>
                    <!-- Cierra el campo de fecha. -->
                    </div>
                    <!-- Reserva espacio para filtrar por repartidor. -->
                    <div class="col-12 col-md-5">
                        <!-- Asocia la etiqueta al selector de repartidor. -->
                        <label class="form-label fw-semibold" for="filtro-repartidor">Repartidor</label>
                        <!-- Permite elegir un repartidor o consultar el tablero completo. -->
                        <select class="form-select rounded-3" id="filtro-repartidor" name="id_repartidor" data-filtro-repartidor>
                            <!-- Presenta la opción general cuando no hay un filtro por repartidor. -->
                            <option value="0" <?= (int) ($repartidorSeleccionado ?? 0) === 0 ? 'selected' : '' ?>>Todos los repartidores</option>
                            <!-- Recorre los repartidores activos disponibles para el filtro. -->
                            <?php foreach ($repartidoresEstadoVista as $repartidorEstadoVista): ?>
                                <!-- Normaliza el identificador del repartidor como entero. -->
                                <?php $idRepartidorEstadoVista = (int) ($repartidorEstadoVista['id_empleado'] ?? 0); ?>
                                <!-- Selecciona el valor activo y escapa el nombre mostrado. -->
                                <option value="<?= $idRepartidorEstadoVista ?>" <?= (int) ($repartidorSeleccionado ?? 0) === $idRepartidorEstadoVista ? 'selected' : '' ?>><?= $escaparTablero((string) ($repartidorEstadoVista['nombre_completo'] ?? 'Repartidor')) ?></option>
                            <!-- Continúa con el siguiente repartidor del listado. -->
                            <?php endforeach; ?>
                        <!-- Cierra las opciones del filtro de repartidor. -->
                        </select>
                    <!-- Cierra el selector del filtro de repartidor. -->
                    </div>
                    <!-- Reserva espacio para actualizar los resultados. -->
                    <div class="col-12 col-md-2 d-grid">
                        <!-- Envía los filtros mediante GET para permitir compartir o recargar la consulta. -->
                        <button class="btn btn-success rounded-3" type="submit" data-actualizar-tablero>Actualizar</button>
                    <!-- Cierra el contenedor del botón. -->
                    </div>
                <!-- Cierra el cuerpo de los filtros. -->
                </div>
            <!-- Cierra el formulario de filtros. -->
            </form>
            <!-- Informa cuando el filtro no encontró registros de distribución. -->
            <?php if ($totalEntregasVista === 0): ?>
                <!-- Comunica de forma neutral que no hay entregas pendientes. -->
                <div class="estado-vacio" role="status">Sin entregas pendientes</div>
            <!-- Cierra el aviso condicional de lista vacía. -->
            <?php endif; ?>
            <!-- Apila las secciones de estado para ocupar el ancho completo de la pantalla. -->
            <div class="d-flex flex-column gap-4" data-tablero-entregas>
                <!-- Recorre exclusivamente las columnas de estado definidas por la vista. -->
                <?php foreach ($columnasTablero as $estadoColumna => $configuracionColumna): ?>
                    <!-- Recupera los registros agrupados para la columna actual. -->
                    <?php $entregasColumnaVista = $entregasEstadoVista[$estadoColumna] ?? []; ?>
                    <!-- Extiende cada seccion de estado a todo el ancho disponible. -->
                    <section class="w-100" aria-labelledby="titulo-estado-<?= $escaparTablero(strtolower($estadoColumna)) ?>">
                        <!-- Marca cada columna con un borde del color asociado a su estado. -->
                        <div class="card w-100 border-0 border-top border-4 border-<?= $escaparTablero($configuracionColumna['color']) ?> <?= $estadoColumna === 'POR_ASIGNAR' ? 'estado-asignado-azul' : '' ?> shadow-sm rounded-4">
                            <!-- Presenta etiqueta y contador en la cabecera de la columna. -->
                            <div class="card-header bg-white border-0 rounded-top-4 p-3">
                                <!-- Distribuye el rótulo y el conteo de entregas. -->
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <!-- Nombra la columna con color y etiqueta accesible. -->
                                    <h2 class="h6 fw-bold mb-0" id="titulo-estado-<?= $escaparTablero(strtolower($estadoColumna)) ?>"><span aria-hidden="true"><?= $escaparTablero($configuracionColumna['icono']) ?></span> <?= $escaparTablero($configuracionColumna['etiqueta']) ?></h2>
                                    <!-- Muestra la cantidad de tarjetas dentro del estado. -->
                                    <span class="badge rounded-pill text-bg-<?= $escaparTablero($configuracionColumna['color']) ?> <?= $estadoColumna === 'POR_ASIGNAR' ? 'insignia-asignado-azul' : '' ?>"><?= count($entregasColumnaVista) ?></span>
                                <!-- Cierra la fila del encabezado de columna. -->
                                </div>
                            <!-- Cierra la cabecera de columna. -->
                            </div>
                            <!-- Inicia el listado de tarjetas correspondiente a este estado. -->
                            <div class="card-body p-3 pt-0">
                                <!-- Recorre entregas ya agrupadas por el controlador. -->
                                <?php foreach ($entregasColumnaVista as $entregaColumnaVista): ?>
                                    <!-- Convierte la fecha de asignación a formato legible si es válida. -->
                                    <?php $marcaAsignacionVista = strtotime((string) ($entregaColumnaVista['fecha_asignacion'] ?? '')); ?>
                                    <!-- Define una etiqueta de reemplazo para fechas que no se puedan interpretar. -->
                                    <?php $horaAsignacionVista = $marcaAsignacionVista === false ? 'Hora no disponible' : date('d/m/Y H:i', $marcaAsignacionVista); ?>
                                    <!-- Separa la ruta fotografica del nombre de quien recibio el pedido. -->
                                    <?php $evidenciaTextoVista = trim((string) ($entregaColumnaVista['evidencia_entrega_url'] ?? '')); ?>
                                    <!-- Conserva por separado el archivo y la confirmacion de recepcion. -->
                                    <?php $partesEvidenciaVista = explode('; Recibio: ', $evidenciaTextoVista, 2); ?>
                                    <!-- Solo permite abrir archivos locales con el nombre generado por el sistema. -->
                                    <?php $rutaEvidenciaVista = preg_match('#^uploads/evidencias/evidencia_PED_[0-9]+_[0-9]{8}_[0-9]{6}_[a-f0-9]{12}\\.(?:jpg|png|webp)$#i', trim($partesEvidenciaVista[0] ?? '')) === 1 ? trim($partesEvidenciaVista[0]) : ''; ?>
                                    <!-- Extrae el nombre de quien recibio sin modificar el dato almacenado. -->
                                    <?php $recibioEvidenciaVista = trim((string) ($partesEvidenciaVista[1] ?? '')); ?>
                                    <!-- Presenta una tarjeta compacta con folio, cliente, repartidor y hora. -->
                                    <article class="card border-0 border-start border-4 border-<?= $escaparTablero($configuracionColumna['color']) ?> bg-light-subtle rounded-3 mb-3">
                                        <!-- Presenta los datos de seguimiento de la entrega. -->
                                        <div class="card-body row g-3 align-items-center p-3">
                                            <!-- Agrupa folio, cliente y hora en la primera columna adaptable. -->
                                            <div class="col-12 col-lg-5">
                                                <!-- Escapa el folio visible de la venta. -->
                                                <h3 class="h6 fw-bold mb-2">Pedido #<?= $escaparTablero((string) ($entregaColumnaVista['folio_nota'] ?? $entregaColumnaVista['id_pedido'] ?? '')) ?></h3>
                                                <!-- Escapa el nombre del cliente. -->
                                                <p class="small mb-1"><span class="fw-semibold">Cliente:</span> <?= $escaparTablero((string) ($entregaColumnaVista['nombre_razonsocial'] ?? 'Cliente no disponible')) ?></p>
                                                <!-- Escapa la fecha y hora presentada en formato local. -->
                                                <p class="small text-secondary mb-0"><span class="fw-semibold">Asignacion:</span> <?= $escaparTablero($horaAsignacionVista) ?></p>
                                                <!-- Muestra quien recibio cuando la evidencia incluye ese dato. -->
                                                <?php if ($estadoColumna === 'ENTREGADO' && $recibioEvidenciaVista !== ''): ?>
                                                    <!-- Escapa el nombre antes de presentarlo en la interfaz. -->
                                                    <p class="small mt-2 mb-0"><span class="badge text-bg-success">Recibio: <?= $escaparTablero($recibioEvidenciaVista) ?></span></p>
                                                <!-- Cierra la presentacion opcional de quien recibio. -->
                                                <?php endif; ?>
                                            <!-- Cierra la columna de datos principales. -->
                                            </div>
                                            <!-- Mantiene los datos del repartidor en una columna independiente. -->
                                            <div class="col-12 col-lg-4">
                                                <!-- Escapa el nombre del repartidor asignado. -->
                                                <p class="small mb-0"><span class="fw-semibold">Repartidor:</span> <?= $escaparTablero((string) ($entregaColumnaVista['nombre_repartidor'] ?? 'Sin repartidor')) ?></p>
                                            <!-- Cierra la columna del repartidor. -->
                                            </div>
                                            <!-- Reserva la columna final para las acciones de seguimiento. -->
                                            <div class="col-12 col-lg-3 d-flex justify-content-lg-end">
                                                <!-- Ofrece la fotografia solo para entregas completadas con una ruta valida. -->
                                                <?php if ($estadoColumna === 'ENTREGADO' && $rutaEvidenciaVista !== ''): ?>
                                                    <!-- Abre la fotografia sin permitir acceso al contexto de origen. -->
                                                    <a class="btn btn-sm btn-outline-success" href="<?= $escaparTablero($rutaEvidenciaVista) ?>" target="_blank" rel="noopener noreferrer" aria-label="Ver evidencia fotografica del pedido <?= $escaparTablero((string) ($entregaColumnaVista['folio_nota'] ?? $entregaColumnaVista['id_pedido'] ?? '')) ?>">&#128247; Ver evidencia</a>
                                                <!-- Cierra la accion condicional de visualizacion. -->
                                                <?php endif; ?>
                                            <!-- Cierra la columna de acciones. -->
                                            </div>
                                        <!-- Cierra la fila de datos de la tarjeta. -->
                                        </div>
                                    <!-- Cierra la tarjeta compacta. -->
                                    </article>
                                <!-- Continúa con la siguiente entrega del estado actual. -->
                                <?php endforeach; ?>
                                <!-- Explica que una columna individual no tiene tarjetas bajo el filtro actual. -->
                                <?php if ($entregasColumnaVista === []): ?>
                                    <!-- Presenta un estado vacío discreto dentro de la columna. -->
                                    <p class="small text-secondary text-center py-3 mb-0">Sin pedidos</p>
                                <!-- Cierra el estado vacío individual. -->
                                <?php endif; ?>
                            <!-- Cierra el cuerpo de la columna. -->
                            </div>
                        <!-- Cierra la tarjeta-columna del tablero. -->
                        </div>
                    <!-- Cierra la columna responsiva. -->
                    </section>
                <!-- Continúa con el siguiente estado conocido. -->
                <?php endforeach; ?>
            <!-- Cierra la cuadrícula de cuatro estados. -->
            </div>
        <!-- Cierra el área principal del tablero. -->
        </main>
    <!-- Cierra el layout compartido de navegación y contenido. -->
    </div>
<!-- Cierra el cuerpo del documento. -->
</body>
<!-- Finaliza el documento HTML. -->
</html>

<?php
// Define una función de escape para mostrar datos de base de datos y sesión como texto seguro.
$escaparDistribucion = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita que datos dinámicos se interpreten como HTML.
// Normaliza la lista de pedidos para que la vista siempre pueda recorrerla.
$pedidosAsignacionVista = isset($pedidosTerminados) && is_array($pedidosTerminados) ? $pedidosTerminados : []; // Mantiene un estado vacío consistente.
// Normaliza la lista de repartidores disponibles para el selector.
$repartidoresAsignacionVista = isset($repartidoresDisponibles) && is_array($repartidoresDisponibles) ? $repartidoresDisponibles : []; // Evita advertencias si no hay resultados.
// Conserva la identidad y el rol que validó el controlador.
$sesionDistribucionVista = isset($usuarioSesion) && is_array($usuarioSesion) ? $usuarioSesion : []; // Reutiliza la sesión sin confiar en la URL.
// Recupera el mensaje temporal de la última asignación.
$mensajeAsignacionVista = isset($mensajeDistribucion) ? (string) $mensajeDistribucion : ''; // Deja el área de aviso vacía en la primera visita.
// Limita la clase de alerta a los dos resultados previstos.
$tipoAlertaAsignacionVista = isset($tipoAlertaDistribucion) && $tipoAlertaDistribucion === 'success' ? 'success' : 'danger'; // No permite controlar clases con valores externos.
?>
<!-- Declara el documento HTML5 de asignación de pedidos. -->
<!DOCTYPE html>
<!-- Establece el idioma de la pantalla en español. -->
<html lang="es">
<!-- Inicia la cabecera con metadatos y recursos compartidos. -->
<head>
    <!-- Define la codificación de caracteres para el contenido en español. -->
    <meta charset="UTF-8">
    <!-- Adapta la cuadrícula de Bootstrap a teléfonos y tabletas. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Describe la función de la pantalla para navegadores y buscadores. -->
    <meta name="description" content="Asigna pedidos preparados a repartidores disponibles.">
    <!-- Define un color cálido para la interfaz del navegador. -->
    <meta name="theme-color" content="#FAF7F2">
    <!-- Presenta un título específico para la pantalla. -->
    <title>Asignar pedidos | El Puerquito Digital</title>
    <!-- Carga Bootstrap 5.3 para la cuadrícula, tarjetas, formularios y avisos. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Reutiliza el layout y las superficies de las pantallas administrativas existentes. -->
    <link href="assets/css/empleados.css" rel="stylesheet">
    <!-- Reutiliza la paleta cálida existente en lugar de crear una nueva identidad visual. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Carga el comportamiento compartido de navegación lateral desde un archivo independiente. -->
    <script src="assets/js/navegacion.js?v=menu-persistente-2" defer></script>
    <!-- Carga el conteo y validaciones visuales de distribución sin JavaScript en línea. -->
    <script src="assets/js/distribucion.js" defer></script>
<!-- Finaliza la cabecera del documento. -->
</head>
<!-- Inicia la página con el fondo común del sistema. -->
<body class="pagina-empleados">
    <!-- Conserva la estructura de navegación lateral y contenido de los módulos existentes. -->
    <div class="contenedor-empleados d-flex min-vh-100">
        <?php require dirname(__DIR__) . '/partials/barra_superior_movil.php'; ?>
        <!-- Reutiliza la barra lateral fija del sistema. -->
        <aside class="barra-empleados d-flex flex-column" id="barraLateralModulo" aria-label="Navegación del sistema">
            <!-- Mantiene un acceso a inicio desde la marca comercial. -->
            <a class="marca-empleados d-flex align-items-center gap-3 text-decoration-none" href="index.php" aria-label="El Güero, inicio">
                <!-- Presenta el logotipo que ya utiliza el sistema. -->
                <img class="logo-sistema" src="assets/logoPIG.png" alt="Logotipo de El Güero">
                <!-- Agrupa el nombre y descriptor comercial en la marca. -->
                <span class="d-flex flex-column">
                    <!-- Muestra el nombre comercial de la tocinería. -->
                    <span class="fw-bold">El Güero</span>
                    <!-- Mantiene el descriptor visible en las demás pantallas. -->
                    <span class="small text-secondary">Tocinería · Sistema</span>
                <!-- Cierra el bloque textual de la marca. -->
                </span>
            <!-- Cierra el enlace de marca. -->
            </a>
            <!-- Conserva el enlace de inicio empleado por la navegación compartida. -->
            <a class="enlace-inicio-navegacion" href="index.php" aria-label="Ir a la pantalla principal">⌂ <span>Inicio</span></a>
            <!-- Incluye el menú lateral existente sin alterar su archivo compartido. -->
            <?php require dirname(__DIR__) . '/partials/menu_lateral.php'; ?>
            <!-- Presenta el nombre y el rol guardados en la sesión autenticada. -->
            <div class="sesion-empleado d-flex align-items-center gap-2 mt-auto pt-3 border-top">
                <!-- Agrupa el usuario y el rol en líneas legibles. -->
                <span class="d-flex flex-column overflow-hidden">
                    <!-- Escapa el usuario antes de insertarlo en el documento. -->
                    <span class="small fw-semibold text-truncate"><?= $escaparDistribucion((string) ($sesionDistribucionVista['usuario'] ?? 'Usuario')) ?></span>
                    <!-- Escapa el rol obtenido de la sesión. -->
                    <span class="small text-secondary"><?= $escaparDistribucion((string) ($sesionDistribucionVista['rol'] ?? '')) ?></span>
                <!-- Cierra la identidad de sesión. -->
                </span>
                <!-- Conserva el cierre de sesión protegido del sistema. -->
                <a class="btn btn-sm btn-outline-secondary enlace-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Cerrar sesión</a>
            <!-- Cierra el pie de la barra lateral. -->
            </div>
        <!-- Cierra la navegación lateral. -->
        </aside>
        <!-- Inicia el área de contenido respetando el ancho lateral existente. -->
        <main class="contenido-empleados flex-grow-1 p-3 p-md-4 p-xl-5">
            <!-- Identifica la ubicación de la pantalla dentro del módulo. -->
            <header class="encabezado-productos mb-4">
                <!-- Presenta la ruta de navegación descriptiva. -->
                <p class="miga-pan text-secondary small mb-2">Distribución / Asignar pedidos</p>
                <!-- Nombra la operación principal. -->
                <h1 class="h2 fw-bold mb-2">Asignar pedidos</h1>
                <!-- Explica el flujo para el encargado de distribución. -->
                <p class="text-secondary mb-0">Selecciona los pedidos preparados y el repartidor que organizará su entrega.</p>
            <!-- Cierra el encabezado de la vista. -->
            </header>
            <!-- Muestra el resultado de la asignación más reciente, si existe. -->
            <?php if ($mensajeAsignacionVista !== ''): ?>
                <!-- Escapa el aviso y restringe su presentación a una clase Bootstrap conocida. -->
                <div class="alert alert-<?= $escaparDistribucion($tipoAlertaAsignacionVista) ?> rounded-4" role="status"><?= $escaparDistribucion($mensajeAsignacionVista) ?></div>
            <!-- Cierra la presentación condicional del aviso. -->
            <?php endif; ?>
            <!-- Distribuye las tarjetas de pedidos y el formulario de asignación en dos columnas. -->
            <div class="row g-4 align-items-start" data-formulario-asignacion>
                <!-- Reserva siete columnas para los pedidos cuando la pantalla es amplia. -->
                <section class="col-12 col-xl-7" aria-labelledby="titulo-pedidos-disponibles">
                    <!-- Agrupa los pedidos disponibles dentro de una tarjeta de la paleta existente. -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <!-- Encabeza la lista y comunica su cantidad. -->
                        <div class="card-header bg-white border-0 rounded-top-4 p-4">
                            <!-- Presenta el título y el contador de pedidos listos. -->
                            <div class="d-flex justify-content-between align-items-center gap-3">
                                <!-- Nombra la lista que permite selección múltiple. -->
                                <h2 class="h5 fw-bold mb-0" id="titulo-pedidos-disponibles">Pedidos listos para entrega</h2>
                                <!-- Indica cuántos pedidos puede seleccionar el usuario. -->
                                <span class="badge rounded-pill text-bg-light border"><?= count($pedidosAsignacionVista) ?> disponibles</span>
                            <!-- Cierra la fila del encabezado de pedidos. -->
                            </div>
                        <!-- Cierra la cabecera de la tarjeta. -->
                        </div>
                        <!-- Inicia el contenido con los pedidos elegibles. -->
                        <div class="card-body p-3 p-md-4 pt-0">
                            <!-- Informa el estado vacío requerido cuando no hay pedidos preparados para asignar. -->
                            <?php if ($pedidosAsignacionVista === []): ?>
                                <!-- Comunica de forma neutral que la lista no contiene pedidos. -->
                                <div class="estado-vacio mb-0" role="status">Sin pedidos para entregar</div>
                            <!-- Presenta una tarjeta seleccionable por cada pedido disponible. -->
                            <?php else: ?>
                                <!-- Crea un formulario POST protegido para guardar la selección completa. -->
                                <form action="index.php?c=distribucion&amp;a=asignar" method="post" data-formulario-pedidos>
                                    <!-- Incluye el token de sesión que el controlador valida para CSRF. -->
                                    <input type="hidden" name="token_distribucion" value="<?= $escaparDistribucion((string) ($_SESSION['tokenDistribucion'] ?? '')) ?>">
                                    <!-- Recorre los pedidos preparados que devolvió el modelo. -->
                                    <?php foreach ($pedidosAsignacionVista as $pedidoAsignacionVista): ?>
                                        <!-- Obtiene el identificador de pedido ya devuelto como dato numérico. -->
                                        <?php $idPedidoAsignacionVista = (int) ($pedidoAsignacionVista['id_pedido'] ?? 0); ?>
                                        <!-- Presenta los datos resumidos y el control seleccionable del pedido. -->
                                        <label class="card border rounded-4 mb-3 p-3 p-md-4" for="pedido-<?= $idPedidoAsignacionVista ?>">
                                            <!-- Distribuye checkbox, folio y detalle en una tarjeta adaptable. -->
                                            <span class="d-flex align-items-start gap-3">
                                                <!-- Permite elegir el pedido sin usar acciones JavaScript en línea. -->
                                                <input class="form-check-input mt-1 flex-shrink-0" id="pedido-<?= $idPedidoAsignacionVista ?>" type="checkbox" name="id_pedidos[]" value="<?= $idPedidoAsignacionVista ?>" data-pedido-seleccionable>
                                                <!-- Organiza los datos visibles del pedido seleccionado. -->
                                                <span class="d-flex flex-column gap-2 flex-grow-1">
                                                    <!-- Separa folio y estado con etiquetas conocidas. -->
                                                    <span class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                        <!-- Muestra el folio visible de la venta asociada. -->
                                                        <span class="fw-bold">PED-<?= $escaparDistribucion((string) ($pedidoAsignacionVista['folio_nota'] ?? $idPedidoAsignacionVista)) ?></span>
                                                        <!-- Representa el estado PREPARADO que permite la asignación. -->
                                                        <span class="badge rounded-pill text-bg-success">Preparado</span>
                                                    <!-- Cierra la fila del folio y estado. -->
                                                    </span>
                                                    <!-- Escapa el nombre del cliente antes de mostrarlo. -->
                                                    <span><span class="fw-semibold">Cliente:</span> <?= $escaparDistribucion((string) ($pedidoAsignacionVista['nombre_razonsocial'] ?? 'Cliente no disponible')) ?></span>
                                                    <!-- Escapa la dirección de entrega del pedido. -->
                                                    <span class="small text-secondary"><span class="fw-semibold">Dirección:</span> <?= $escaparDistribucion((string) ($pedidoAsignacionVista['direccion_entrega'] ?? 'Sin dirección registrada')) ?></span>
                                                    <!-- Agrupa la zona y los artículos que corresponden al pedido. -->
                                                    <span class="d-flex flex-wrap gap-2">
                                                        <!-- Muestra la colonia como zona si el cliente la tiene registrada. -->
                                                        <span class="badge rounded-pill text-bg-light border">Zona: <?= $escaparDistribucion(trim((string) ($pedidoAsignacionVista['colonia'] ?? '')) ?: 'Sin especificar') ?></span>
                                                        <!-- Presenta el conteo de renglones de producto relacionados con la venta. -->
                                                        <span class="badge rounded-pill text-bg-light border"><?= (int) ($pedidoAsignacionVista['cantidad_articulos'] ?? 0) ?> artículos</span>
                                                    <!-- Cierra los metadatos del pedido. -->
                                                    </span>
                                                <!-- Cierra el bloque de información seleccionable. -->
                                                </span>
                                            <!-- Cierra la fila de la tarjeta. -->
                                            </span>
                                        <!-- Cierra la tarjeta-label del pedido. -->
                                        </label>
                                    <!-- Continúa con el siguiente pedido disponible. -->
                                    <?php endforeach; ?>
                                    <!-- Guarda el formulario desde el panel de asignación de la derecha. -->
                                    <button class="visually-hidden" type="submit" tabindex="-1" aria-hidden="true">Enviar pedidos seleccionados</button>
                                <!-- Cierra el formulario de pedidos. -->
                                </form>
                            <!-- Cierra la selección entre lista vacía y pedidos disponibles. -->
                            <?php endif; ?>
                        <!-- Cierra el cuerpo de la tarjeta de pedidos. -->
                        </div>
                    <!-- Cierra la tarjeta de pedidos disponibles. -->
                    </div>
                <!-- Cierra la columna de pedidos. -->
                </section>
                <!-- Reserva cinco columnas para elegir repartidor y confirmar. -->
                <section class="col-12 col-xl-5" aria-labelledby="titulo-asignar-repartidor">
                    <!-- Presenta el selector y la confirmación en una tarjeta de superficie blanca. -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <!-- Mantiene el título del formulario al inicio de la tarjeta. -->
                        <div class="card-body p-4">
                            <!-- Nombra la operación requerida para completar la selección. -->
                            <h2 class="h5 fw-bold mb-2" id="titulo-asignar-repartidor">Asignar a repartidor</h2>
                            <!-- Explica que el conteo se actualiza al seleccionar pedidos. -->
                            <p class="text-secondary mb-4">Pedidos seleccionados: <span class="fw-bold text-body" data-conteo-pedidos>0</span></p>
                            <!-- Avisa que no se puede confirmar cuando no hay repartidores activos. -->
                            <?php if ($repartidoresAsignacionVista === []): ?>
                                <!-- Indica con estilo de error que no hay repartidores para asignar. -->
                                <div class="alert alert-danger rounded-4" role="alert">No hay repartidores disponibles</div>
                            <!-- Cierra el aviso condicional de lista de repartidores vacía. -->
                            <?php endif; ?>
                            <!-- Define el formulario POST que contiene repartidor y selección múltiple. -->
                            <form action="index.php?c=distribucion&amp;a=asignar" method="post" data-formulario-confirmar>
                                <!-- Incluye el token que protege la solicitud de modificación. -->
                                <input type="hidden" name="token_distribucion" value="<?= $escaparDistribucion((string) ($_SESSION['tokenDistribucion'] ?? '')) ?>">
                                <!-- Copia el campo oculto y las selecciones al formulario final mediante JavaScript externo. -->
                                <div data-seleccion-oculta></div>
                                <!-- Asocia la etiqueta visible con el selector de repartidor. -->
                                <label class="form-label fw-semibold" for="selector-repartidor">Repartidor disponible</label>
                                <!-- Permite elegir una cuenta activa, con validación HTML y accesible. -->
                                <select class="form-select rounded-3 mb-2" id="selector-repartidor" name="id_repartidor" required data-selector-repartidor <?= $repartidoresAsignacionVista === [] ? 'disabled' : '' ?>>
                                    <!-- Mantiene una opción informativa inicial que no puede seleccionarse como repartidor. -->
                                    <option value="" selected disabled>Selecciona un repartidor</option>
                                    <!-- Recorre los repartidores activos que devolvió el modelo. -->
                                    <?php foreach ($repartidoresAsignacionVista as $repartidorAsignacionVista): ?>
                                        <!-- Obtiene un ID entero y evita escapar el dato numérico. -->
                                        <?php $idRepartidorAsignacionVista = (int) ($repartidorAsignacionVista['id_empleado'] ?? 0); ?>
                                        <!-- Presenta el nombre completo escapado como opción de selección. -->
                                        <option value="<?= $idRepartidorAsignacionVista ?>"><?= $escaparDistribucion((string) ($repartidorAsignacionVista['nombre_completo'] ?? 'Repartidor')) ?></option>
                                    <!-- Continúa con el siguiente repartidor activo. -->
                                    <?php endforeach; ?>
                                <!-- Cierra el selector de repartidor. -->
                                </select>
                                <!-- Reserva un mensaje accesible para errores de selección visual. -->
                                <div class="invalid-feedback mb-3" data-error-asignacion role="alert"></div>
                                <!-- Impide confirmar si no hay pedidos, falta repartidor o la lista está vacía. -->
                                <button class="btn btn-success btn-lg w-100 rounded-3" type="submit" data-confirmar-asignacion <?= $repartidoresAsignacionVista === [] || $pedidosAsignacionVista === [] ? 'disabled' : '' ?>>Confirmar asignación</button>
                            <!-- Cierra el formulario de confirmación. -->
                            </form>
                        <!-- Cierra el cuerpo del panel de asignación. -->
                        </div>
                    <!-- Cierra la tarjeta de selección del repartidor. -->
                    </div>
                <!-- Cierra la columna de asignación. -->
                </section>
            <!-- Cierra la cuadrícula de dos columnas. -->
            </div>
        <!-- Cierra el área principal de la pantalla. -->
        </main>
    <!-- Cierra el layout compartido de navegación y contenido. -->
    </div>
<!-- Cierra el documento HTML. -->
</body>
<!-- Finaliza el documento. -->
</html>

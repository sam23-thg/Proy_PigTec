<?php
// Define una función para escapar valores que se presenten como texto HTML.
$escaparRepartidor = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita interpretar datos de la base como marcado.
// Normaliza la colección para que el listado siempre pueda recorrerse.
$pedidosRepartidorVista = isset($pedidosAsignados) && is_array($pedidosAsignados) ? $pedidosAsignados : []; // Conserva una lista vacía válida.
// Conserva la identidad y el rol ya autorizados por el controlador.
$sesionRepartidorVista = isset($usuarioVista) && is_array($usuarioVista) ? $usuarioVista : []; // Usa únicamente los datos de sesión.
// Normaliza el aviso temporal después de registrar evidencia.
$mensajeRepartidorVista = isset($mensajeRepartidor) ? (string) $mensajeRepartidor : ''; // No muestra mensajes en la primera visita.
// Restringe las clases de alerta a éxito o error.
$tipoMensajeRepartidorVista = isset($tipoMensajeRepartidor) && $tipoMensajeRepartidor === 'success' ? 'success' : 'danger'; // Evita clases arbitrarias.
// Convierte los estados internos de entrega a etiquetas breves para el personal.
$etiquetasEntregaVista = ['POR_ASIGNAR' => 'Asignado', 'EN_CAMINO' => 'En ruta']; // Solo incluye estados pendientes listados por el modelo.
?>
<!-- Declara el documento HTML5 del listado móvil del repartidor. -->
<!DOCTYPE html>
<!-- Establece el idioma de la pantalla en español. -->
<html lang="es">
<!-- Inicia la cabecera con recursos y metadatos de la página. -->
<head>
    <!-- Define la codificación de caracteres para el texto en español. -->
    <meta charset="UTF-8">
    <!-- Adapta el ancho y controles a dispositivos móviles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Describe la lista de pedidos de entrega. -->
    <meta name="description" content="Consulta los pedidos asignados para entregar.">
    <!-- Usa un color cálido en la interfaz del navegador móvil. -->
    <meta name="theme-color" content="#FAF7F2">
    <!-- Define el título de la pestaña del navegador. -->
    <title>Mis pedidos | El Puerquito Digital</title>
    <!-- Carga la cuadrícula, tarjetas y controles de Bootstrap 5.3. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhj6YhW+ALEwIH" crossorigin="anonymous">
    <!-- Conserva la paleta cálida ya utilizada por el sistema. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Carga los ajustes Mobile-First propios de las pantallas de reparto. -->
    <link href="assets/css/repartidor.css?v=botones-outline-verde-1" rel="stylesheet">
<!-- Finaliza la cabecera del documento. -->
</head>
<!-- Inicia la página móvil con fondo cálido. -->
<body class="repartidor-pagina">
    <!-- Limita el ancho de escritorio y ocupa todo el ancho en teléfono. -->
    <div class="repartidor-contenedor">
        <!-- Presenta la marca y la navegación compacta de la sesión. -->
        <header class="repartidor-cabecera p-3">
            <!-- Alinea identidad de marca y enlaces principales. -->
            <div class="d-flex align-items-center justify-content-between gap-3">
                <!-- Agrupa el logotipo y nombre del sistema. -->
                <a class="d-flex align-items-center gap-2 text-decoration-none text-body" href="index.php" aria-label="El Güero, inicio">
                    <!-- Muestra el logotipo ya disponible en recursos públicos. -->
                    <img src="assets/logoPIG.png" width="44" height="44" alt="Logotipo de El Güero">
                    <!-- Presenta la marca y el módulo actual. -->
                    <span class="d-flex flex-column">
                        <!-- Muestra el nombre comercial de la tocinería. -->
                        <span class="fw-bold">El Güero</span>
                        <!-- Indica que la pantalla pertenece a entregas. -->
                        <span class="small text-secondary">Mis entregas</span>
                    <!-- Cierra la identidad textual. -->
                    </span>
                <!-- Cierra el enlace de marca. -->
                </a>
                <!-- Mantiene disponible el cierre de sesión desde dispositivos móviles. -->
                <a class="btn btn-sm btn-outline-secondary repartidor-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Salir</a>
            <!-- Cierra la fila de cabecera. -->
            </div>
            <!-- Muestra el nombre de usuario y rol autenticados. -->
            <p class="small text-secondary mt-2 mb-0"><?= $escaparRepartidor((string) ($sesionRepartidorVista['usuario'] ?? 'Usuario')) ?> · <?= $escaparRepartidor((string) ($sesionRepartidorVista['rol'] ?? '')) ?></p>
        <!-- Cierra la cabecera móvil. -->
        </header>
        <!-- Presenta el contenido de entregas en una columna táctil. -->
        <main class="p-3 p-sm-4">
            <!-- Explica el objetivo del listado. -->
            <header class="mb-4">
                <!-- Muestra la ruta actual para orientar al usuario. -->
                <p class="small text-secondary mb-2">Repartidor / Pedidos asignados</p>
                <!-- Nombra la lista de entregas activas. -->
                <h1 class="h3 fw-bold mb-2">Mis pedidos por entregar</h1>
                <!-- Explica qué datos contiene cada tarjeta. -->
                <p class="text-secondary mb-0">Consulta el folio, destino y monto de cada entrega pendiente.</p>
            <!-- Cierra el encabezado del contenido. -->
            </header>
            <!-- Muestra el resultado temporal del último registro de evidencia. -->
            <?php if ($mensajeRepartidorVista !== ''): ?>
                <!-- Escapa el aviso y restringe su color a una clase Bootstrap conocida. -->
                <div class="alert alert-<?= $escaparRepartidor($tipoMensajeRepartidorVista) ?> rounded-4" role="status"><?= $escaparRepartidor($mensajeRepartidorVista) ?></div>
            <!-- Cierra la alerta condicional. -->
            <?php endif; ?>
            <!-- Comunica de forma neutral cuando la persona no tiene entregas activas. -->
            <?php if ($pedidosRepartidorVista === []): ?>
                <!-- Muestra el texto de estado vacío definido por HU15. -->
                <div class="estado-vacio" role="status">Sin pedidos por entregar</div>
            <!-- Presenta una tarjeta móvil por cada pedido asignado. -->
            <?php else: ?>
                <!-- Recorre los pedidos filtrados por el controlador y el modelo. -->
                <?php foreach ($pedidosRepartidorVista as $pedidoRepartidorVista): ?>
                    <!-- Normaliza el identificador de pedido como entero. -->
                    <?php $idPedidoRepartidorVista = (int) ($pedidoRepartidorVista['id_pedido'] ?? 0); ?>
                    <!-- Resuelve únicamente las etiquetas de estado conocidas. -->
                    <?php $estadoPedidoVista = (string) ($pedidoRepartidorVista['estado_entrega'] ?? ''); ?>
                    <!-- Elige una clase visual fija según el estado actual. -->
                    <?php $claseEstadoPedidoVista = $estadoPedidoVista === 'EN_CAMINO' ? 'text-bg-warning' : 'text-bg-primary'; ?>
                    <!-- Presenta el pedido en una tarjeta con botones táctiles grandes. -->
                    <article class="repartidor-tarjeta p-3 p-sm-4 mb-3">
                        <!-- Separa folio y estado en el encabezado de la tarjeta. -->
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <!-- Escapa el folio de la nota asociada. -->
                            <h2 class="h5 fw-bold mb-0">Pedido #<?= $escaparRepartidor((string) ($pedidoRepartidorVista['folio_nota'] ?? $idPedidoRepartidorVista)) ?></h2>
                            <!-- Presenta el estado con una etiqueta Bootstrap fija. -->
                            <span class="badge rounded-pill <?= $claseEstadoPedidoVista ?>"><?= $escaparRepartidor($etiquetasEntregaVista[$estadoPedidoVista] ?? 'Asignado') ?></span>
                        <!-- Cierra el encabezado de folio y estado. -->
                        </div>
                        <!-- Escapa el nombre del cliente relacionado con la venta. -->
                        <p class="mb-2"><span class="fw-semibold">Cliente:</span> <?= $escaparRepartidor((string) ($pedidoRepartidorVista['nombre_razonsocial'] ?? 'Cliente no encontrado')) ?></p>
                        <!-- Escapa la dirección completa de entrega del pedido. -->
                        <p class="mb-2"><span class="fw-semibold">Dirección:</span> <?= $escaparRepartidor((string) ($pedidoRepartidorVista['direccion_entrega'] ?? 'Dirección no registrada')) ?></p>
                        <!-- Presenta el número de renglones de artículos asociados. -->
                        <p class="mb-2"><span class="fw-semibold">Cantidad de artículos:</span> <?= (int) ($pedidoRepartidorVista['cantidad_articulos'] ?? 0) ?></p>
                        <!-- Formatea el total monetario en pesos mexicanos. -->
                        <p class="fw-bold fs-5 mb-3">Total: <?= $escaparRepartidor(number_format((float) ($pedidoRepartidorVista['total_venta'] ?? 0), 2, '.', ',')) ?> MXN</p>
                        <!-- Ofrece el acceso táctil al detalle de cliente y dirección. -->
                        <!-- Muestra la accion inicial solo antes de comenzar la ruta. -->
                        <?php if (in_array($estadoPedidoVista, ['ASIGNADO', 'POR_ASIGNAR'], true)): ?>
                            <!-- Envía el cambio de estado con POST y el token de sesión. -->
                            <form action="index.php?c=repartidor&amp;a=cambiarEstado" method="post" class="mb-3">
                                <!-- Protege la acción de inicio de ruta frente a CSRF. -->
                                <input type="hidden" name="token_repartidor" value="<?= $escaparRepartidor((string) ($_SESSION['tokenRepartidor'] ?? '')) ?>">
                                <!-- Identifica el pedido que inicia su traslado. -->
                                <input type="hidden" name="id_pedido" value="<?= $idPedidoRepartidorVista ?>">
                                <!-- Solicita el estado de ruta admitido por la base de datos. -->
                                <input type="hidden" name="estado_destino" value="EN_CAMINO">
                                <!-- Permite iniciar la ruta con un control táctil amplio. -->
                                <button class="btn btn-warning btn-lg w-100 rounded-3" type="submit">Iniciar Ruta</button>
                            <!-- Cierra el formulario de inicio de ruta. -->
                            </form>
                        <!-- Muestra el reporte únicamente cuando el pedido ya está en ruta. -->
                        <?php elseif ($estadoPedidoVista === 'EN_CAMINO'): ?>
                            <!-- Abre el modal de motivo para reportar la falta de entrega. -->
                            <button class="btn btn-outline-danger btn-lg w-100 rounded-3 mb-3" type="button" data-bs-toggle="modal" data-bs-target="#modalNoEntregado<?= $idPedidoRepartidorVista ?>">Reportar No Entregado</button>
                            <!-- Mantiene el modal ligado al pedido aunque JavaScript lo mueva al documento. -->
                            <div class="modal fade" id="modalNoEntregado<?= $idPedidoRepartidorVista ?>" tabindex="-1" aria-labelledby="tituloNoEntregado<?= $idPedidoRepartidorVista ?>" aria-hidden="true" data-modal-no-entregado>
                                <!-- Compacta el formulario para su uso desde el teléfono. -->
                                <div class="modal-dialog modal-dialog-centered">
                                    <!-- Envía el motivo obligatorio y el destino mediante POST. -->
                                    <form class="modal-content" action="index.php?c=repartidor&amp;a=cambiarEstado" method="post">
                                        <!-- Conserva el token de seguridad y el ID del pedido. -->
                                        <input type="hidden" name="token_repartidor" value="<?= $escaparRepartidor((string) ($_SESSION['tokenRepartidor'] ?? '')) ?>">
                                        <input type="hidden" name="id_pedido" value="<?= $idPedidoRepartidorVista ?>">
                                        <!-- Declara el destino permitido para el reporte. -->
                                        <input type="hidden" name="estado_destino" value="NO_ENTREGADO">
                                        <!-- Identifica el propósito de la ventana modal. -->
                                        <div class="modal-header">
                                            <h2 class="modal-title fs-5" id="tituloNoEntregado<?= $idPedidoRepartidorVista ?>">Reportar pedido no entregado</h2>
                                            <button class="btn-close" type="button" aria-label="Cerrar" data-cerrar-modal></button>
                                        <!-- Cierra el encabezado del modal. -->
                                        </div>
                                        <!-- Solicita el motivo antes de confirmar el reporte. -->
                                        <div class="modal-body">
                                            <label class="form-label" for="motivoNoEntregado<?= $idPedidoRepartidorVista ?>">Motivo</label>
                                            <textarea class="form-control" id="motivoNoEntregado<?= $idPedidoRepartidorVista ?>" name="motivo" rows="3" maxlength="225" required data-motivo-no-entregado></textarea>
                                        <!-- Cierra el cuerpo con el campo obligatorio. -->
                                        </div>
                                        <!-- Ofrece cancelar o guardar el reporte. -->
                                        <div class="modal-footer">
                                            <button class="btn btn-secondary" type="button" data-cerrar-modal>Cancelar</button>
                                            <button class="btn btn-danger" type="submit">Guardar reporte</button>
                                        <!-- Cierra las acciones del modal. -->
                                        </div>
                                    <!-- Cierra el formulario del modal. -->
                                    </form>
                                <!-- Cierra el contenedor compacto del modal. -->
                                </div>
                            <!-- Cierra el modal del pedido. -->
                            </div>
                        <!-- Cierra la selección de acciones según el estado. -->
                        <?php endif; ?>
                        <!-- Abre los datos de contacto y entrega del pedido. -->
                        <!-- Da acceso directo al formulario de evidencia cuando el pedido ya esta en ruta. -->
                        <?php if ($estadoPedidoVista === 'EN_CAMINO'): ?>
                            <!-- Abre la captura de evidencia sin tener que entrar primero al detalle del cliente. -->
                            <a class="btn-repartidor-outline-verde mb-3" href="index.php?c=repartidor&amp;a=evidencia&amp;id=<?= $idPedidoRepartidorVista ?>">Agregar evidencia</a>
                        <!-- Cierra la accion disponible durante la ruta. -->
                        <?php endif; ?>
                        <a class="btn-repartidor-outline-verde" href="index.php?c=repartidor&amp;a=detalle&amp;id=<?= $idPedidoRepartidorVista ?>">Ver datos del cliente</a>
                    <!-- Cierra la tarjeta del pedido. -->
                    </article>
                <!-- Continúa con el siguiente pedido asignado. -->
                <?php endforeach; ?>
            <!-- Cierra la selección entre estado vacío y lista de entregas. -->
            <?php endif; ?>
        <!-- Cierra el contenido móvil. -->
        </main>
    <!-- Cierra el contenedor responsivo. -->
    </div>
<!-- Cierra el cuerpo de la página. -->
</body>
<!-- Finaliza el documento HTML. -->
</html>

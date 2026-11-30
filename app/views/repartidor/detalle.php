<?php
$escaparDetalleRepartidor  = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
$detalleRepartidorVista    = isset($detallePedido) && is_array($detallePedido) ? $detallePedido : [];
$sesionDetalleVista        = isset($usuarioVista) && is_array($usuarioVista) ? $usuarioVista : [];
$mensajeDetalleVista       = isset($mensajeDetalle) ? (string) $mensajeDetalle : '';
$telefonoMarcableVista     = preg_replace('/\D+/', '', (string) ($detalleRepartidorVista['telefono'] ?? '')) ?? '';
$referenciasDomicilioVista = trim((string) ($detalleRepartidorVista['referencias_domicilio'] ?? ''));
$direccionMapaVista        = trim((string) ($detalleRepartidorVista['direccion_entrega'] ?? '') . ' ' . $referenciasDomicilioVista);
$urlMapaVista              = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($direccionMapaVista);
$entregaPendienteVista     = in_array((string) ($detalleRepartidorVista['estado_entrega'] ?? ''), ['POR_ASIGNAR', 'EN_CAMINO'], true);
$idPedidoVista             = (int) ($detalleRepartidorVista['id_pedido'] ?? 0);
$folioVista                = $escaparDetalleRepartidor((string) ($detalleRepartidorVista['folio_nota'] ?? $idPedidoVista));
$rolDetalleVista           = (string) ($sesionDetalleVista['rol'] ?? '');
$tituloBarra               = 'Pedido #' . (string) ($detalleRepartidorVista['folio_nota'] ?? $idPedidoVista);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Consulta los datos del cliente y el destino del pedido asignado.">
    <meta name="theme-color" content="#6d1431">
    <title>Datos de entrega · Pedido #<?= $folioVista ?> | El Güero</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="assets/css/empleados.css?v=movil-2" rel="stylesheet">
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <link href="assets/css/repartidor.css?v=interfaz-local-modal-5" rel="stylesheet">
    <script src="assets/js/navegacion.js?v=repartidor-sidebar-1" defer></script>
</head>
<body class="pagina-empleados pagina-repartidor">
<div class="contenedor-empleados d-flex min-vh-100">
    <?php require dirname(__DIR__) . '/partials/barra_superior_movil.php'; ?>

    <!-- Barra lateral -->
    <aside class="barra-empleados d-flex flex-column" id="barraLateralModulo" aria-label="Navegación del sistema">
        <a class="marca-empleados d-flex align-items-center gap-3 text-decoration-none" href="index.php" aria-label="El Güero, inicio">
            <img class="logo-sistema" src="assets/logoPIG.png" alt="Logotipo de El Güero">
            <span class="d-flex flex-column">
                <span class="fw-bold">El Güero</span>
                <span class="small">Tocinería · Sistema</span>
            </span>
        </a>
        <a class="enlace-inicio-navegacion" href="index.php" aria-label="Ir a la pantalla principal">⌂ <span>Inicio</span></a>
        <?php require dirname(__DIR__) . '/partials/menu_lateral.php'; ?>
        <div class="sesion-empleado d-flex align-items-center gap-2 mt-auto pt-3 border-top">
            <span class="d-flex flex-column overflow-hidden">
                <span class="small fw-semibold text-truncate"><?= $escaparDetalleRepartidor((string) ($sesionDetalleVista['usuario'] ?? 'Usuario')) ?></span>
                <span class="small text-secondary"><?= $escaparDetalleRepartidor($rolDetalleVista) ?></span>
            </span>
            <a class="btn btn-sm btn-outline-secondary enlace-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Cerrar sesión</a>
        </div>
    </aside>

    <!-- Área principal -->
    <main class="contenido-empleados flex-grow-1 p-3 p-md-4 p-xl-5">

        <!-- Encabezado -->
        <header class="encabezado-pagina mb-4">
            <a class="repartidor-volver" href="index.php?c=repartidor&amp;a=pedidos">← Mis pedidos</a>
            <p class="miga-pan text-secondary small mb-2 mt-3">Repartidor / Pedido #<?= $folioVista ?></p>
            <h1 class="h2 fw-bold mb-1">Datos del cliente</h1>
            <p class="text-secondary mb-0">Contacto y dirección para realizar la entrega.</p>
        </header>

        <!-- Informa con estilo de error cuando faltan datos para completar la entrega. -->
        <?php if ($mensajeDetalleVista !== ''): ?>
            <div class="alert alert-danger rounded-3 mb-4" role="alert"><?= $escaparDetalleRepartidor($mensajeDetalleVista) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Sección contacto -->
            <div class="col-12 col-lg-6">
                <div class="repartidor-seccion h-100">
                    <div class="repartidor-seccion-cabecera">
                        <h2>Contacto</h2>
                    </div>
                    <div class="repartidor-seccion-cuerpo">
                        <div class="repartidor-fila-dato">
                            <span class="repartidor-fila-etiqueta">Cliente</span>
                            <span class="repartidor-fila-valor"><?= $escaparDetalleRepartidor(trim((string) ($detalleRepartidorVista['nombre_razonsocial'] ?? '')) ?: 'Cliente no encontrado') ?></span>
                        </div>
                        <?php if ($telefonoMarcableVista !== ''): ?>
                            <div class="repartidor-fila-dato">
                                <span class="repartidor-fila-etiqueta">Teléfono</span>
                                <span class="repartidor-fila-valor"><?= $escaparDetalleRepartidor((string) ($detalleRepartidorVista['telefono'] ?? '')) ?></span>
                            </div>
                            <div class="repartidor-telefono mt-3">
                                <span><?= $escaparDetalleRepartidor((string) ($detalleRepartidorVista['telefono'] ?? '')) ?></span>
                            </div>
                            <a class="btn-repartidor-verde mt-3" href="tel:<?= $escaparDetalleRepartidor($telefonoMarcableVista) ?>">
                                Llamar al cliente
                            </a>
                        <?php else: ?>
                            <p class="repartidor-fila-valor mt-2 mb-0" style="color:#98a2b3;">Teléfono no disponible.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sección dirección -->
            <div class="col-12 col-lg-6">
                <div class="repartidor-seccion h-100">
                    <div class="repartidor-seccion-cabecera">
                        <h2>Dirección de entrega</h2>
                    </div>
                    <div class="repartidor-seccion-cuerpo">
                        <div class="repartidor-fila-dato">
                            <span class="repartidor-fila-etiqueta">Destino</span>
                            <span class="repartidor-fila-valor"><?= $escaparDetalleRepartidor(trim((string) ($detalleRepartidorVista['direccion_entrega'] ?? '')) ?: 'Dirección no registrada') ?></span>
                        </div>
                        <div class="repartidor-fila-dato">
                            <span class="repartidor-fila-etiqueta">Referencias</span>
                            <span class="repartidor-fila-valor"><?= $escaparDetalleRepartidor($referenciasDomicilioVista !== '' ? $referenciasDomicilioVista : 'Sin referencias adicionales.') ?></span>
                        </div>
                        <?php if ($direccionMapaVista !== ''): ?>
                            <a class="btn-repartidor-contorno mt-3" href="<?= $escaparDetalleRepartidor($urlMapaVista) ?>" target="_blank" rel="noopener noreferrer">
                                Abrir en Google Maps
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Acción principal -->
        <div class="mt-4" style="max-width: 420px;">
            <?php if ($entregaPendienteVista): ?>
                <a class="btn-repartidor-verde" href="index.php?c=repartidor&amp;a=evidencia&amp;id=<?= $idPedidoVista ?>">
                    Registrar evidencia de entrega
                </a>
            <?php else: ?>
                <div class="alert alert-success rounded-3 mb-0" role="status">✓ Esta entrega ya fue registrada.</div>
            <?php endif; ?>
        </div>

    </main>
</div>
</body>
</html>

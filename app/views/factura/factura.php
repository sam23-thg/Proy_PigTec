<?php
// Prepara el escape HTML para todo dato procedente de sesión, base de datos o formulario.
$escaparFactura = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita que los datos se interpreten como marcado.
// Normaliza la venta recibida desde el controlador.
$ventaFacturaVista = isset($venta) && is_array($venta) ? $venta : null; // Evita acceder a campos de una venta ausente.
// Conserva los productos consultados por el modelo.
$productosFacturaVista = is_array($ventaFacturaVista['productos'] ?? null) ? $ventaFacturaVista['productos'] : []; // La vista no consulta la base.
// Obtiene la identidad ya validada por el controlador.
$sesionFacturaVista = isset($sesionFacturaVista) && is_array($sesionFacturaVista) ? $sesionFacturaVista : []; // El menú utiliza el rol de sesión.
// Define la variable que espera la navegación compartida.
$sesionIniciadaVista = false; // Conserva las preferencias del menú lateral de las pantallas operativas.
// Determina si existe un teléfono nacional de diez dígitos.
$telefonoValidoFacturaVista = $ventaFacturaVista !== null && preg_match('/^[0-9]{10}$/D', (string) ($ventaFacturaVista['telefono'] ?? '')) === 1; // Coincide con la validación de servidor.
// Prepara el número internacional esperado por WhatsApp para México.
$numeroWhatsAppFacturaVista = $telefonoValidoFacturaVista ? '52' . (string) $ventaFacturaVista['telefono'] : ''; // Añade el código de país requerido por wa.me.
?>
<!doctype html>
<!-- Declara que el documento usa HTML5. -->
<html lang="es">
<!-- Abre la cabecera con codificación y configuración adaptable. -->
<head>
    <!-- Define UTF-8 para mostrar datos en español. -->
    <meta charset="utf-8">
    <!-- Ajusta la escala de la página a dispositivos móviles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Usa un título que distingue la pantalla de facturación. -->
    <title>Facturación digital | El Güero</title>
    <!-- Carga Bootstrap 5.3.3 para la estructura adaptable de la vista. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Reutiliza el diseño común de las pantallas autenticadas. -->
    <link href="assets/css/empleados.css" rel="stylesheet">
    <!-- Reutiliza la paleta cálida del sistema. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Carga las interacciones de factura desde un archivo externo. -->
    <script src="assets/js/factura.js" defer></script>
    <!-- Carga las interacciones existentes de navegación lateral. -->
    <script src="assets/js/navegacion.js?v=menu-persistente-2" defer></script>
<!-- Cierra la cabecera del documento. -->
</head>
<!-- Inicia el área visual autenticada del sistema. -->
<body class="pagina-empleados">
    <!-- Organiza el menú y el contenido principal de la pantalla. -->
    <div class="contenedor-empleados d-flex min-vh-100">
        <?php require dirname(__DIR__) . '/partials/barra_superior_movil.php'; ?>
        <!-- Presenta el menú lateral permitido para el rol de la sesión. -->
        <aside class="barra-empleados d-flex flex-column" id="barraLateralModulo" aria-label="Navegación del sistema">
            <!-- Muestra la marca y su acceso al inicio. -->
            <a class="marca-empleados d-flex align-items-center gap-3 text-decoration-none" href="index.php" aria-label="El Güero, inicio">
                <!-- Presenta el logotipo del sistema. -->
                <img class="logo-sistema" src="assets/logoPIG.png" alt="Logotipo de El Güero">
                <!-- Muestra nombre y descriptor comercial. -->
                <span class="d-flex flex-column">
                    <!-- Identifica la marca de la tocinería. -->
                    <span class="fw-bold">El Güero</span>
                    <!-- Muestra el descriptor de la aplicación. -->
                    <span class="small text-secondary">Tocinería · Sistema</span>
                <!-- Cierra el bloque de marca. -->
                </span>
            <!-- Cierra el enlace de inicio. -->
            </a>
            <!-- Ofrece el acceso general a Inicio. -->
            <a class="enlace-inicio-navegacion" href="index.php" aria-label="Ir a la pantalla principal">⌂ <span>Inicio</span></a>
            <!-- Inserta los enlaces de navegación según el rol. -->
            <?php require dirname(__DIR__) . '/partials/menu_lateral.php'; ?>
            <!-- Presenta el usuario autenticado y el cierre de sesión. -->
            <div class="sesion-empleado d-flex align-items-center gap-2 mt-auto pt-3 border-top">
                <!-- Agrupa los datos de la cuenta en el pie lateral. -->
                <span class="d-flex flex-column overflow-hidden">
                    <!-- Escapa el nombre de usuario antes de mostrarlo. -->
                    <span class="small fw-semibold text-truncate"><?= $escaparFactura((string) ($sesionFacturaVista['usuario'] ?? 'Usuario')) ?></span>
                    <!-- Muestra el rol que autorizó la pantalla. -->
                    <span class="small text-secondary"><?= $escaparFactura((string) ($sesionFacturaVista['rol'] ?? '')) ?></span>
                <!-- Cierra la identidad del usuario. -->
                </span>
                <!-- Permite terminar la sesión desde el menú compartido. -->
                <a class="btn btn-sm btn-outline-secondary enlace-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Cerrar sesión</a>
            <!-- Cierra el pie de sesión. -->
            </div>
        <!-- Cierra el menú lateral. -->
        </aside>
        <!-- Presenta el contenido principal de facturación. -->
        <main class="contenido-empleados flex-grow-1 p-3 p-md-4 p-xl-5">
            <!-- Introduce el módulo y sus permisos. -->
            <header class="mb-4">
                <!-- Identifica la pantalla solicitada. -->
                <h1 class="h2 mb-1">Facturación digital</h1>
                <!-- Explica el uso de una venta ya registrada. -->
                <p class="text-secondary mb-0">Genera el comprobante de una venta existente y compártelo con el cliente.</p>
            <!-- Cierra el encabezado del módulo. -->
            </header>
            <!-- Presenta el estado de validación o generación al usuario. -->
            <?php if (($mensaje ?? '') !== ''): ?>
                <!-- Escapa el mensaje y limita la clase a la variante definida por el controlador. -->
                <div class="alert alert-<?= ($tipoAlerta ?? 'danger') === 'success' ? 'success' : 'danger' ?>" role="status"><?= $escaparFactura((string) $mensaje) ?></div>
            <!-- Oculta la alerta cuando no hay un resultado que comunicar. -->
            <?php endif; ?>
            <!-- Ofrece regresar al registro de ventas tras una compra reciente. -->
            <?php if ($ventaRecienRegistrada): ?>
                <!-- Presenta una accion secundaria para iniciar otra venta. -->
                <div class="mb-4">
                    <!-- Regresa al formulario de venta para registrar una nueva compra. -->
                    <a class="btn btn-outline-secondary" href="index.php?c=venta&amp;a=nueva">Volver / Registrar nueva venta</a>
                <!-- Cierra el contenedor de la accion secundaria. -->
                </div>
            <!-- Oculta la accion cuando se consulta una venta existente. -->
            <?php endif; ?>
            <!-- Muestra las columnas de operación solo si existe una venta consultada. -->
            <?php if ($ventaFacturaVista !== null): ?>
                <!-- Divide el resumen operativo y la vista previa del comprobante. -->
                <div class="row g-4">
                    <!-- Presenta la información consultada de la venta. -->
                    <section class="col-12 col-xl-6" aria-labelledby="resumen-factura">
                        <!-- Agrupa el folio, cliente, vendedor y productos. -->
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <!-- Inicia el contenido del resumen. -->
                            <div class="card-body p-4">
                                <!-- Identifica la venta consultada. -->
                                <h2 class="h4" id="resumen-factura">Venta V-<?= (int) $ventaFacturaVista['id_venta'] ?></h2>
                                <!-- Muestra folio y fecha desde la base de datos. -->
                                <p class="text-secondary">Folio <?= (int) $ventaFacturaVista['folio_nota'] ?> · <?= $escaparFactura((string) $ventaFacturaVista['fecha_venta']) ?></p>
                                <!-- Presenta la información de cliente y vendedor. -->
                                <dl class="row mb-4">
                                    <!-- Nombra los datos del cliente. -->
                                    <dt class="col-sm-4">Cliente</dt>
                                    <!-- Escapa el nombre comercial del cliente. -->
                                    <dd class="col-sm-8"><?= $escaparFactura((string) $ventaFacturaVista['nombre_razonsocial']) ?></dd>
                                    <!-- Nombra el teléfono guardado actualmente. -->
                                    <dt class="col-sm-4">Teléfono</dt>
                                    <!-- Escapa el número o informa que no está disponible. -->
                                    <dd class="col-sm-8"><?= $escaparFactura((string) ($ventaFacturaVista['telefono'] ?? 'Sin teléfono')) ?></dd>
                                    <!-- Nombra al vendedor que registró la venta. -->
                                    <dt class="col-sm-4">Vendedor</dt>
                                    <!-- Une y escapa los nombres almacenados del empleado. -->
                                    <dd class="col-sm-8"><?= $escaparFactura(trim((string) $ventaFacturaVista['nombre_vendedor'] . ' ' . (string) $ventaFacturaVista['apellido_p_vendedor'] . ' ' . (string) $ventaFacturaVista['apellido_m_vendedor'])) ?></dd>
                                    <!-- Nombra la forma de pago registrada. -->
                                    <dt class="col-sm-4">Método de pago</dt>
                                    <!-- Escapa el método de pago almacenado. -->
                                    <dd class="col-sm-8"><?= $escaparFactura((string) $ventaFacturaVista['metodo_pago']) ?></dd>
                                <!-- Cierra los datos de cliente y vendedor. -->
                                </dl>
                                <!-- Presenta los productos guardados en el ticket. -->
                                <h3 class="h6 fw-semibold">Productos de la venta</h3>
                                <!-- Organiza los artículos en una tabla adaptable. -->
                                <div class="table-responsive">
                                    <!-- Inicia la tabla de detalle. -->
                                    <table class="table align-middle">
                                        <!-- Nombra las columnas del ticket. -->
                                        <thead><tr><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col" class="text-end">Importe</th></tr></thead>
                                        <!-- Presenta cada artículo consultado desde ticket. -->
                                        <tbody>
                                            <!-- Recorre únicamente productos cargados por el modelo. -->
                                            <?php foreach ($productosFacturaVista as $productoFacturaVista): ?>
                                                <!-- Muestra nombre, kilogramos e importe escapados. -->
                                                <tr><td><?= $escaparFactura((string) $productoFacturaVista['nombre_producto']) ?></td><td><?= number_format((float) $productoFacturaVista['cantidad_kg'], 3) ?> kg</td><td class="text-end">$<?= number_format((float) $productoFacturaVista['total_linea'], 2) ?></td></tr>
                                            <!-- Termina el listado de artículos. -->
                                            <?php endforeach; ?>
                                        <!-- Cierra el cuerpo de la tabla. -->
                                        </tbody>
                                    <!-- Cierra la tabla del ticket. -->
                                    </table>
                                <!-- Cierra el contenedor adaptable. -->
                                </div>
                                <!-- Presenta subtotal, IVA y total cobrado. -->
                                <div class="ms-auto col-md-8">
                                    <!-- Muestra el subtotal guardado en ticket. -->
                                    <div class="d-flex justify-content-between"><span>Subtotal</span><strong>$<?= number_format((float) $ventaFacturaVista['subtotal'], 2) ?></strong></div>
                                    <!-- Muestra el IVA informativo al 16 por ciento. -->
                                    <div class="d-flex justify-content-between"><span>IVA (16%)</span><strong>$<?= number_format((float) $ventaFacturaVista['iva'], 2) ?></strong></div>
                                    <!-- Conserva el total ya cobrado registrado en venta. -->
                                    <div class="d-flex justify-content-between fs-5 border-top mt-2 pt-2"><span>Total</span><strong>$<?= number_format((float) $ventaFacturaVista['total_venta'], 2) ?></strong></div>
                                <!-- Cierra el resumen de importes. -->
                                </div>
                                <!-- Permite generar el PDF con los datos cargados desde la base. -->
                                <form class="mt-4" method="post" action="index.php?c=factura&amp;a=factura&amp;id=<?= (int) $ventaFacturaVista['id_venta'] ?>">
                                    <!-- Conserva el identificador de venta validado. -->
                                    <input type="hidden" name="id_venta" value="<?= (int) $ventaFacturaVista['id_venta'] ?>">
                                    <!-- Incluye la protección CSRF de la sesión. -->
                                    <input type="hidden" name="token_csrf" value="<?= $escaparFactura((string) $tokenCsrf) ?>">
                                    <!-- Limita el formulario a la generación de un comprobante. -->
                                    <input type="hidden" name="operacion" value="generar">
                                    <!-- Inicia la generación nativa del archivo PDF. -->
                                    <button class="btn btn-success btn-lg w-100" type="submit">Generar factura PDF</button>
                                <!-- Cierra el formulario de generación. -->
                                </form>
                            <!-- Cierra el resumen de la venta. -->
                            </div>
                        <!-- Cierra la tarjeta de resumen. -->
                        </div>
                    <!-- Cierra la columna del resumen. -->
                    </section>
                    <!-- Presenta la vista previa, teléfono editable y envío por WhatsApp. -->
                    <section class="col-12 col-xl-6" aria-labelledby="vista-previa-factura">
                        <!-- Mantiene el mismo diseño de tarjeta para la vista previa y envío. -->
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <!-- Agrupa la vista previa del documento. -->
                            <div class="card-body p-4">
                                <!-- Identifica la factura que recibirá el cliente. -->
                                <h2 class="h4" id="vista-previa-factura">Comprobante FAC-<?= (int) $ventaFacturaVista['folio_nota'] ?></h2>
                                <!-- Presenta una vista previa textual de Tocinería El Güero. -->
                                <div class="rounded-4 border bg-light p-4 mb-4">
                                    <!-- Muestra la marca comercial en el documento. -->
                                    <p class="text-uppercase small fw-bold text-success mb-1">Tocinería El Güero</p>
                                    <!-- Repite folio y fecha en el formato de comprobante. -->
                                    <p class="mb-3">Factura FAC-<?= (int) $ventaFacturaVista['folio_nota'] ?> · <?= $escaparFactura((string) $ventaFacturaVista['fecha_venta']) ?></p>
                                    <!-- Muestra el importe total destacado. -->
                                    <p class="display-6 fw-semibold mb-0">$<?= number_format((float) $ventaFacturaVista['total_venta'], 2) ?></p>
                                    <!-- Aclara el impuesto mostrado en el comprobante. -->
                                    <p class="small text-secondary mb-0">Incluye subtotal e IVA del 16%.</p>
                                <!-- Cierra la vista previa visual. -->
                                </div>
                                <!-- Ofrece descarga únicamente si el archivo ya existe. -->
                                <?php if ($pdfDisponible): ?>
                                    <!-- Descarga pasando por la acción pública firmada. -->
                                    <a class="btn btn-outline-success mb-4" href="<?= $escaparFactura((string) $urlDescarga) ?>&amp;pdf=1">Descargar PDF</a>
                                <!-- Informa por qué todavía no se habilita la descarga. -->
                                <?php else: ?>
                                    <!-- Mantiene clara la acción necesaria para crear el archivo. -->
                                    <p class="text-secondary mb-4">Genera el comprobante para habilitar la descarga y el envío.</p>
                                <!-- Termina la selección de disponibilidad. -->
                                <?php endif; ?>
                                <!-- Actualiza el teléfono del cliente con una solicitud protegida. -->
                                <form class="mb-3" method="post" action="index.php?c=factura&amp;a=actualizar-telefono" data-factura-telefono>
                                    <!-- Conserva el identificador de la venta asociada al cliente. -->
                                    <input type="hidden" name="id_venta" value="<?= (int) $ventaFacturaVista['id_venta'] ?>">
                                    <!-- Incluye el token CSRF requerido por el servidor. -->
                                    <input type="hidden" name="token_csrf" value="<?= $escaparFactura((string) $tokenCsrf) ?>">
                                    <!-- Nombra el teléfono de contacto del cliente. -->
                                    <label class="form-label fw-semibold" for="telefono-factura">Teléfono de WhatsApp</label>
                                    <!-- Permite capturar exactamente diez dígitos nacionales. -->
                                    <div class="input-group">
                                        <!-- Conserva el valor actual, incluidos ceros iniciales. -->
                                        <input class="form-control" id="telefono-factura" name="telefono" type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="10" pattern="[0-9]{10}" required value="<?= $escaparFactura((string) ($ventaFacturaVista['telefono'] ?? '')) ?>" aria-describedby="ayuda-telefono-factura">
                                        <!-- Envía la actualización AJAX protegida. -->
                                        <button class="btn btn-outline-success" type="submit">Guardar teléfono</button>
                                    <!-- Cierra el control telefónico. -->
                                    </div>
                                    <!-- Explica el formato requerido. -->
                                    <div class="form-text" id="ayuda-telefono-factura">Ingresa exactamente 10 dígitos, sin espacios ni signos.</div>
                                    <!-- Presenta el resultado del guardado a tecnologías asistivas. -->
                                    <div class="small mt-2" data-factura-mensaje aria-live="polite"></div>
                                <!-- Cierra el formulario de teléfono. -->
                                </form>
                                <!-- Permite editar el mensaje que se abrirá en WhatsApp. -->
                                <label class="form-label fw-semibold" for="mensaje-whatsapp-factura">Mensaje para el cliente</label>
                                <!-- Conserva el enlace firmado dentro del mensaje editable. -->
                                <textarea class="form-control mb-3" id="mensaje-whatsapp-factura" rows="3" data-mensaje-whatsapp><?= $escaparFactura((string) $mensajeWhatsApp) ?></textarea>
                                <!-- Presenta el botón de compartir solo con PDF disponible. -->
                                <?php if ($pdfDisponible): ?>
                                    <!-- Abre WhatsApp con teléfono y mensaje preparados. -->
                                    <a class="btn btn-success btn-lg w-100<?= $telefonoValidoFacturaVista ? '' : ' disabled' ?>" href="<?= $escaparFactura((string) $urlWhatsApp) ?>" target="_blank" rel="noopener noreferrer" data-enviar-whatsapp data-numero-whatsapp="<?= $escaparFactura($numeroWhatsAppFacturaVista) ?>" data-id-mensaje="mensaje-whatsapp-factura"<?= $telefonoValidoFacturaVista ? '' : ' aria-disabled="true"' ?>>Enviar por WhatsApp</a>
                                <!-- Oculta el envío hasta contar con un comprobante disponible. -->
                                <?php else: ?>
                                    <!-- Explica la dependencia entre generar y compartir. -->
                                    <button class="btn btn-success btn-lg w-100" type="button" disabled>Genera el PDF para enviar por WhatsApp</button>
                                <!-- Termina la selección del botón de envío. -->
                                <?php endif; ?>
                            <!-- Cierra el contenido de vista previa y contacto. -->
                            </div>
                        <!-- Cierra la tarjeta de vista previa. -->
                        </div>
                    <!-- Cierra la columna de vista previa. -->
                    </section>
                <!-- Cierra las dos columnas del módulo. -->
                </div>
            <!-- Oculta las columnas mientras no haya una venta seleccionada. -->
            <?php endif; ?>
        <!-- Cierra el área principal. -->
        </main>
    <!-- Cierra la estructura del módulo. -->
    </div>
<!-- Cierra el cuerpo del documento. -->
</body>
<!-- Cierra el documento. -->
</html>

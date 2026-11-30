<?php
// Define una función para escapar valores dinámicos antes de presentarlos como texto.
$escaparEvidenciaVista = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita interpretar nombres o mensajes como HTML.
// Conserva el pedido que el controlador autorizó para esta pantalla.
$pedidoEvidenciaVista = isset($detallePedido) && is_array($detallePedido) ? $detallePedido : []; // Mantiene disponible la información del folio.
// Conserva la identidad del usuario de sesión para la cabecera móvil.
$sesionEvidenciaVista = isset($usuarioVista) && is_array($usuarioVista) ? $usuarioVista : []; // Usa únicamente los datos autenticados.
// Normaliza el mensaje de resultado o error del formulario.
$mensajeEvidenciaVista = isset($mensajeEvidencia) ? (string) $mensajeEvidencia : ''; // Permite reintentar sin cerrar sesión.
// Limita la clase de alerta a variantes Bootstrap controladas.
$tipoEvidenciaVista = isset($tipoMensajeEvidencia) && $tipoMensajeEvidencia === 'success' ? 'success' : 'danger'; // Mantiene rojo para errores y verde para confirmaciones.
// Convierte el identificador de pedido a entero antes de formar la URL.
$idPedidoEvidenciaVista = (int) ($pedidoEvidenciaVista['id_pedido'] ?? 0); // No inserta valores de texto sin validar.
?>
<!-- Declara el documento HTML5 de registro de evidencia. -->
<!DOCTYPE html>
<!-- Establece el idioma de la pantalla en español. -->
<html lang="es">
<!-- Inicia metadatos y archivos requeridos por el formulario. -->
<head>
    <!-- Define la codificación de caracteres para la interfaz. -->
    <meta charset="UTF-8">
    <!-- Hace que la cámara, la previsualización y los botones respondan en móvil. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Describe la captura de comprobante de entrega. -->
    <meta name="description" content="Registra una fotografía o nota como evidencia de entrega.">
    <!-- Mantiene la paleta cálida en la barra del navegador. -->
    <meta name="theme-color" content="#FAF7F2">
    <!-- Define el título de la página de evidencia. -->
    <title>Evidencia de entrega | El Puerquito Digital</title>
    <!-- Carga la cuadrícula, tarjetas, alertas y controles de Bootstrap 5.3. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Reutiliza la paleta cálida ya definida por el sistema. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Aplica estilos Mobile-First al formulario del repartidor. -->
    <link href="assets/css/repartidor.css?v=interfaz-local-modal-5" rel="stylesheet">
    <!-- Carga la previsualización y compresión Canvas desde un archivo independiente. -->
    <script src="assets/js/repartidor.js?v=imagen-evidencia-6" defer></script>
<!-- Finaliza la cabecera del documento. -->
</head>
<!-- Inicia la página móvil con fondo cálido. -->
<body class="repartidor-pagina">
    <!-- Centra el contenido en escritorio y conserva ancho completo en celular. -->
    <div class="repartidor-contenedor">
        <!-- Mantiene identidad, usuario y salida accesibles durante la captura. -->
        <header class="repartidor-cabecera p-3">
            <!-- Alinea la marca y la acción de cerrar sesión. -->
            <div class="d-flex align-items-center justify-content-between gap-3">
                <!-- Permite regresar al inicio del sistema desde la marca. -->
                <a class="d-flex align-items-center gap-2 text-decoration-none text-body" href="index.php" aria-label="El Güero, inicio">
                    <!-- Presenta el logotipo que comparte la aplicación. -->
                    <img src="assets/logoPIG.png" width="44" height="44" alt="Logotipo de El Güero">
                    <!-- Agrupa el nombre comercial y la tarea actual. -->
                    <span class="d-flex flex-column">
                        <!-- Muestra la marca de la tocinería. -->
                        <span class="fw-bold">El Güero</span>
                        <!-- Indica que se está capturando una evidencia. -->
                        <span class="small text-secondary">Evidencia de entrega</span>
                    <!-- Cierra la identificación textual. -->
                    </span>
                <!-- Cierra el enlace de marca. -->
                </a>
                <!-- Permite cerrar la sesión activa en móvil. -->
                <a class="btn btn-sm btn-outline-secondary repartidor-cerrar-sesion" href="index.php?c=auth&amp;a=logout">Salir</a>
            <!-- Cierra la fila de cabecera. -->
            </div>
            <!-- Presenta la cuenta autenticada responsable de la operación. -->
            <p class="small text-secondary mt-2 mb-0"><?= $escaparEvidenciaVista((string) ($sesionEvidenciaVista['usuario'] ?? 'Usuario')) ?> · <?= $escaparEvidenciaVista((string) ($sesionEvidenciaVista['rol'] ?? '')) ?></p>
        <!-- Cierra la cabecera móvil. -->
        </header>
        <!-- Agrupa la captura y sus mensajes en una sola columna táctil. -->
        <main class="p-3 p-sm-4">
            <!-- Enlaza de regreso a los datos del pedido. -->
            <a class="link-success text-decoration-none" href="index.php?c=repartidor&amp;a=detalle&amp;id=<?= $idPedidoEvidenciaVista ?>">← Volver a los datos del pedido</a>
            <!-- Identifica el pedido que recibirá la evidencia. -->
            <h1 class="h3 fw-bold mt-3 mb-1">Confirmar entrega</h1>
            <!-- Muestra el folio visible de la venta para evitar confusiones. -->
            <p class="text-secondary mb-4">Pedido #<?= $escaparEvidenciaVista((string) ($pedidoEvidenciaVista['folio_nota'] ?? $idPedidoEvidenciaVista)) ?></p>
            <!-- Muestra el resultado validado del registro o de la carga. -->
            <?php if ($mensajeEvidenciaVista !== ''): ?>
                <!-- Escapa el mensaje y elige una variante Bootstrap controlada por el servidor. -->
                <div class="alert alert-<?= $escaparEvidenciaVista($tipoEvidenciaVista) ?> rounded-4" role="status"><?= $escaparEvidenciaVista($mensajeEvidenciaVista) ?></div>
            <!-- Cierra la alerta condicional del formulario. -->
            <?php endif; ?>
            <!-- Informa cuando la entrega ya fue confirmada y evita volver a capturarla. -->
            <?php if (!empty($entregaFinalizada)): ?>
                <!-- Presenta el estado definitivo de la entrega. -->
                <div class="alert alert-success rounded-4" role="status">La entrega está registrada como entregada.</div>
                <!-- Ofrece volver al listado sin repetir la operación. -->
                <a class="btn btn-success btn-lg w-100 rounded-3" href="index.php?c=repartidor&amp;a=pedidos">Volver a mis pedidos</a>
            <!-- Muestra el formulario únicamente mientras la entrega siga abierta. -->
            <?php else: ?>
                <!-- Envía la fotografía en una solicitud POST multiparte para conservar el archivo. -->
                <form class="repartidor-tarjeta p-3 p-sm-4" action="index.php?c=repartidor&amp;a=evidencia&amp;id=<?= $idPedidoEvidenciaVista ?>" method="post" enctype="multipart/form-data" data-formulario-evidencia>
                    <!-- Protege el envío contra solicitudes originadas en otros sitios. -->
                    <input type="hidden" name="token_repartidor" value="<?= $escaparEvidenciaVista((string) ($_SESSION['tokenRepartidor'] ?? '')) ?>">
                    <!-- Describe el método alternativo admitido si no se adjunta una fotografía. -->
                    <p class="text-secondary">Adjunta una fotografía o escribe el nombre de quien recibe.</p>
                    <!-- Presenta el área de cámara y archivo con borde punteado. -->
                    <div class="repartidor-area-foto p-3 p-sm-4 text-center mb-3">
                        <!-- Asocia la etiqueta táctil con el control de cámara/archivo. -->
                        <label class="form-label fw-semibold" for="fotografia-entrega">Fotografía de entrega</label>
                        <!-- Permite capturar con la cámara trasera o elegir una imagen del dispositivo. -->
                        <input class="form-control form-control-lg" id="fotografia-entrega" name="fotografia" type="file" accept="image/jpeg,image/png,image/webp" data-fotografia-entrega>
                        <!-- Indica de forma neutral que el navegador está comprimiendo la fotografía. -->
                        <div class="estado-progreso mt-3" data-progreso-fotografia role="status" hidden>Comprimiendo imagen...</div>
                        <!-- Aclara tipos y límite que luego vuelve a validar el servidor. -->
                        <p class="form-text mb-0 mt-2">JPG, PNG o WebP; límite de carga 8 MB.</p>
                    <!-- Cierra el área de captura punteada. -->
                    </div>
                    <!-- Reserva el espacio de previsualización, oculto hasta elegir una foto. -->
                    <div class="text-center mb-3" data-contenedor-vista-previa hidden>
                        <!-- Muestra la imagen elegida antes de iniciar la carga. -->
                        <img class="repartidor-vista-previa img-fluid" src="" alt="Previsualización de la evidencia" data-vista-previa>
                        <!-- Presenta el nombre del archivo comprimido o elegido. -->
                        <p class="small text-secondary mt-2 mb-0" data-nombre-fotografia></p>
                    <!-- Cierra el bloque de previsualización. -->
                    </div>
                    <!-- Asocia el campo opcional para registrar quién recibió el pedido. -->
                    <label class="form-label fw-semibold" for="nombre-recibe">Nombre de quien recibe <span class="text-secondary fw-normal">(opcional si adjuntas foto)</span></label>
                    <!-- Captura el nombre solo como dato de recepción, sin convertirlo en HTML. -->
                    <input class="form-control form-control-lg rounded-3 mb-2" id="nombre-recibe" name="nombre_recibe" type="text" maxlength="100" autocomplete="name" placeholder="Nombre de quien recibe">
                    <!-- Informa que se requiere al menos una de las dos evidencias. -->
                    <div class="form-text mb-3">Se requiere una fotografía o el nombre de quien recibió el pedido.</div>
                    <!-- Reserva un mensaje accesible para errores de carga o compresión en navegador. -->
                    <div class="alert alert-danger rounded-3" data-estado-fotografia role="alert" hidden></div>
                    <!-- Envía el formulario después de comprimir la foto en el navegador. -->
                    <button class="btn btn-success btn-lg w-100 rounded-3" type="submit" data-enviar-evidencia>Guardar evidencia</button>
                <!-- Cierra el formulario de evidencia. -->
                </form>
            <!-- Cierra la selección entre entrega finalizada y formulario activo. -->
            <?php endif; ?>
        <!-- Cierra el contenido móvil. -->
        </main>
    <!-- Cierra el contenedor responsivo. -->
    </div>
<!-- Cierra el cuerpo de la página. -->
</body>
<!-- Finaliza el documento HTML. -->
</html>

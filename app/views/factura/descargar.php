<?php
// Prepara el escape para todos los valores que se muestran en la página pública.
$escaparDescargaFactura = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); // Evita interpretar datos almacenados como HTML.
// Determina si el controlador aprobó la firma HMAC.
$descargaFacturaDisponible = isset($facturaDisponible) && $facturaDisponible === true && isset($venta) && is_array($venta); // No asume que existe sesión de cliente.
?>
<!doctype html>
<!-- Declara un documento HTML5 independiente del menú autenticado. -->
<html lang="es">
<!-- Configura título, codificación y escala del cliente. -->
<head>
    <!-- Declara la codificación para nombres en español. -->
    <meta charset="utf-8">
    <!-- Hace que la tarjeta se adapte a pantallas móviles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Usa un título neutral para la consulta pública. -->
    <title>Comprobante digital | El Güero</title>
    <!-- Carga Bootstrap para presentar la tarjeta centrada. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Aplica los estilos compartidos de alertas translúcidas. -->
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
<!-- Cierra la cabecera pública. -->
</head>
<!-- Inicia una tarjeta pública sin requerir identidad de sesión. -->
<body class="bg-light">
    <!-- Centra el resumen en el área visible. -->
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
        <!-- Limita el ancho con la cuadrícula adaptable de Bootstrap. -->
        <section class="row justify-content-center w-100" aria-labelledby="titulo-comprobante-publico">
            <!-- Ajusta la tarjeta en escritorio y móvil. -->
            <div class="col-12 col-md-8 col-lg-6">
                <!-- Agrupa marca, resumen y descarga. -->
                <div class="card border-0 shadow rounded-4">
                    <!-- Presenta el contenido público centrado. -->
                    <div class="card-body p-4 p-md-5 text-center">
                        <!-- Muestra la marca de la tocinería. -->
                        <p class="text-uppercase fw-bold text-success mb-1">Tocinería El Güero</p>
                        <!-- Identifica la consulta del comprobante. -->
                        <h1 class="h3 mb-4" id="titulo-comprobante-publico">Comprobante digital</h1>
                        <!-- Presenta el resumen únicamente después de validar la firma. -->
                        <?php if ($descargaFacturaDisponible): ?>
                            <!-- Muestra el folio de factura almacenado. -->
                            <p class="text-secondary mb-1">Factura FAC-<?= (int) $venta['folio_nota'] ?></p>
                            <!-- Muestra la fecha de la venta registrada. -->
                            <p class="text-secondary"><?= $escaparDescargaFactura((string) $venta['fecha_venta']) ?></p>
                            <!-- Destaca el total real de la venta. -->
                            <p class="display-5 fw-semibold mb-4">$<?= number_format((float) $venta['total_venta'], 2) ?></p>
                            <!-- Descarga el archivo pasando otra vez por la validación del token. -->
                            <a class="btn btn-success btn-lg w-100" href="<?= $escaparDescargaFactura((string) $urlPdf) ?>">Descargar factura (PDF)</a>
                            <!-- Informa que el enlace es compartible con el cliente. -->
                            <p class="small text-secondary mt-3 mb-0">Este enlace permite consultar el comprobante sin iniciar sesión.</p>
                        <!-- Presenta el mensaje común para firmas inválidas o documentos no disponibles. -->
                        <?php else: ?>
                            <!-- Evita revelar si falló el folio, la firma o el archivo. -->
                            <p class="alert alert-danger mb-0" role="alert">Enlace no disponible.</p>
                        <!-- Termina la selección de resultado. -->
                        <?php endif; ?>
                    <!-- Cierra el contenido de tarjeta. -->
                    </div>
                <!-- Cierra el panel público. -->
                </div>
            <!-- Cierra la columna adaptable. -->
            </div>
        <!-- Cierra la cuadrícula pública. -->
        </section>
    <!-- Cierra el contenedor público. -->
    </main>
<!-- Cierra el cuerpo del documento. -->
</body>
<!-- Cierra el documento. -->
</html>
<?php
// Conserva el texto de alerta recibido y usa una cadena vacía cuando no hay mensajes.
$mensajeVista = isset($mensaje) ? (string) $mensaje : ''; // Prepara un valor seguro para la salida HTML.
// Permite exclusivamente los estados visuales de éxito y error definidos por Bootstrap.
$tipoAlertaVista = isset($tipoAlerta) && $tipoAlerta === 'success' ? 'success' : 'danger'; // Representa fallos técnicos y de credenciales como alertas rojas.
// Identifica si se está mostrando una confirmación de sesión ya autenticada.
$sesionIniciadaVista = !empty($modoSesionIniciada); // Reutiliza la página como destino provisional por rol.
?>
<!-- Declara el documento de inicio de sesión en HTML5. -->
<!DOCTYPE html>
<!-- Configura el idioma español para el contenido y tecnologías de asistencia. -->
<html lang="es">
<!-- Inicia los metadatos y recursos externos de la página. -->
<head>
    <!-- Establece la codificación que permite representar correctamente caracteres en español. -->
    <meta charset="UTF-8">
    <!-- Hace que la distribución de columnas pueda adaptarse a pantallas móviles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Describe el propósito de esta página de acceso. -->
    <meta name="description" content="Acceso del personal al sistema de gestión de la tocinería El Güero.">
    <!-- Define el color de la interfaz usado por el navegador en dispositivos móviles. -->
    <meta name="theme-color" content="#4c142b">
    <!-- Define el título de la pestaña del navegador. -->
    <title>Iniciar sesión | Tocinería El Güero</title>
    <!-- Carga Bootstrap 5.3.3 desde jsDelivr con control de integridad del recurso. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="assets/css/paleta-rosa.css?v=alertas-translucidas-20261130" rel="stylesheet">
    <!-- Carga el comportamiento de validación desde un archivo externo y sin código JavaScript en línea. -->
    <script src="assets/js/auth.js" defer></script>
    <script src="assets/js/navegacion.js?v=sidebar-inicial-20261130" defer></script>
<!-- Finaliza la cabecera del documento. -->
</head>
<!-- Inicia el contenido visible de la pantalla. -->
<body class="<?= $sesionIniciadaVista ? 'pagina-principal-sistema' : 'bg-light' ?>">
<?php if ($sesionIniciadaVista): ?>
    <!-- Presenta la pantalla inicial autenticada con navegación lateral y contenido central. -->
    <div class="inicio-sistema">
        <!-- Oscurece el contenido cuando el menú móvil se encuentra abierto. -->
        <button class="superposicion-menu-principal d-lg-none" id="superposicionMenuPrincipal" type="button" aria-label="Cerrar menú lateral"></button>

        <!-- Contiene la navegación lateral principal del sistema autenticado. -->
        <aside class="barra-principal-sistema menu-cerrado" id="barraPrincipalSistema" aria-label="Menú principal">
            <!-- Agrupa identidad de marca y controles de apertura y cierre del menú. -->
            <header class="encabezado-barra-principal">
                <!-- Lleva al usuario a la pantalla principal sin cambiar su sesión. -->
                <a class="marca-barra-principal" href="index.php" aria-label="Ir a la pantalla principal">
                    <!-- Presenta el logotipo existente del proyecto. -->
                    <img src="assets/logoPIG.png" alt="Logotipo de El Güero">
                    <!-- Identifica el nombre y el propósito del sistema. -->
                    <span>
                        <strong>El Güero</strong>
                        <small>Tocinería · Sistema de gestión</small>
                    </span>
                </a>

                <!-- Agrupa los controles visibles junto a la marca. -->
                <div class="controles-barra-principal">
                    <!-- Abre el menú lateral en escritorio y móvil. -->
                    <button class="boton-abrir-barra-principal" id="abrirBarraPrincipal" type="button" aria-label="Abrir menú principal" aria-controls="barraPrincipalSistema">☰</button>
                    <!-- Cierra el menú lateral desde su interior. -->
                    <button class="boton-cerrar-barra-principal" id="cerrarBarraPrincipal" type="button" aria-label="Cerrar menú principal" aria-controls="barraPrincipalSistema">×</button>
                </div>
            </header>

            <!-- Reutiliza las categorías existentes sin alterar permisos ni rutas. -->
            <div class="navegacion-barra-principal">
                <?php require dirname(__DIR__) . '/partials/menu_lateral.php'; ?>
            </div>

            <!-- Mantiene disponible el cierre de sesión al pie del menú. -->
            <footer class="pie-barra-principal">
                <a class="boton-cerrar-sesion-principal" href="index.php?c=auth&amp;a=logout">Cerrar sesión</a>
            </footer>
        </aside>

        <!-- Presenta el área central de bienvenida y información de sesión. -->
        <main class="contenido-principal-sistema" id="contenidoPrincipalSistema">
            <!-- Reproduce la barra superior discreta de la referencia visual. -->
            <header class="barra-superior-principal">
                <!-- Permite abrir y cerrar la barra lateral desde el área central. -->
                <button class="boton-hamburguesa-principal" id="abrirMenuCentralPrincipal" type="button" aria-label="Alternar menú lateral">☰</button>
                <!-- Identifica el contexto actual dentro del sistema. -->
                <div class="ruta-superior-principal">
                    <span class="indicador-ruta-superior"></span>
                    <strong>Panel Principal</strong>
                    <span>›</span>
                    <span>Inicio y estado de sesión</span>
                </div>
                <!-- Presenta la fecha actual sin datos controlados por la URL. -->
                <time class="fecha-superior-principal" id="fechaPrincipalSistema"></time>
            </header>

            <!-- Agrupa el contenido en una sola tarjeta principal. -->
            <section class="tarjeta-inicial-sistema" aria-labelledby="titulo-bienvenida-principal">
                <!-- Presenta el mensaje de bienvenida y los accesos directos. -->
                <header class="encabezado-inicial-sistema">
                    <p class="etiqueta-centro-control">Tocinería El Güero · Centro de control</p>
                    <h1 id="titulo-bienvenida-principal">Bienvenido al sistema de la tocinería</h1>
                    <p>Administra ventas, inventario, pedidos y entregas desde un solo lugar.</p>
                </header>

                <!-- Agrupa accesos directos según los módulos disponibles en el proyecto. -->
                <nav class="accesos-directos-iniciales" aria-label="Accesos directos">
                    <a href="index.php?c=venta&amp;a=nueva" class="acceso-directo-inicial"><strong>Ventas</strong><span>Punto de venta</span></a>
                    <a href="index.php?c=inventario&amp;a=catalogo" class="acceso-directo-inicial"><strong>Inventario</strong><span>Existencias</span></a>
                    <a href="index.php?c=pedido&amp;a=pendientes" class="acceso-directo-inicial"><strong>Pedidos</strong><span>Órdenes</span></a>
                    <a href="index.php?c=distribucion&amp;a=estado" class="acceso-directo-inicial"><strong>Distribución</strong><span>Entregas</span></a>
                </nav>

                <!-- Resume el estado de la autenticación actual. -->
                <div class="estado-sesion-inicial">
                    <!-- Agrupa autorización y confirmación en filas separadas como la referencia. -->
                    <div class="fila-estado-sesion-principal">
                        <div>
                            <h2><?= htmlspecialchars((string) ($tituloPanel ?? 'Acceso autorizado'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p><span class="indicador-sesion-activa"></span>Tu sesión se encuentra activa.</p>
                        </div>

                        <!-- Confirma visualmente que el acceso fue correcto. -->
                        <div class="aviso-acceso-inicial">
                            <span class="marca-aviso-sesion">✓</span>
                            <span><strong>Aviso:</strong> <?= htmlspecialchars($mensajeVista !== '' ? $mensajeVista : 'Inicio de sesión correcto.', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Presenta únicamente los datos reales de la sesión autenticada. -->
                    <div class="datos-sesion-inicial">
                        <p><span>Usuario</span><strong><?= htmlspecialchars((string) ($usuarioAutenticado ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></p>
                        <p><span>Área</span><strong><?= htmlspecialchars((string) ($tituloPanel ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></p>
                    </div>

                    <!-- Repite el aviso de acceso autorizado exigido por el proyecto. -->
                    <p class="informacion-acceso-inicial"><strong>Información:</strong> Acceso exclusivo para personal autorizado.</p>
                </div>
            </section>
        </main>
    </div>
<?php else: ?>
    <!-- Conserva el diseño existente de acceso para visitantes sin sesión. -->
    <main class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <aside class="panel-marca col-lg-5 d-none d-lg-flex flex-column bg-dark text-white p-5" aria-label="Presentación del sistema">
                <a class="d-flex align-items-center gap-3 text-white text-decoration-none" href="index.php?accion=login" aria-label="Tocinería El Güero, inicio">
                    <img class="logo-sistema" src="assets/logoPIG.png" alt="Logotipo de El Güero">
                    <span class="d-flex flex-column">
                        <span class="fs-5 fw-semibold">El Güero</span>
                        <span class="small text-white-50">Tocinería · Sistema de gestión</span>
                    </span>
                </a>
                <section class="my-auto py-5" aria-labelledby="titulo-bienvenida">
                    <h1 class="display-5 fw-bold mb-3" id="titulo-bienvenida">Bienvenido al sistema de la tocinería</h1>
                    <p class="lead text-white-50 mb-4">Administra ventas, inventario, pedidos y entregas desde un solo lugar.</p>
                </section>
                <p class="small text-white-50 mb-0">Todos los derechos reservados. Tocinería El Güero</p>
            </aside>

            <section class="panel-principal-login panel-formulario-login col-12 col-lg-7 d-flex align-items-center justify-content-center p-0" aria-label="Área de acceso">
                <div class="row w-100 justify-content-center g-0">
                    <div class="col-12 col-md-9 col-xl-6 px-0 ms-xl-2">
                        <div class="card border-0 shadow" aria-labelledby="titulo-login">
                            <div class="card-body p-4">
                                <header class="mt-3 mb-2">
                                    <h2 class="h3 fw-bold mb-2" id="titulo-login">Iniciar sesión</h2>
                                    <p class="text-secondary mb-0">Ingresa tus credenciales para continuar.</p>
                                </header>

                                <?php if ($mensajeVista !== ''): ?>
                                    <div class="alert alert-<?= htmlspecialchars($tipoAlertaVista, ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center gap-2" role="alert">
                                        <span class="fw-bold">Aviso:</span>
                                        <span><?= htmlspecialchars($mensajeVista, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                <?php endif; ?>

                                <form id="formulario-login" action="index.php?accion=login" method="post" data-validacion-cliente novalidate>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold" for="usuario">Usuario <span class="text-danger" aria-hidden="true">(*)</span></label>
                                        <input class="form-control form-control-lg" id="usuario" name="usuario" type="text" autocomplete="username" maxlength="50" placeholder="Ingresa tu usuario" required aria-describedby="error-usuario">
                                        <div class="invalid-feedback" id="error-usuario">Ingresa tu usuario.</div>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-semibold" for="contrasenia">Contraseña <span class="text-danger" aria-hidden="true">(*)</span></label>
                                        <input class="form-control form-control-lg" id="contrasenia" name="contrasenia" type="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required aria-describedby="error-contrasenia">
                                        <div class="invalid-feedback" id="error-contrasenia">Ingresa tu contraseña.</div>
                                    </div>
                                    <p class="small text-secondary py-2 mb-0">¿Olvidaste tu contraseña? Contacta al administrador.</p>
                                    <button class="btn btn-primary btn-lg w-100" type="submit">Ingresar</button>
                                </form>

                                <p class="small text-secondary d-flex align-items-center gap-2 mt-4 mb-0">
                                    <span class="fw-semibold">Información:</span>
                                    <span>Acceso exclusivo para personal autorizado.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>
<?php endif; ?>
</body>
<!-- Finaliza el documento HTML. -->
</html>

<?php
// Activa la comprobación estricta de tipos para el punto de entrada público.
declare(strict_types=1); // Evita conversiones inesperadas en las rutas y datos de sesión.

// Configura la duración máxima de los datos de sesión en el servidor a doce horas.
ini_set('session.gc_maxlifetime', '43200'); // Conserva los datos de sesión hasta 43,200 segundos sin actividad.
// Define los atributos de la cookie antes de iniciar la sesión.
session_set_cookie_params([ // Agrupa las opciones de seguridad y duración de la cookie.
    'lifetime' => 43200, // Mantiene la cookie del navegador durante doce horas.
    'path' => '/', // Permite que el sistema reciba la cookie en todas sus rutas.
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // Envía la cookie únicamente por HTTPS cuando el sitio usa TLS.
    'httponly' => true, // Impide que JavaScript del navegador lea la cookie de sesión.
    'samesite' => 'Lax', // Reduce el envío de la cookie en solicitudes externas no confiables.
]); // Finaliza la configuración de la cookie de sesión.

// Inicia la sesión únicamente si PHP todavía no ha creado una sesión.
if (session_status() === PHP_SESSION_NONE) { // Evita reiniciar una sesión y conserva la configuración central.
    session_start(); // Habilita el almacenamiento de la autenticación entre solicitudes.
} // Finaliza la inicialización condicional de la sesión.
// Obtiene el controlador solicitado para reconocer enlaces administrativos legibles.
$controladorSolicitado = isset($_GET['c']) ? (string) $_GET['c'] : ''; // Usa un valor vacío cuando la URL no incluye controlador.
// Obtiene la acción solicitada dentro del controlador indicado.
$accionSolicitada = isset($_GET['a']) ? (string) $_GET['a'] : ''; // Evita depender de parámetros ausentes.
// Define solo las combinaciones permitidas de controlador y acción en la URL.
$rutasPorControlador = [ // Evita despachar clases o métodos arbitrarios desde parámetros HTTP.
    'empleado' => ['lista' => 'empleados-lista', 'registro' => 'empleados-registro', 'perfil' => 'empleados-perfil', 'ver' => 'empleados-ver', 'restablecer' => 'empleados-restablecer'], // Mantiene las rutas de consulta y administración de empleados.
    'producto' => ['nuevo' => 'productos-nuevo', 'editar' => 'productos-editar'], // Registra las acciones del módulo de catálogo e inventarios.
    'cliente' => ['registro' => 'clientes-registro', 'consulta' => 'clientes-consulta'], // Registra las pantallas separadas de alta y consulta de clientes.
    'inventario' => ['catalogo' => 'inventario-catalogo'], // Registra la consulta de disponibilidad para el módulo de ventas.
    'venta' => ['nueva' => 'ventas-nueva', 'nueva-cliente' => 'ventas-nueva-cliente', 'disponibilidad' => 'ventas-disponibilidad'], // Separa venta local, venta por cliente y consulta periódica de stock.
    'pedido' => ['pendientes' => 'pedidos-pendientes', 'realizar' => 'pedidos-realizar'], // Registra la consulta y el cambio de estado de pedidos.
    'distribucion' => ['asignar' => 'distribucion-asignar', 'estado' => 'distribucion-estado'], // Registra la asignación y el tablero del módulo de distribución.
    'repartidor' => ['pedidos' => 'repartidor-pedidos', 'detalle' => 'repartidor-detalle', 'evidencia' => 'repartidor-evidencia', 'cambiarEstado' => 'repartidor-cambiar-estado'], // Registra listado, contacto y evidencia para reparto.
    'factura' => ['factura' => 'factura-vista', 'mostrador' => 'factura-mostrador', 'actualizar-telefono' => 'factura-telefono', 'descargar' => 'factura-descarga'], // Registra la emisión protegida, actualización AJAX y descarga firmada.
    'auth' => ['logout' => 'cerrar-sesion'], // Convierte el enlace de salida en una acción interna permitida.
]; // Finaliza el mapa permitido de alias MVC.
// Resuelve los alias c=...&a=... o usa la ruta accion existente como alternativa.
$accion = isset($rutasPorControlador[$controladorSolicitado][$accionSolicitada]) ? $rutasPorControlador[$controladorSolicitado][$accionSolicitada] : (isset($_GET['accion']) ? (string) $_GET['accion'] : 'login'); // Conserva compatibilidad y rechaza combinaciones no incluidas.
// Obtiene la identidad autenticada de la sesión o null para visitantes sin autenticar.
$usuarioSesion = $_SESSION['user'] ?? null; // Centraliza la identidad de la sesión definida por AuthController.
// Obtiene la bandera de cambio obligatorio de contraseña desde el estado de sesión.
$requiereCambioTemporal = (bool) ($_SESSION['requiereCambioTemporal'] ?? false); // Evita depender de parámetros controlables por la URL.
// Reconoce únicamente la combinación pública exacta de controlador y acción para permitir la descarga sin sesión.
$esDescargaPublicaFactura = $controladorSolicitado === 'factura' && $accionSolicitada === 'descargar';

// Atiende el cierre de sesión antes de cualquier redirección obligatoria de contraseña temporal.
if ($accion === 'cerrar-sesion') { // Permite que cualquier cuenta finalice una sesión activa.
    // Vacía todas las variables de sesión antes de destruir su identificador.
    $_SESSION = []; // Elimina la identidad y las banderas de flujo almacenadas.
    // Comprueba si PHP mantiene una cookie de sesión para invalidarla también en el navegador.
    if (ini_get('session.use_cookies')) { // Evita emitir una cookie si la sesión no usa cookies.
        // Recupera los atributos de seguridad actuales de la cookie de sesión.
        $parametrosCookie = session_get_cookie_params(); // Reutiliza ruta, dominio, Secure, HttpOnly y SameSite vigentes.
        // Expira la cookie con los mismos atributos con que fue creada.
        setcookie(session_name(), '', [ // Invalida en el navegador el identificador de sesión previo.
            'expires' => time() - 42000, // Sitúa la caducidad en el pasado para eliminar la cookie.
            'path' => $parametrosCookie['path'], // Conserva la ruta original de la cookie.
            'domain' => $parametrosCookie['domain'], // Conserva el dominio original de la cookie.
            'secure' => $parametrosCookie['secure'], // Conserva el requisito HTTPS original.
            'httponly' => $parametrosCookie['httponly'], // Conserva el acceso restringido a HTTP.
            'samesite' => $parametrosCookie['samesite'] ?? 'Lax', // Conserva la política entre sitios o aplica el valor predeterminado seguro.
        ]); // Finaliza la expiración de la cookie de sesión.
    } // Finaliza la comprobación y eliminación de la cookie.
    // Destruye en el servidor los datos asociados a la sesión actual.
    session_destroy(); // Impide reutilizar una identidad que ya cerró su sesión.
    // Devuelve al visitante a la pantalla de acceso con una redirección posterior a GET.
    header('Location: ?accion=login', true, 303); // Evita volver al panel con el historial de navegación.
    // Detiene el procesamiento después de cerrar la sesión.
    exit; // Impide ejecutar otras rutas con una sesión destruida.
} // Finaliza el cierre seguro de sesión.

// Define las rutas internas disponibles para cada rol del ENUM documentado.
$rutasPorRol = [ // Usa destinos fijos para evitar redirecciones externas controladas por el usuario.
    'ADMINISTRADOR' => 'panel-administrador', // Asocia el rol administrador con su ruta interna.
    'VENTAS' => 'panel-ventas', // Asocia el rol de ventas con su ruta interna.
    'ALMACEN' => 'panel-almacen', // Asocia el rol de almacén con su ruta interna.
    'DISTRIBUCION' => 'panel-distribucion', // Asocia el rol de distribución con su ruta interna.
    'REPARTIDOR' => 'panel-repartidor', // Asocia el rol de repartidor con su ruta interna.
]; // Finaliza el mapeo de rutas permitidas por rol.

// Obliga a cualquier cuenta temporal a permanecer en el flujo de cambio de contraseña.
if (is_array($usuarioSesion) && $requiereCambioTemporal && $accion !== 'cambiar-temporal' && !$esDescargaPublicaFactura) { // Intercepta rutas normales durante el cambio obligatorio.
    header('Location: ?accion=cambiar-temporal', true, 303); // Redirige internamente a la pantalla obligatoria.
    exit; // Detiene el enrutamiento para impedir el acceso a otras vistas.
} // Finaliza el control global de contraseñas temporales.

// Bloquea el acceso a la pantalla temporal cuando no hay una sesión autenticada.
if ($accion === 'cambiar-temporal' && !is_array($usuarioSesion)) { // Impide cambiar credenciales sin una identidad validada.
    header('Location: ?accion=login', true, 303); // Devuelve al usuario sin sesión al formulario de acceso.
    exit; // Detiene el enrutamiento tras la redirección.
} // Finaliza la protección de la ruta temporal para visitantes.

// Redirige las sesiones ya autenticadas desde el formulario a su destino interno por rol.
if ($accion === 'login' && is_array($usuarioSesion)) { // Evita mostrar el formulario de acceso a una sesión vigente.
    $rolSesion = (string) ($usuarioSesion['rol'] ?? ''); // Obtiene únicamente el rol guardado tras verificar credenciales.
    $destinoSesion = $rutasPorRol[$rolSesion] ?? 'login'; // Selecciona una ruta interna o el acceso si el rol no es válido.
    header('Location: ?accion=' . rawurlencode($destinoSesion), true, 303); // Evita incluir contenido del usuario en la ruta.
    exit; // Detiene la ejecución tras redirigir al usuario autenticado.
} // Finaliza la redirección de sesiones autenticadas.

// Reconoce destinos por rol y comprueba que la sesión corresponda a ese rol.
if (in_array($accion, $rutasPorRol, true)) { // Restringe esta sección a los destinos listados explícitamente.
    $rolDestino = array_search($accion, $rutasPorRol, true); // Recupera el rol requerido para la ruta seleccionada.
    if (!is_array($usuarioSesion) || (string) ($usuarioSesion['rol'] ?? '') !== $rolDestino) { // Rechaza visitantes y sesiones con otro rol.
        header('Location: ?accion=login', true, 303); // Envía la solicitud no autorizada al formulario.
        exit; // Impide renderizar contenido de una ruta ajena.
    } // Finaliza la autorización de la ruta de panel.

    // Prepara los datos de una pantalla de sesión mientras se implementan los módulos de cada rol.
    $modoSesionIniciada = true; // Indica a la vista de acceso que muestre el estado autenticado.
    $tituloPanel = 'Acceso autorizado: ' . (string) $rolDestino; // Presenta el rol validado sin permitir que controle HTML.
    $usuarioAutenticado = (string) ($usuarioSesion['usuario'] ?? ''); // Lee el nombre guardado para mostrarlo de forma escapada.
    $mensaje = (string) ($_SESSION['mensajeAutenticacion'] ?? 'Inicio de sesión correcto.'); // Consume o usa el mensaje de estado de la autenticación.
    $tipoAlerta = 'success'; // Usa el estilo de éxito de Bootstrap para confirmar el acceso.
    unset($_SESSION['mensajeAutenticacion']); // Evita que el mismo mensaje reaparezca en solicitudes posteriores.
    require dirname(__DIR__) . '/app/views/auth/login.php'; // Renderiza la vista común como confirmación de la sesión.
    exit; // Termina el enrutamiento de la ruta de sesión.
} // Finaliza la comprobación de rutas internas por rol.

// Carga el modelo, el controlador y la conexión solo para las acciones de autenticación.
try { // Permite presentar errores controlados si falla el SGBD o la configuración.
    require_once dirname(__DIR__) . '/app/models/Empleado.php'; // Carga el modelo de empleado usado por el flujo de acceso.
    $conexion = require dirname(__DIR__) . '/config/database.php'; // Obtiene la conexión PDO configurada por el proyecto.
    require_once dirname(__DIR__) . '/app/controllers/AuthController.php'; // Carga el controlador después de disponer de sus dependencias.
    $controladorAuth = new AuthController(new Empleado($conexion)); // Inyecta el modelo con la conexión PDO única.

    // Distribuye las solicitudes recibidas entre autenticación y lista administrativa.
    switch ($accion) { // Selecciona el flujo según la acción permitida.
        case 'login': // Atiende el formulario de inicio de sesión.
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { // Procesa credenciales únicamente cuando se envía el formulario.
                $controladorAuth->procesarInicioSesion($_POST); // Delega la validación al controlador de autenticación.
            } else { // Presenta el formulario ante solicitudes de lectura.
                $controladorAuth->mostrarLogin(); // Renderiza la vista del formulario de acceso.
            } // Finaliza la selección del método HTTP para el acceso.
            break; // Impide que la ejecución continúe en otra acción.

        case 'empleados-lista': // Atiende la pantalla protegida de lista de empleados.
            require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php'; // Carga el controlador que verifica la sesión y el rol administrador.
            $controladorEmpleado = new EmpleadoController(new Empleado($conexion)); // Inyecta el modelo y la conexión PDO ya preparada.
            $controladorEmpleado->lista(); // Obtiene los datos con listarTodos y renderiza la vista de empleados.
            break; // Finaliza el enrutamiento de la pantalla de usuarios.

        case 'empleados-registro': // Atiende el formulario protegido de alta de empleados.
            require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php'; // Carga el controlador con restricción para administradores.
            $controladorEmpleado = new EmpleadoController(new Empleado($conexion)); // Comparte el modelo construido con la conexión PDO actual.
            $controladorEmpleado->registro(); // Procesa el POST o presenta el formulario de registro.
            break; // Finaliza el enrutamiento del alta de empleados.

        case 'empleados-ver': // Atiende la ficha individual de un empleado.
            require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php'; // Carga el controlador que restringe esta acción a administradores.
            $controladorEmpleado = new EmpleadoController(new Empleado($conexion)); // Inyecta el modelo de empleados.
            $controladorEmpleado->ver(); // Consulta y renderiza la información solicitada.
            break; // Finaliza el enrutamiento de la ficha.

        case 'empleados-restablecer': // Atiende el cambio administrativo de contraseña por POST.
            require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php'; // Carga el controlador con protección de rol.
            $controladorEmpleado = new EmpleadoController(new Empleado($conexion)); // Inyecta el modelo de empleados.
            $controladorEmpleado->restablecer(); // Genera una clave temporal y exige que se cambie.
            break; // Finaliza el enrutamiento de restablecimiento.

        case 'perfil': // Permite invocar el perfil mediante el alias directo de acción.
        case 'empleados-perfil': // Atiende la visualización y edición del perfil de cualquier empleado autenticado.
            require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php'; // Carga el controlador de empleados.
            $controladorEmpleado = new EmpleadoController(new Empleado($conexion)); // Inyecta el modelo y la conexión PDO preparada.
            $controladorEmpleado->perfil(); // Carga los datos actuales del usuario activo o procesa la actualización.
            break; // Finaliza el enrutamiento del perfil de empleado.

        case 'cambiar-temporal': // Atiende la pantalla obligatoria para renovar una contraseña temporal.
            if ($requiereCambioTemporal !== true) { // Impide cambiar una contraseña que no esté marcada temporal.
                $rolSesion = (string) ($usuarioSesion['rol'] ?? ''); // Recupera el rol de la cuenta autenticada.
                $destinoSesion = $rutasPorRol[$rolSesion] ?? 'login'; // Elige la ruta interna permitida para su rol.
                header('Location: ?accion=' . rawurlencode($destinoSesion), true, 303); // Devuelve la cuenta no temporal a su destino.
                exit; // Detiene el procesamiento después de la redirección.
            } // Finaliza la protección contra cambios no requeridos.
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { // Procesa la contraseña solo tras el envío del formulario.
                $controladorAuth->procesarCambioTemporal($_POST); // Delega la comparación y persistencia al controlador.
            } else { // Presenta la pantalla obligatoria ante solicitudes de lectura.
                $controladorAuth->mostrarCambioTemporal(); // Renderiza la vista de actualización de contraseña.
            } // Finaliza la selección del método HTTP para el cambio temporal.
            break; // Impide que la ejecución continúe en otra acción.

        case 'productos-nuevo': // Atiende el formulario protegido de alta de producto e inventario.
            require_once dirname(__DIR__) . '/app/models/Inventario.php'; // Carga el modelo de inventario requerido por ProductoController.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga el modelo transaccional de productos.
            require_once dirname(__DIR__) . '/app/controllers/ProductoController.php'; // Carga el controlador con restricción ALMACEN o ADMINISTRADOR.
            $controladorProducto = new ProductoController(new Producto($conexion), new Inventario($conexion)); // Inyecta ambos modelos con la conexión PDO compartida.
            $controladorProducto->nuevo(); // Presenta el formulario o procesa el alta transaccional.
            break; // Finaliza el enrutamiento del registro de producto.

        case 'productos-editar': // Atiende el buscador y formulario integrado de edición de productos.
            require_once dirname(__DIR__) . '/app/models/Inventario.php'; // Carga el modelo de inventario necesario.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga el modelo transaccional de productos.
            require_once dirname(__DIR__) . '/app/controllers/ProductoController.php'; // Carga el controlador con restricción de rol.
            $controladorProducto = new ProductoController(new Producto($conexion), new Inventario($conexion)); // Inyecta las dependencias con la conexión activa.
            $controladorProducto->editar(); // Busca el producto o procesa la actualización transaccional.
            break; // Finaliza el enrutamiento de la edición de producto.

        case 'clientes-registro': // Atiende el formulario de alta autorizado para ventas y administración.
            require_once dirname(__DIR__) . '/app/models/Cliente.php'; // Carga la capa de persistencia de clientes.
            require_once dirname(__DIR__) . '/app/controllers/ClienteController.php'; // Carga la protección de acceso y el procesamiento del formulario.
            $controladorCliente = new ClienteController(new Cliente($conexion)); // Comparte la conexión PDO ya configurada con el modelo.
            $controladorCliente->registro(); // Presenta el formulario o procesa el alta.
            break; // Finaliza el enrutamiento de clientes.

        case 'clientes-consulta': // Atiende el listado y filtro de clientes autorizado para ventas y administración.
            require_once dirname(__DIR__) . '/app/models/Cliente.php'; // Carga el modelo compartido por las acciones del módulo.
            require_once dirname(__DIR__) . '/app/controllers/ClienteController.php'; // Carga el controlador que verifica el rol permitido.
            $controladorCliente = new ClienteController(new Cliente($conexion)); // Inyecta la conexión PDO existente.
            $controladorCliente->consulta(); // Renderiza la tabla de clientes completa o filtrada.
            break; // Finaliza la ruta de consulta de clientes.

        case 'inventario-catalogo': // Atiende la consulta de productos y existencias disponible para ventas.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga el método aislado de consulta de catálogo.
            require_once dirname(__DIR__) . '/app/controllers/InventarioController.php'; // Carga la acción de catálogo con acceso de solo lectura.
            $controladorInventario = new InventarioController(new Producto($conexion)); // Comparte la conexión PDO configurada por el enrutador.
            $controladorInventario->catalogo(); // Consulta y presenta los productos con su stock.
            break; // Finaliza la ruta de consulta del catálogo de ventas.

        case 'ventas-nueva': // Atiende el punto de venta para los roles autorizados por su controlador.
            require_once dirname(__DIR__) . '/app/models/Cliente.php'; // Carga la lectura de clientes disponibles para la venta.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga la lectura del catálogo con existencias.
            require_once dirname(__DIR__) . '/app/models/Venta.php'; // Carga la persistencia transaccional de la venta.
            require_once dirname(__DIR__) . '/app/controllers/VentaController.php'; // Carga la protección de rol y coordinación de la pantalla.
            $controladorVenta = new VentaController(new Venta($conexion), new Cliente($conexion), new Producto($conexion)); // Comparte la conexión PDO existente con los modelos.
            $controladorVenta->nueva(); // Presenta el formulario o procesa la nota enviada por POST.
            break; // Finaliza el despacho del punto de venta.

        case 'ventas-nueva-cliente': // Atiende la venta iniciada desde el perfil de un cliente.
            require_once dirname(__DIR__) . '/app/models/Cliente.php'; // Carga el listado y perfil de clientes disponibles.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga la consulta del catálogo con existencias.
            require_once dirname(__DIR__) . '/app/models/Venta.php'; // Carga la persistencia transaccional compartida.
            require_once dirname(__DIR__) . '/app/controllers/VentaController.php'; // Carga las acciones protegidas del punto de venta.
            $controladorVenta = new VentaController(new Venta($conexion), new Cliente($conexion), new Producto($conexion)); // Comparte la conexión PDO configurada por el sistema.
            $controladorVenta->nuevaCliente(); // Presenta el mismo formulario con cliente fijo e información visible.
            break; // Finaliza el despacho de venta para cliente específico.

        case 'ventas-disponibilidad': // Atiende la consulta periódica de existencias desde el formulario de venta.
            require_once dirname(__DIR__) . '/app/models/Cliente.php'; // Carga las dependencias que requiere el constructor protegido.
            require_once dirname(__DIR__) . '/app/models/Producto.php'; // Carga la consulta de catálogo con existencias.
            require_once dirname(__DIR__) . '/app/models/Venta.php'; // Carga el modelo requerido por el controlador compartido.
            require_once dirname(__DIR__) . '/app/controllers/VentaController.php'; // Carga la autorización y la acción JSON.
            $controladorVenta = new VentaController(new Venta($conexion), new Cliente($conexion), new Producto($conexion)); // Reutiliza la conexión PDO activa.
            $controladorVenta->disponibilidad(); // Consulta y devuelve únicamente el stock vigente.
            break; // Finaliza la respuesta del punto de venta.

        case 'pedidos-pendientes': // Atiende la consulta de pedidos pendientes para almacén y administración.
            require_once dirname(__DIR__) . '/app/models/Pedido.php'; // Carga el modelo que consulta pedido, venta y ticket.
            require_once dirname(__DIR__) . '/app/controllers/PedidoController.php'; // Carga el controlador con validación estricta de rol.
            $controladorPedido = new PedidoController(new Pedido($conexion)); // Inyecta la conexión PDO configurada por la aplicación.
            $controladorPedido->pendientes(); // Consulta y muestra la lista ordenada por fecha.
            break; // Finaliza el despacho de pedidos pendientes.

        case 'pedidos-realizar': // Atiende el cambio protegido de un pedido abierto a realizado.
            require_once dirname(__DIR__) . '/app/models/Pedido.php'; // Carga el modelo que actualiza el estado existente.
            require_once dirname(__DIR__) . '/app/controllers/PedidoController.php'; // Carga la verificación de rol y token.
            $controladorPedido = new PedidoController(new Pedido($conexion)); // Comparte la conexión PDO de la solicitud.
            $controladorPedido->realizar(); // Procesa únicamente el pedido enviado mediante POST.
            break; // Finaliza el despacho del cambio de estado.

        case 'distribucion-asignar': // Atiende la selección de pedidos listos y su asignación a un repartidor.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php'; // Carga las consultas y transacciones del módulo.
            require_once dirname(__DIR__) . '/app/controllers/DistribucionController.php'; // Carga las acciones protegidas por rol.
            $controladorDistribucion = new DistribucionController(new Distribucion($conexion)); // Inyecta la conexión PDO de la solicitud.
            $controladorDistribucion->asignar(); // Presenta los pedidos disponibles o procesa la asignación POST.
            break; // Finaliza la ruta de asignación.

        case 'distribucion-estado': // Atiende el tablero de seguimiento con filtros por fecha y repartidor.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php'; // Carga el modelo que consulta los registros de entrega.
            require_once dirname(__DIR__) . '/app/controllers/DistribucionController.php'; // Carga la autorización exclusiva del módulo.
            $controladorDistribucion = new DistribucionController(new Distribucion($conexion)); // Comparte la conexión PDO existente.
            $controladorDistribucion->estado(); // Consulta y presenta las cuatro columnas del tablero.
            break; // Finaliza la ruta del tablero de estados.

        case 'repartidor-pedidos': // Atiende el listado propio de entregas pendientes del repartidor.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php'; // Reutiliza el modelo de pedidos asignados.
            require_once dirname(__DIR__) . '/app/controllers/RepartidorController.php'; // Carga las acciones protegidas del repartidor.
            $controladorRepartidor = new RepartidorController(new Distribucion($conexion)); // Inyecta la conexión PDO compartida.
            $controladorRepartidor->pedidos(); // Filtra por el ID de sesión o permite supervisión administrativa.
            break; // Finaliza el listado de pedidos.

        case 'repartidor-detalle': // Atiende los datos de contacto de un pedido asignado.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php'; // Carga el modelo con consultas de detalle.
            require_once dirname(__DIR__) . '/app/controllers/RepartidorController.php'; // Carga la autorización y validación de propiedad.
            $controladorRepartidor = new RepartidorController(new Distribucion($conexion)); // Reutiliza la conexión PDO de esta solicitud.
            $controladorRepartidor->detalle(); // Presenta solo el pedido dentro del alcance de sesión.
            break; // Finaliza el detalle de cliente.

        case 'repartidor-cambiar-estado':
            // Carga el modelo que actualiza estados de entrega.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php';
            // Carga la accion protegida del repartidor.
            require_once dirname(__DIR__) . '/app/controllers/RepartidorController.php';
            // Comparte la conexion PDO existente.
            $controladorRepartidor = new RepartidorController(new Distribucion($conexion));
            // Procesa la solicitud POST de cambio de estado.
            $controladorRepartidor->cambiarEstado();
            // Finaliza el despacho de la nueva accion.
            break;

        case 'repartidor-evidencia': // Atiende la captura protegida de evidencia de entrega.
            require_once dirname(__DIR__) . '/app/models/Distribucion.php'; // Carga la persistencia de estado y evidencia.
            require_once dirname(__DIR__) . '/app/controllers/RepartidorController.php'; // Carga la validación del archivo y el rol.
            $controladorRepartidor = new RepartidorController(new Distribucion($conexion)); // Comparte el modelo y conexión existentes.
            $controladorRepartidor->evidencia(); // Muestra el formulario o procesa la evidencia enviada.
            break; // Finaliza el registro de evidencia.

        case 'factura-vista': // Atiende la emisión protegida para ventas y administración.
            require_once dirname(__DIR__) . '/app/models/Factura.php'; // Carga el modelo de lectura y PDF nativo.
            require_once dirname(__DIR__) . '/app/controllers/FacturaController.php'; // Carga el control de roles y las acciones de factura.
            $controladorFactura = new FacturaController(new Factura($conexion)); // Comparte la conexión PDO de esta solicitud.
            $controladorFactura->factura(); // Consulta la venta o genera el comprobante solicitado.
            break; // Finaliza el despacho de la pantalla de emisión.

        case 'factura-mostrador': // Atiende la factura de venta de mostrador con telefono temporal.
            require_once dirname(__DIR__) . '/app/models/Factura.php'; // Carga las consultas y la generacion nativa del PDF.
            require_once dirname(__DIR__) . '/app/controllers/FacturaController.php'; // Carga las acciones protegidas de factura.
            $controladorFactura = new FacturaController(new Factura($conexion)); // Comparte la conexion PDO de esta solicitud.
            $controladorFactura->mostrador(); // Procesa la vista sin guardar el telefono temporal.
            break; // Finaliza el despacho de mostrador.

        case 'factura-telefono': // Atiende la actualización AJAX del teléfono de cliente.
            require_once dirname(__DIR__) . '/app/models/Factura.php'; // Carga el acceso parametrizado a cliente y venta.
            require_once dirname(__DIR__) . '/app/controllers/FacturaController.php'; // Carga la validación de rol, CSRF y teléfono.
            $controladorFactura = new FacturaController(new Factura($conexion)); // Inyecta la conexión PDO existente.
            $controladorFactura->actualizarTelefono(); // Procesa el POST autorizado y devuelve JSON.
            break; // Finaliza la respuesta de actualización telefónica.

        case 'factura-descarga': // Atiende la ruta pública de resumen y descarga con HMAC.
            require_once dirname(__DIR__) . '/app/models/Factura.php'; // Carga el modelo que valida la firma y el archivo.
            require_once dirname(__DIR__) . '/app/controllers/FacturaController.php'; // Carga la acción que no exige sesión.
            $controladorFactura = new FacturaController(new Factura($conexion)); // Crea el modelo sin aplicar autenticación global.
            $controladorFactura->descargar(); // Comprueba el token antes de revelar o transmitir información.
            break; // Finaliza el despacho de descarga pública.
        default: // Rechaza cualquier acción no incluida en esta sección del proyecto.
            http_response_code(404); // Informa que la ruta solicitada no está implementada.
            $controladorAuth->mostrarLogin('La ruta solicitada no está disponible.', 'danger'); // Presenta un mensaje controlado en la vista de acceso.
            break; // Finaliza el enrutamiento de acciones no reconocidas.
    } // Finaliza la distribución de rutas permitidas.
} catch (Throwable $excepcion) { // Captura fallos técnicos sin exponer consultas ni credenciales.
    error_log('Falló el procesamiento de una solicitud del módulo de autenticación.'); // Registra un mensaje genérico para diagnóstico del servidor.
    http_response_code(503); // Comunica que el servicio no puede atender la solicitud actualmente.
    $mensaje = 'No fue posible conectar con el sistema. Inténtalo nuevamente más tarde.'; // Prepara una alerta sin detalles internos.
    $tipoAlerta = 'danger'; // Solicita a la vista representar el error con el estilo de Bootstrap.
    if ($esDescargaPublicaFactura) { // Conserva la respuesta pública sin redirigir al inicio de sesión ante un fallo del servicio.
        $facturaDisponible = false; // Evita mostrar información cuando la consulta no estuvo disponible.
        $venta = null; // No filtra datos del cliente en la respuesta de error.
        $urlPdf = ''; // No crea un enlace de descarga inválido.
        require dirname(__DIR__) . '/app/views/factura/descargar.php'; // Presenta el mensaje público uniforme.
    } elseif ($requiereCambioTemporal && is_array($usuarioSesion)) { // Conserva la pantalla obligatoria si la sesión ya necesita renovarse.
        require dirname(__DIR__) . '/app/views/auth/cambiar_temporal.php'; // Presenta el error en el flujo temporal autenticado.
    } else { // Usa el acceso como pantalla segura para los demás casos de error.
        require dirname(__DIR__) . '/app/views/auth/login.php'; // Muestra el error del servicio sin revelar información de conexión.
    } // Finaliza la selección segura de la vista de error.
} // Finaliza el manejo de fallos de configuración o autenticación.

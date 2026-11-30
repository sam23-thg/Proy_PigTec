<?php
// Activa la comprobación estricta de tipos para las acciones de facturación.
declare(strict_types=1); // Detecta identificadores y datos inesperados en cada ruta.

// Declara el controlador de emisión protegida y descarga pública de facturas.
class FacturaController // Coordina solicitudes HTTP, permisos, modelo y vistas.
{ // Inicia la definición del controlador.
    // Conserva el modelo que consulta ventas y genera los comprobantes.
    private Factura $factura; // Mantiene separada la persistencia de las reglas HTTP.

    // Recibe el modelo, sin exigir inicio de sesión para permitir la ruta pública.
    public function __construct(Factura $factura) // La autorización se aplica por acción protegida.
    { // Inicia la asignación de dependencias.
        // Guarda el modelo ya creado con la conexión PDO de la aplicación.
        $this->factura = $factura; // Permite que descargar sea accesible sin identidad de sesión.
    } // Termina el constructor.

    // Presenta la venta seleccionada y permite generar su comprobante digital.
    public function factura(): void // Atiende index.php?c=factura&a=factura&id=<id_venta>.
    { // Inicia la pantalla protegida de facturación.
        // Exige sesión activa con uno de los roles autorizados para emitir.
        $this->exigirRolPermitido(); // Los visitantes solo pueden usar la acción descargar.
        // Crea o recupera el token de protección contra solicitudes cruzadas.
        $tokenCsrf = $this->obtenerTokenCsrf(); // La vista lo enviará en formularios protegidos.
        // Inicializa los mensajes de estado de la pantalla.
        $mensaje = ''; // Evita presentar mensajes antiguos al entrar.
        // Define el estilo de alerta que se usará cuando haya un resultado.
        $tipoAlerta = 'danger'; // Los resultados exitosos cambiarán esta variante.
        // Lee un identificador de venta por GET o POST según el flujo actual.
        $valorIdVenta = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id_venta'] ?? null) : ($_GET['id'] ?? null); // No toma importes ni detalles del navegador.
        // Valida el identificador como entero positivo.
        $idVenta = filter_var($valorIdVenta, FILTER_VALIDATE_INT); // Rechaza cadenas y arreglos manipulados.
        // Identifica si esta pantalla se abrio despues de confirmar una venta.
        $ventaRecienRegistrada = $idVenta !== false && $idVenta > 0 && ($_SESSION['ventaRecienRegistrada'] ?? false) === true; // Limita la confirmacion a una venta valida.
        // Consume las marcas temporales para que el aviso no se repita.
        unset($_SESSION['ventaRecienRegistrada'], $_SESSION['folioVentaRegistrada']); // Mantiene la confirmacion como un mensaje de una sola vez.
        // Prepara el mensaje solicitado para la venta que acaba de guardarse.
        if ($ventaRecienRegistrada) { // Muestra el exito solo al regresar del guardado.
            $mensaje = "\u{00A1}Venta/Pedido registrado con \u{00E9}xito! Ya puedes generar y enviar la factura"; // Confirma que la compra fue registrada.
            $tipoAlerta = 'success'; // Usa el color verde de Bootstrap.
        } // Termina la preparacion del aviso de venta reciente.
        // Inicializa los datos hasta consultar una venta real.
        $venta = null; // Evita construir vistas con datos inventados.
        // Procesa el formulario de generación únicamente mediante POST.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Impide que un enlace genere archivos por lectura.
            // Compara el token enviado con el de la sesión.
            if (!isset($_POST['token_csrf']) || !is_string($_POST['token_csrf']) || !hash_equals($tokenCsrf, $_POST['token_csrf'])) { // Rechaza solicitudes externas o manipuladas.
                http_response_code(403); // Informa que el envío no superó la defensa CSRF.
                $mensaje = 'La solicitud expiró. Actualiza la página e inténtalo de nuevo.'; // Da una instrucción segura y entendible.
            // Comprueba que el identificador enviado sea positivo.
            } elseif ($idVenta === false || $idVenta < 1) { // Evita consultar ventas con valores inválidos.
                $mensaje = 'Selecciona una venta válida para generar el comprobante.'; // Mantiene la pantalla disponible para corregir.
            // Confirma que la acción sea la operación permitida por este formulario.
            } elseif (($_POST['operacion'] ?? '') !== 'generar') { // No admite nombres de métodos enviados por HTTP.
                $mensaje = 'La operación solicitada no está disponible.'; // Limita el contrato de la pantalla.
            } else { // Consulta la venta y prepara el PDF con datos del servidor.
                try { // Convierte fallos de consulta y escritura en un mensaje controlado.
                    $venta = $this->factura->obtenerVentaCompleta($idVenta); // Recupera encabezado y productos mediante PDO.
                    if ($venta === null) { // Verifica que exista el detalle íntegro.
                        http_response_code(404); // Informa que no existe una factura disponible.
                        $mensaje = 'No se encontró una venta con productos para facturar.'; // Evita mostrar datos de otra venta.
                    } else { // Genera el archivo a partir de la venta consultada.
                        $this->factura->generarComprobantePdf($venta); // Guarda el PDF nativo en uploads/facturas.
                        $mensaje = 'El comprobante PDF se generó correctamente.'; // Confirma el resultado de la acción.
                        $tipoAlerta = 'success'; // Presenta la confirmación con el estilo positivo.
                    } // Termina la comprobación de venta.
                } catch (Throwable $excepcion) { // Controla errores del modelo sin exponer rutas internas.
                    error_log('Falló la generación del comprobante de factura.'); // Registra un detalle genérico para diagnóstico.
                    http_response_code(503); // Informa que el sistema no completó la operación.
                    $mensaje = 'No fue posible generar el comprobante. Inténtalo nuevamente.'; // Mantiene ocultos los detalles de servidor.
                } // Termina el control de errores de generación.
            } // Termina la validación del formulario.
        } // Termina el procesamiento POST.
        // Consulta los datos si el formulario no los cargó previamente.
        if ($venta === null && $idVenta !== false && $idVenta > 0) { // Acepta selección desde el enlace interno.
            try { // Controla fallos de lectura de la base de datos.
                $venta = $this->factura->obtenerVentaCompleta($idVenta); // Usa el identificador validado, no datos de la vista.
                if ($venta === null) { // Maneja ventas ausentes o sin renglones.
                    http_response_code(404); // Señala que no hay venta facturable.
                    $mensaje = 'No se encontró una venta con productos para facturar.'; // Ofrece una respuesta común.
                } // Termina la comprobación del resultado.
            } catch (Throwable $excepcion) { // Evita mostrar la excepción SQL en la página.
                error_log('Falló la consulta de la venta para facturación.'); // Guarda únicamente una nota técnica general.
                http_response_code(503); // Expresa que la consulta no estuvo disponible.
                $mensaje = 'No fue posible consultar la venta. Inténtalo nuevamente.'; // Explica el estado en lenguaje claro.
            } // Termina el control de fallos de lectura.
        } // Termina la consulta condicional.
        // Inicializa datos de enlaces y archivos hasta tener una venta consultada.
        $tokenPublico = ''; // No construye firmas sin un encabezado real.
        $urlDescarga = ''; // Evita enlaces parciales para ventas ausentes.
        $urlWhatsApp = ''; // Evita habilitar WhatsApp sin teléfono válido.
        $mensajeWhatsApp = ''; // Conserva el texto editable que acompaña el enlace.
        $pdfDisponible = false; // Indica si ya existe el comprobante generado.
        // Prepara los enlaces únicamente para la venta encontrada.
        if (is_array($venta)) { // Mantiene la pantalla vacía si no se seleccionó un ID válido.
            $tokenPublico = $this->factura->generarToken((int) $venta['id_venta'], (int) $venta['folio_nota']); // Firma la pareja real de id y folio.
            $urlDescarga = $this->construirUrlPublica((int) $venta['id_venta'], $tokenPublico); // Crea la ruta pública firmada.
            $pdfDisponible = is_file($this->factura->obtenerRutaPdf((int) $venta['folio_nota'])); // Comprueba el archivo sin publicarlo directamente.
            $mensajeWhatsApp = 'Hola, comparte este enlace para consultar y descargar el comprobante de tu compra: ' . $urlDescarga; // Prepara el texto inicial para el cliente.
            $urlWhatsApp = $this->construirUrlWhatsApp((string) ($venta['telefono'] ?? ''), $mensajeWhatsApp); // Prepara la URL oficial cuando el teléfono es válido.
        } // Termina la preparación de enlaces.
        // Conserva la identidad autenticada requerida por el menú lateral.
        $sesionFacturaVista = $_SESSION['user']; // El rol ya se verificó en esta acción.
        // Incluye la vista de emisión con los datos ya validados.
        require dirname(__DIR__) . '/views/factura/factura.php'; // Mantiene el HTML fuera de la lógica de negocio.
    } // Termina la pantalla protegida de factura.

    // Presenta la factura de una venta de mostrador con un telefono temporal para WhatsApp.
    public function mostrador(): void // Atiende index.php?c=factura&a=mostrador&id=<id_venta>.
    { // Inicia la pantalla exclusiva de mostrador.
        // Exige el mismo rol comercial que puede emitir facturas.
        $this->exigirRolPermitido(); // Evita acceso de usuarios no autorizados.
        // Prepara la proteccion CSRF que recibira la generacion del PDF.
        $tokenCsrf = $this->obtenerTokenCsrf(); // Mantiene la escritura protegida.
        // Inicializa el mensaje que mostrara el resultado de la solicitud.
        $mensaje = ''; // No reutiliza mensajes de visitas anteriores.
        // Define la variante de alerta predeterminada.
        $tipoAlerta = 'danger'; // Solo los resultados positivos usan verde.
        // Obtiene el ID de venta del formulario o de la URL.
        $valorIdVenta = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['id_venta'] ?? null) : ($_GET['id'] ?? null); // Usa el ID enviado en la ruta actual.
        // Valida el ID de venta como entero positivo.
        $idVenta = filter_var($valorIdVenta, FILTER_VALIDATE_INT); // Rechaza valores con formato inesperado.
        // Conserva el telefono enviado solo durante esta solicitud.
        $telefonoTemporal = isset($_POST['telefono']) && is_string($_POST['telefono']) ? trim($_POST['telefono']) : ''; // No guarda el dato en cliente.
        // Identifica la llegada directa desde una venta recien confirmada.
        $ventaRecienRegistrada = $idVenta !== false && $idVenta > 0 && ($_SESSION['ventaRecienRegistrada'] ?? false) === true; // Limita el aviso a un ID valido.
        // Consume las marcas para no repetir la confirmacion en otra visita.
        unset($_SESSION['ventaRecienRegistrada'], $_SESSION['folioVentaRegistrada']); // Mantiene la alerta de una sola vez.
        // Prepara la confirmacion para la venta recien registrada.
        if ($ventaRecienRegistrada) { // Muestra el mensaje al llegar desde el registro.
            $mensaje = "\u{00A1}Venta/Pedido registrado con \u{00E9}xito! Ya puedes generar y enviar la factura"; // Confirma la compra terminada.
            $tipoAlerta = 'success'; // Presenta la alerta en verde.
        } // Termina la confirmacion de venta reciente.
        // Inicializa la venta hasta consultar el ID real.
        $venta = null; // Evita construir datos desde la solicitud.
        // Procesa la generacion unicamente cuando el usuario envia el formulario.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { // Evita generar archivos mediante GET.
            // Verifica el token contra la sesion autenticada.
            if (!isset($_POST['token_csrf']) || !is_string($_POST['token_csrf']) || !hash_equals($tokenCsrf, $_POST['token_csrf'])) { // Rechaza solicitudes cruzadas.
                http_response_code(403); // Informa que la proteccion no fue valida.
                $mensaje = 'La solicitud expiro. Actualiza la pagina e intentalo de nuevo.'; // Explica como recuperar el formulario.
            // Rechaza IDs ausentes o no positivos.
            } elseif ($idVenta === false || $idVenta < 1) { // No consulta una venta con ID invalido.
                $mensaje = 'Selecciona una venta valida para generar el comprobante.'; // Pide una referencia valida.
            // Acepta exclusivamente la operacion de generacion.
            } elseif (($_POST['operacion'] ?? '') !== 'generar') { // No despacha operaciones arbitrarias.
                $mensaje = 'La operacion solicitada no esta disponible.'; // Conserva una respuesta controlada.
            } else { // Consulta la venta y genera el comprobante.
                try { // Controla fallos de consulta y almacenamiento.
                    $venta = $this->factura->obtenerVentaCompleta((int) $idVenta); // Carga los datos comerciales desde PDO.
                    if ($venta === null) { // Comprueba que la venta tenga productos facturables.
                        http_response_code(404); // Indica que no se encontro una factura disponible.
                        $mensaje = 'No se encontro una venta con productos para facturar.'; // Evita mostrar una venta inexistente.
                    } else { // Genera el PDF sin modificar el cliente.
                        $this->factura->generarComprobantePdf($venta); // Guarda el comprobante desde datos de la venta.
                        $mensaje = 'El comprobante PDF se genero correctamente.'; // Confirma que el archivo esta disponible.
                        $tipoAlerta = 'success'; // Presenta el resultado positivo.
                    } // Termina la comprobacion de la venta.
                } catch (Throwable $excepcion) { // Evita filtrar errores internos al navegador.
                    error_log('Fallo la generacion de comprobante para venta de mostrador.'); // Registra un detalle general.
                    http_response_code(503); // Indica que la operacion no se completo.
                    $mensaje = 'No fue posible generar el comprobante. Intentalo nuevamente.'; // Mantiene los detalles tecnicos ocultos.
                } // Termina el manejo de errores de generacion.
            } // Termina la validacion del formulario.
        } // Termina el procesamiento POST.
        // Consulta la venta para la pantalla si la generacion no la cargo.
        if ($venta === null && $idVenta !== false && $idVenta > 0) { // Carga la venta recibida por URL.
            try { // Controla fallos de lectura.
                $venta = $this->factura->obtenerVentaCompleta((int) $idVenta); // Usa el ID validado.
                if ($venta === null) { // Maneja ventas inexistentes o sin productos.
                    http_response_code(404); // Senala que no hay venta para facturar.
                    $mensaje = 'No se encontro una venta con productos para facturar.'; // Muestra una respuesta comprensible.
                } // Termina la comprobacion de existencia.
            } catch (Throwable $excepcion) { // Oculta consultas y rutas internas.
                error_log('Fallo la consulta de venta de mostrador para facturacion.'); // Registra un detalle general.
                http_response_code(503); // Indica que la consulta no estuvo disponible.
                $mensaje = 'No fue posible consultar la venta. Intentalo nuevamente.'; // Explica el estado al usuario.
            } // Termina el control de lectura.
        } elseif ($idVenta === false || $idVenta < 1) { // Informa cuando no se recibio una venta valida.
            http_response_code(400); // Rechaza una solicitud sin identificador.
            $mensaje = 'No se recibio una venta valida para facturar.'; // Pide ingresar desde una venta registrada.
        } // Termina la consulta o el rechazo de ID.
        // Inicializa los enlaces hasta disponer de una venta real.
        $tokenPublico = ''; // No firma una venta inexistente.
        $urlDescarga = ''; // No crea un enlace parcial.
        $urlWhatsApp = ''; // No habilita WhatsApp sin telefono temporal.
        $mensajeWhatsApp = ''; // Prepara el texto que puede editar el vendedor.
        $pdfDisponible = false; // Determina si el PDF existe.
        // Prepara los enlaces para la venta confirmada por el modelo.
        if (is_array($venta)) { // Evita tomar datos de la URL para construir comprobantes.
            $tokenPublico = $this->factura->generarToken((int) $venta['id_venta'], (int) $venta['folio_nota']); // Firma el ID y folio reales.
            $urlDescarga = $this->construirUrlPublica((int) $venta['id_venta'], $tokenPublico); // Construye la descarga firmada.
            $pdfDisponible = is_file($this->factura->obtenerRutaPdf((int) $venta['folio_nota'])); // Comprueba si el PDF ya se genero.
            $mensajeWhatsApp = 'Hola, comparte este enlace para consultar y descargar el comprobante de tu compra: ' . $urlDescarga; // Incluye el enlace publico.
            $urlWhatsApp = $this->construirUrlWhatsApp($telefonoTemporal, $mensajeWhatsApp); // Usa el telefono temporal sin persistirlo.
        } // Termina la preparacion de los enlaces.
        // Conserva la identidad autorizada que utiliza la navegacion compartida.
        $sesionFacturaVista = $_SESSION['user']; // El rol ya fue verificado.
        // Renderiza la vista aislada para ventas de mostrador.
        require dirname(__DIR__) . '/views/factura/factura_mostrador.php'; // Mantiene el HTML fuera del controlador.
    } // Termina la accion de factura de mostrador.

    // Actualiza por POST el teléfono del cliente asociado a una venta.
    public function actualizarTelefono(): void // Atiende solicitudes AJAX de la pantalla de facturación.
    { // Inicia la acción de actualización protegida.
        // Exige sesión autenticada y rol de ventas o administración.
        $this->exigirRolPermitido(); // Impide que el enlace público modifique clientes.
        // Limita esta acción de escritura a solicitudes POST.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { // Evita alterar datos por GET.
            $this->responderJson(405, ['exito' => false, 'mensaje' => 'Usa POST para actualizar el teléfono.']); // Devuelve el método HTTP admitido.
        } // Termina la validación del método.
        // Recupera el token CSRF de la sesión actual.
        $tokenCsrf = $this->obtenerTokenCsrf(); // Reutiliza el token emitido por la pantalla.
        // Acepta el token enviado como campo de formulario.
        $tokenRecibido = isset($_POST['token_csrf']) && is_string($_POST['token_csrf']) ? $_POST['token_csrf'] : ''; // Evita coerciones de arreglos.
        // Rechaza solicitudes que no provengan del formulario vigente.
        if (!hash_equals($tokenCsrf, $tokenRecibido)) { // Compara la protección en tiempo constante.
            $this->responderJson(403, ['exito' => false, 'mensaje' => 'La solicitud expiró. Actualiza la página.']); // No ejecuta la escritura.
        } // Termina la comprobación CSRF.
        // Valida el identificador de venta recibido como entero positivo.
        $idVenta = filter_var($_POST['id_venta'] ?? null, FILTER_VALIDATE_INT); // No acepta IDs construidos como arreglos.
        // Conserva el teléfono únicamente cuando llegó como cadena.
        $telefono = isset($_POST['telefono']) && is_string($_POST['telefono']) ? trim($_POST['telefono']) : ''; // No convierte tipos inesperados.
        // Exige diez dígitos decimales sin espacios ni signos.
        if ($idVenta === false || $idVenta < 1 || preg_match('/^[0-9]{10}$/D', $telefono) !== 1) { // Repite en servidor la validación visual.
            $this->responderJson(422, ['exito' => false, 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos.']); // Rechaza antes de consultar o escribir.
        } // Termina la validación de parámetros.
        try { // Controla fallos de base de datos sin exponer SQL.
            $venta = $this->factura->obtenerVentaCompleta((int) $idVenta); // Recupera el cliente ligado a la venta solicitada.
            if ($venta === null) { // Impide modificar un cliente desde una venta inexistente.
                $this->responderJson(404, ['exito' => false, 'mensaje' => 'No se encontró la venta.']); // No revela información adicional.
            } // Termina la validación de pertenencia.
            $actualizado = $this->factura->actualizarTelefono((int) $venta['id_cliente'], $telefono); // Escribe solamente cliente.telefono.
            if (!$actualizado) { // Maneja una respuesta PDO inesperada.
                $this->responderJson(503, ['exito' => false, 'mensaje' => 'No fue posible guardar el teléfono.']); // Informa el fallo de escritura.
            } // Termina la comprobación del resultado.
            $this->responderJson(200, ['exito' => true, 'mensaje' => 'El teléfono del cliente se actualizó correctamente.']); // Confirma la actualización.
        } catch (Throwable $excepcion) { // Captura errores sin mostrar consultas ni credenciales.
            error_log('Falló la actualización de teléfono desde facturación.'); // Conserva un registro de diagnóstico sin datos privados.
            $this->responderJson(503, ['exito' => false, 'mensaje' => 'No fue posible guardar el teléfono. Inténtalo nuevamente.']); // Devuelve una respuesta controlada.
        } // Termina el manejo de errores.
    } // Termina la acción de actualización.

    // Valida un token HMAC antes de mostrar el resumen o servir el PDF.
    public function descargar(): void // Atiende el único recurso público de HU18.
    { // Inicia la descarga pública sin comprobar la sesión.
        // Valida el ID de venta recibido mediante el parámetro v acordado.
        $idVenta = filter_var($_GET['v'] ?? null, FILTER_VALIDATE_INT); // El identificador nunca se usa como ruta.
        // Conserva el token solo si el parámetro es una cadena.
        $token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : ''; // Rechaza valores con estructura inesperada.
        // Rechaza identificadores y firmas que no cumplen el formato hexadecimal SHA-256.
        if ($idVenta === false || $idVenta < 1 || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1 || !$this->factura->validarToken((int) $idVenta, $token)) { // Valida la firma antes de revelar datos.
            $this->mostrarEnlaceNoDisponible(); // Usa el mismo resultado para toda combinación inválida.
        } // Termina el rechazo de enlaces inválidos.
        try { // Controla lecturas y envíos del documento.
            $venta = $this->factura->obtenerVentaCompleta((int) $idVenta); // Obtiene el resumen solo después de validar HMAC.
            if ($venta === null) { // Cubre ventas sin datos íntegros.
                $this->mostrarEnlaceNoDisponible(); // Evita distinguir entre ausencia y firma inválida.
            } // Termina la comprobación de integridad.
            $rutaPdf = $this->factura->obtenerRutaPdf((int) $venta['folio_nota']); // Resuelve el archivo desde el folio de la base.
            if (($_GET['pdf'] ?? '') === '1') { // Sirve el PDF solo a quien conserva el token válido.
                if (!is_file($rutaPdf) || !is_readable($rutaPdf)) { // Evita revelar rutas o servir archivos ausentes.
                    $this->mostrarEnlaceNoDisponible(); // Mantiene la respuesta uniforme para comprobantes no disponibles.
                } // Termina la comprobación del archivo.
                header('Content-Type: application/pdf'); // Indica al navegador el tipo del documento.
                header('Content-Disposition: attachment; filename="FAC-' . (int) $venta['folio_nota'] . '.pdf"'); // Descarga con nombre numérico controlado.
                header('Content-Length: ' . (string) filesize($rutaPdf)); // Permite mostrar el avance de descarga.
                header('X-Content-Type-Options: nosniff'); // Evita interpretación del archivo como otro tipo.
                header('Cache-Control: private, no-store, max-age=0'); // Reduce almacenamiento intermedio de un enlace con datos personales.
                readfile($rutaPdf); // Transmite el archivo después de validar el token.
                exit; // Impide que la vista se agregue al contenido binario.
            } // Termina la ruta de descarga del archivo.
            // Prepara valores para la vista pública sin compartir el menú interno.
            $facturaDisponible = true; // Indica que el enlace pasó la validación.
            $urlPdf = $this->construirUrlPdf((int) $idVenta, $token); // Mantiene la misma firma para el botón de descarga.
            require dirname(__DIR__) . '/views/factura/descargar.php'; // Presenta únicamente el resumen que necesita el cliente.
        } catch (Throwable $excepcion) { // Convierte fallos de lectura en una respuesta pública uniforme.
            error_log('Falló la descarga pública de una factura.'); // No registra token ni datos del cliente.
            $this->mostrarEnlaceNoDisponible(); // No filtra si falló base de datos o almacenamiento.
        } // Termina el control de errores de descarga.
    } // Termina la acción pública.

    // Exige una identidad de sesión con rol autorizado para emisión y edición.
    private function exigirRolPermitido(): void // Protege cada acción privada desde el propio controlador.
    { // Inicia la autorización de roles.
        // Obtiene el rol guardado por el flujo de autenticación.
        $rol = $_SESSION['user']['rol'] ?? ''; // Ignora parámetros de rol enviados por el cliente.
        // Rechaza sesiones ausentes, incompletas o fuera de los roles permitidos.
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user']) || !is_array($_SESSION['user']) || !in_array($rol, ['VENTAS', 'ADMINISTRADOR'], true)) { // Autoriza únicamente emisión comercial.
            http_response_code(403); // Informa que no hay permiso para emitir.
            exit('Acceso denegado: se requiere una sesión activa con rol VENTAS o ADMINISTRADOR.'); // Detiene la acción sin consultar datos.
        } // Termina la comprobación de autorización.
    } // Termina la autorización de roles.

    // Genera un token CSRF aleatorio y lo conserva en la sesión actual.
    private function obtenerTokenCsrf(): string // Protege generación y actualización de teléfono.
    { // Inicia la preparación de protección CSRF.
        // Crea una cadena hexadecimal segura si la sesión aún no tiene token.
        if (!isset($_SESSION['tokenCsrfFactura']) || !is_string($_SESSION['tokenCsrfFactura'])) { // Reutiliza el token durante la sesión.
            $_SESSION['tokenCsrfFactura'] = bin2hex(random_bytes(32)); // Usa bytes criptográficamente seguros.
        } // Termina la creación condicional del token.
        // Devuelve el valor asociado a la sesión autenticada.
        return $_SESSION['tokenCsrfFactura']; // No lo expone en una URL.
    } // Termina la preparación CSRF.

    // Construye la URL absoluta pública desde el nombre de servidor configurado.
    private function construirUrlPublica(int $idVenta, string $token): string // Evita aceptar un dominio incluido en la solicitud.
    { // Inicia la construcción de URL firmada.
        // Obtiene el nombre de servidor asignado por Apache.
        $servidor = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost'); // No toma HTTP_HOST controlado directamente por el navegador.
        // Sustituye nombres con caracteres fuera de la lista de host permitida.
        if (preg_match('/^[A-Za-z0-9.-]+$/D', $servidor) !== 1) { // Impide inyección de esquema o ruta en el enlace.
            $servidor = 'localhost'; // Usa un destino local seguro ante una configuración no válida.
        } // Termina la validación del nombre del host.
        // Obtiene el protocolo según la conexión configurada por el servidor web.
        $esSeguro = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off'; // Reconoce HTTPS activo.
        // Construye el esquema público usando el estado TLS del servidor.
        $esquema = $esSeguro ? 'https' : 'http'; // Evita valores de protocolo desde parámetros.
        // Agrega puertos de desarrollo no estándar cuando Apache los declara.
        $puerto = (int) ($_SERVER['SERVER_PORT'] ?? ($esSeguro ? 443 : 80)); // Usa el puerto del servidor local.
        if (($esSeguro && $puerto !== 443) || (!$esSeguro && $puerto !== 80)) { // Omite únicamente los puertos predeterminados.
            $servidor .= ':' . $puerto; // Conserva accesibilidad en XAMPP con puerto alternativo.
        } // Termina el ajuste del puerto.
        // Obtiene el directorio público del front controller.
        $directorioPublico = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))); // Convierte separadores para URL.
        // Normaliza el directorio raíz del sitio.
        $directorioPublico = $directorioPublico === '/' || $directorioPublico === '.' ? '' : rtrim($directorioPublico, '/'); // Evita barras dobles.
        // Construye la ruta pública con parámetros RFC 3986.
        return $esquema . '://' . $servidor . $directorioPublico . '/index.php?' . http_build_query(['c' => 'factura', 'a' => 'descargar', 'v' => $idVenta, 'token' => $token], '', '&', PHP_QUERY_RFC3986); // Incluye únicamente el controlador y la firma.
    } // Termina la construcción del enlace de descarga.

    // Construye el enlace oficial de WhatsApp para números mexicanos de diez dígitos.
    private function construirUrlWhatsApp(string $telefono, string $mensaje): string // Mantiene el mensaje codificado en la URL de WhatsApp.
    { // Inicia la construcción del enlace a WhatsApp.
        // Rechaza teléfonos que no cumplen el formato acordado con el cliente.
        if (preg_match('/^[0-9]{10}$/D', $telefono) !== 1) { // No abre WhatsApp con un número parcial o inválido.
            return ''; // La vista deja deshabilitada la acción.
        } // Termina la validación del teléfono.
        // Añade el prefijo internacional de México al número nacional de diez dígitos.
        $numeroInternacional = '52' . $telefono; // WhatsApp espera el código de país en wa.me.
        // Codifica el mensaje para transportarlo de forma segura en el query string.
        return 'https://wa.me/' . $numeroInternacional . '?text=' . rawurlencode($mensaje); // Usa el dominio oficial de WhatsApp.
    } // Termina la construcción de URL de WhatsApp.

    // Construye el enlace al endpoint de archivo manteniendo la firma pública.
    private function construirUrlPdf(int $idVenta, string $token): string // Evita exponer la carpeta física de facturas.
    { // Inicia la URL protegida del archivo.
        // Conserva el origen calculado para la vista del cliente.
        $urlPublica = $this->construirUrlPublica($idVenta, $token); // El token ya se verificó en la acción.
        // Añade el selector PDF sin modificar los parámetros existentes.
        return $urlPublica . '&pdf=1'; // El controlador transmitirá el PDF desde almacenamiento protegido.
    } // Termina la construcción de enlace PDF.

    // Responde con un objeto JSON y termina la ejecución de la acción.
    private function responderJson(int $codigoHttp, array $respuesta): void // Estandariza mensajes de AJAX.
    { // Inicia la respuesta JSON.
        http_response_code($codigoHttp); // Define el estado correspondiente al resultado.
        header('Content-Type: application/json; charset=utf-8'); // Indica al navegador que el cuerpo es JSON UTF-8.
        header('Cache-Control: no-store'); // Evita almacenar datos de sesión en cachés intermedias.
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); // Serializa únicamente los campos controlados.
        exit; // No continúa hacia una vista HTML.
    } // Termina la respuesta JSON.

    // Presenta una página genérica para cualquier enlace público que no sea válido.
    private function mostrarEnlaceNoDisponible(): void // No revela si el ID, el token o el archivo fallaron.
    { // Inicia la respuesta pública genérica.
        http_response_code(404); // Usa el mismo estado ante enlaces inválidos o vencidos.
        $facturaDisponible = false; // Indica a la vista que debe mostrar el mensaje neutral.
        $venta = null; // No filtra información de clientes cuando no hay token válido.
        $urlPdf = ''; // No crea un enlace de descarga ante firma inválida.
        require dirname(__DIR__) . '/views/factura/descargar.php'; // Presenta la tarjeta limpia para clientes.
        exit; // Detiene el flujo después de renderizar el mensaje.
    } // Termina la respuesta para enlace inválido.
} // Termina la clase FacturaController.
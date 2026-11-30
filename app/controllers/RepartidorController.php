<?php
// Activa la comprobación estricta de tipos para el flujo del repartidor.
declare(strict_types=1); // Reduce conversiones implícitas en identificadores y respuestas.

// Declara el controlador para la consulta de entregas y el registro de evidencias.
class RepartidorController // Coordina sesión, modelo y vistas móviles del módulo.
{ // Inicia la definición del controlador.
    // Conserva el modelo que consulta y actualiza las entregas.
    private Distribucion $distribucion; // Reutiliza el modelo ya conectado a PDO.

    // Conserva el identificador de la persona autenticada.
    private int $idEmpleadoSesion; // Se obtiene exclusivamente de la sesión verificada.

    // Indica si el usuario tiene permisos administrativos de supervisión.
    private bool $esAdministrador; // Se calcula a partir del rol guardado en la sesión.

    // Autoriza únicamente a REPARTIDOR y ADMINISTRADOR.
    public function __construct(Distribucion $distribucion) // Recibe el modelo con su conexión existente.
    { // Inicia la comprobación de acceso al módulo.
        // Lee el usuario desde la sesión autenticada.
        $usuarioSesion = $_SESSION['user'] ?? null; // No acepta identidades enviadas por formularios o URL.
        // Obtiene el rol desde la misma sesión verificada.
        $rolUsuario = is_array($usuarioSesion) ? (string) ($usuarioSesion['rol'] ?? '') : ''; // Usa una cadena vacía si no existe identidad.
        // Rechaza visitantes y roles que no participan en el módulo del repartidor.
        if (session_status() !== PHP_SESSION_ACTIVE || !is_array($usuarioSesion) || !in_array($rolUsuario, ['REPARTIDOR', 'ADMINISTRADOR'], true)) { // Aplica el acceso mínimo solicitado.
            // Comunica que la sesión no tiene permiso para el módulo.
            http_response_code(403); // Usa el estado HTTP estándar de acceso prohibido.
            // Termina antes de consultar cualquier pedido asignado.
            exit('Acceso denegado: se requiere el rol REPARTIDOR o ADMINISTRADOR.'); // Evita exponer datos operativos.
        } // Finaliza la validación del rol.
        // Conserva el modelo solo después de comprobar el acceso.
        $this->distribucion = $distribucion; // Habilita las consultas de la solicitud actual.
        // Guarda el ID autenticado para que los pedidos de repartidor se filtren en el modelo.
        $this->idEmpleadoSesion = (int) ($usuarioSesion['id_empleado'] ?? 0); // No lee el ID desde GET ni POST.
        // Activa supervisión general únicamente para el rol administrador.
        $this->esAdministrador = $rolUsuario === 'ADMINISTRADOR'; // Distingue la consulta global de la consulta propia.
        // Rechaza una sesión REPARTIDOR que no contenga un ID positivo válido.
        if (!$this->esAdministrador && $this->idEmpleadoSesion < 1) { // La propiedad del pedido depende del ID de sesión.
            // Comunica que la identidad autenticada está incompleta.
            http_response_code(403); // Deniega un estado de sesión no utilizable.
            // Detiene el flujo sin intentar consultas sin propietario.
            exit('La sesión del repartidor no es válida.'); // Protege el aislamiento entre usuarios.
        } // Finaliza la validación del identificador.
    } // Finaliza la inicialización del controlador.

    // Muestra los pedidos abiertos del repartidor autenticado o todos para administración.
    public function pedidos(): void // Atiende index.php?c=repartidor&a=pedidos.
    { // Inicia la consulta móvil de pedidos.
        // Obtiene el listado propio o el global según el rol autorizado en el constructor.
        // Crea el token CSRF para los formularios de acciones moviles si aun no existe.
        if (!isset($_SESSION['tokenRepartidor']) || !is_string($_SESSION['tokenRepartidor'])) {
            $_SESSION['tokenRepartidor'] = bin2hex(random_bytes(32));
        }
        $pedidosAsignados = $this->distribucion->listarAsignadosPorRepartidor($this->esAdministrador ? null : $this->idEmpleadoSesion); // El repartidor nunca puede escoger otro ID.
        // Conserva la identidad y el rol para la cabecera de la vista.
        $usuarioVista = $_SESSION['user']; // El constructor verificó que esta sesión exista.
        // Inicializa el mensaje temporal para confirmar o informar una acción anterior.
        $mensajeRepartidor = ''; // Mantiene limpia la primera carga de la pantalla.
        // Restringe las alertas a clases Bootstrap de éxito o error.
        $tipoMensajeRepartidor = 'success'; // El tipo se ajusta al leer el resultado guardado.
        // Recupera y consume la alerta temporal que dejó el registro de evidencia.
        if (isset($_SESSION['resultadoEstadoEntrega']) && is_array($_SESSION['resultadoEstadoEntrega'])) {
            // Recupera y consume el resultado de la accion tactil de cambio de estado.
            $mensajeRepartidor = (string) ($_SESSION['resultadoEstadoEntrega']['mensaje'] ?? '');
            // Limita la variante de alerta a las clases Bootstrap conocidas.
            $tipoMensajeRepartidor = ($_SESSION['resultadoEstadoEntrega']['tipo'] ?? '') === 'success' ? 'success' : 'danger';
            // Evita repetir el aviso tras recargar la lista.
            unset($_SESSION['resultadoEstadoEntrega']);
        } elseif (isset($_SESSION['resultadoEvidencia']) && is_array($_SESSION['resultadoEvidencia'])) { // Aplica el patrón POST-Redirect-GET.
            $mensajeRepartidor = (string) ($_SESSION['resultadoEvidencia']['mensaje'] ?? ''); // Muestra el texto generado por el servidor.
            $tipoMensajeRepartidor = ($_SESSION['resultadoEvidencia']['tipo'] ?? '') === 'success' ? 'success' : 'danger'; // Restringe el nombre de clase permitido.
            unset($_SESSION['resultadoEvidencia']); // Evita repetir el mensaje tras otra navegación.
        } // Finaliza la lectura del resultado temporal.
        // Renderiza las tarjetas de entregas pendientes para móvil y escritorio.
        require dirname(__DIR__) . '/views/repartidor/pedidos.php'; // Delega la presentación a la vista.
    } // Finaliza la consulta de pedidos asignados.

    // Cambia el estado de un pedido propio mediante una solicitud POST protegida.
    public function cambiarEstado(): void // Atiende la ruta cambiarEstado desde formularios moviles.
    { // Inicia la validacion y el cambio del estado.
        // Rechaza cualquier metodo distinto de POST para esta accion de escritura.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { // Evita ejecutar cambios mediante enlaces GET.
            http_response_code(405); // Comunica que la ruta requiere POST.
            exit('Metodo no permitido.'); // Detiene una solicitud de lectura no admitida.
        } // Finaliza la validacion del metodo HTTP.
        // Comprueba el token CSRF generado al abrir la lista de pedidos.
        $tokenEnviado = isset($_POST['token_repartidor']) && is_string($_POST['token_repartidor']) ? $_POST['token_repartidor'] : ''; // Descarta valores con estructura inesperada.
        if (!isset($_SESSION['tokenRepartidor']) || !is_string($_SESSION['tokenRepartidor']) || !hash_equals($_SESSION['tokenRepartidor'], $tokenEnviado)) { // Compara el token de la sesion actual.
            http_response_code(403); // Rechaza solicitudes sin autorizacion CSRF.
            exit('La solicitud no es valida. Actualiza tus pedidos e intentalo nuevamente.'); // Detiene el procesamiento del formulario.
        } // Finaliza la comprobacion CSRF.
        // Normaliza el identificador del pedido y el estado enviados por el formulario.
        $idPedido = isset($_POST['id_pedido']) && is_string($_POST['id_pedido']) ? filter_var($_POST['id_pedido'], FILTER_VALIDATE_INT) : false; // Acepta solo IDs escalares enteros.
        $estadoDestino = isset($_POST['estado_destino']) && is_string($_POST['estado_destino']) ? trim($_POST['estado_destino']) : ''; // Rechaza estados enviados como arreglo.
        // Define un resultado seguro para mostrar una alerta Bootstrap despues de redirigir.
        $resultadoEstado = ['tipo' => 'danger', 'mensaje' => 'No fue posible actualizar el estado del pedido.']; // Usa error como respuesta segura inicial.
        // Valida los destinos exactos admitidos por el enum confirmado en el archivo SQL.
        if ($idPedido === false || $idPedido < 1 || !in_array($estadoDestino, ['EN_CAMINO', 'NO_ENTREGADO'], true)) { // Limita las escrituras a las dos acciones requeridas.
            $resultadoEstado['mensaje'] = 'La solicitud de cambio de estado no es valida.'; // Explica que los datos deben corregirse.
        } else { // Continua solo con un pedido y destino validos.
            // Busca el pedido con el ID del repartidor autenticado o el alcance administrativo.
            $detallePedido = $this->distribucion->obtenerDetalleClientePedido((int) $idPedido, $this->esAdministrador ? null : $this->idEmpleadoSesion); // Aplica la propiedad desde la sesion.
            // Oculta pedidos inexistentes o asignados a otra persona.
            if ($detallePedido === null) { // El modelo devuelve null fuera del alcance autorizado.
                http_response_code(404); // Evita confirmar la existencia de pedidos ajenos.
                exit('Pedido no encontrado.'); // Detiene el cambio para pedidos no autorizados.
            } // Finaliza la comprobacion de propiedad.
            // Lee el estado actual directamente de la base.
            $estadoActual = (string) ($detallePedido['estado_entrega'] ?? ''); // No confia en un estado enviado por el navegador.
            // Permite iniciar ruta solamente desde POR_ASIGNAR.
            $iniciaRutaValida = $estadoDestino === 'EN_CAMINO' && $estadoActual === 'POR_ASIGNAR'; // Exige la transicion inicial real.
            // Permite reportar una falla solamente desde EN_CAMINO.
            $reporteNoEntregadoValido = $estadoDestino === 'NO_ENTREGADO' && $estadoActual === 'EN_CAMINO'; // Evita reportar pedidos fuera de ruta.
            // Evita repetir o saltar transiciones que ya no corresponden.
            if (!$iniciaRutaValida && !$reporteNoEntregadoValido) { // Rechaza estados previos que cambiaron desde la carga de pantalla.
                $resultadoEstado['mensaje'] = 'El pedido ya no permite esta accion. Actualiza tus pedidos.'; // Pide una lista actualizada.
            } else { // Continua cuando la transicion coincide con el estado guardado.
                // Recupera el motivo como texto y elimina caracteres de control.
                $motivo = isset($_POST['motivo']) && is_string($_POST['motivo']) ? trim($_POST['motivo']) : ''; // Descarta motivos con estructura inesperada.
                $motivo = preg_replace('/[\x00-\x1F\x7F]/u', '', $motivo) ?? ''; // Mantiene un valor de texto seguro.
                // Exige un motivo breve que quepa en la columna de evidencia existente.
                if ($reporteNoEntregadoValido && ($motivo === '' || strlen($motivo) > 225)) { // Obliga a explicar los reportes no entregados.
                    $resultadoEstado['mensaje'] = 'Escribe un motivo de hasta 225 caracteres para reportar el pedido.'; // Comunica el limite al repartidor.
                } else { // Intenta persistir un cambio validado.
                    try { // Convierte errores de base en una alerta controlada.
                        // Ejecuta el cambio parametrizado y vuelve a comprobar la transicion.
                        $estadoActualizado = $this->distribucion->actualizarEstadoEntrega((int) $idPedido, $estadoDestino, $reporteNoEntregadoValido ? $motivo : null); // El modelo limita el estado previo.
                        // Prepara una alerta segun el resultado real de la actualizacion.
                        $resultadoEstado = $estadoActualizado // Distingue actualizaciones confirmadas de transiciones obsoletas.
                            ? ['tipo' => 'success', 'mensaje' => $estadoDestino === 'EN_CAMINO' ? 'La ruta del pedido se inicio correctamente.' : 'El pedido se reporto como no entregado.'] // Confirma la accion finalizada.
                            : ['tipo' => 'danger', 'mensaje' => 'El pedido cambio o ya no permite esta accion. Actualiza tus pedidos.']; // Evita anunciar un cambio no aplicado.
                    } catch (Throwable $excepcion) { // Controla fallos de persistencia sin filtrar datos internos.
                        // Registra el fallo sin exponer consultas ni datos privados.
                        error_log('Fallo un cambio de estado en las acciones moviles del repartidor.'); // Guarda un mensaje tecnico generico.
                        $resultadoEstado['mensaje'] = 'Ocurrio un error al actualizar el pedido. Intentalo nuevamente.'; // Permite reintentar desde la lista.
                    } // Finaliza el manejo de errores de base.
                } // Finaliza la validacion obligatoria del motivo.
            } // Finaliza la validacion de transicion.
        } // Finaliza la validacion del destino.
        // Guarda el resultado temporal para mostrarlo en la lista despues de redirigir.
        $_SESSION['resultadoEstadoEntrega'] = $resultadoEstado; // Conserva el mensaje durante la redireccion.
        // Regresa a la lista de pedidos con el patron POST-Redirect-GET.
        header('Location: index.php?c=repartidor&a=pedidos', true, 303); // Previene el reenvio del formulario al actualizar.
        // Detiene la solicitud para evitar procesar de nuevo el formulario.
        exit; // Completa el patron POST-Redirect-GET.
    } // Finaliza la accion protegida de cambio de estado.

    // Muestra datos de contacto solo si el pedido esta dentro del alcance del usuario.
    public function detalle(): void // Atiende index.php?c=repartidor&a=detalle&id=<id_pedido>.
    { // Inicia la consulta de detalle.
        // Valida el ID solicitado como entero positivo antes de consultar el modelo.
        $idPedido = isset($_GET['id']) && is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false; // Descarta arreglos, texto libre y valores manipulados.
        // Devuelve no encontrado cuando el identificador no es válido.
        if ($idPedido === false || $idPedido < 1) { // Evita consultar identificadores inválidos.
            http_response_code(404); // No revela información de pedidos ajenos.
            exit('Pedido no encontrado.'); // Detiene el renderizado de una vista sin pedido.
        } // Finaliza la validación del identificador.
        // Busca el pedido y aplica la propiedad del repartidor desde la sesión.
        $detallePedido = $this->distribucion->obtenerDetalleClientePedido((int) $idPedido, $this->esAdministrador ? null : $this->idEmpleadoSesion); // La ruta no puede cambiar el propietario.
        // Oculta tanto pedidos inexistentes como pedidos que pertenecen a otro repartidor.
        if ($detallePedido === null) { // El modelo devuelve null si el pedido queda fuera del alcance.
            http_response_code(404); // Usa el mismo resultado para ambos casos.
            exit('Pedido no encontrado.'); // Evita confirmar si un pedido ajeno existe.
        } // Finaliza la autorización del pedido.
        // Determina si hay datos útiles para contactar al cliente o localizar la entrega.
            $datosClienteEncontrados = trim((string) ($detallePedido['nombre_razonsocial'] ?? '')) !== '' && (trim((string) ($detallePedido['telefono'] ?? '')) !== '' || trim((string) ($detallePedido['referencias_domicilio'] ?? '')) !== ''); // Exige identidad y al menos un dato de contacto del cliente.
        // Conserva la identidad autenticada para la cabecera móvil.
        $usuarioVista = $_SESSION['user']; // No usa valores de usuario enviados desde el cliente.
        // Presenta el aviso requerido cuando el cliente o sus datos de contacto no están disponibles.
        $mensajeDetalle = $datosClienteEncontrados ? '' : 'Datos del cliente no encontrados'; // Mantiene el texto esperado por la historia.
        // Renderiza el contacto, la dirección completa y las acciones del pedido.
        require dirname(__DIR__) . '/views/repartidor/detalle.php'; // Mantiene la consulta fuera de la vista.
    } // Finaliza la acción de detalle.

    // Muestra el formulario y procesa el registro de evidencia fotográfica o nota de recepción.
    public function evidencia(): void // Atiende index.php?c=repartidor&a=evidencia&id=<id_pedido>.
    { // Inicia el flujo de evidencia de entrega.
        // Valida el identificador recibido por URL como entero positivo.
        $idPedido = isset($_GET['id']) && is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false; // Rechaza arreglos y valores no numéricos.
        // Detiene la operación ante un identificador de pedido inválido.
        if ($idPedido === false || $idPedido < 1) { // No permite acceder a una evidencia sin pedido.
            http_response_code(404); // Informa que el recurso solicitado no existe.
            exit('Pedido no encontrado.'); // No presenta el formulario.
        } // Finaliza la validación del ID.
        // Recupera y autoriza el pedido antes de aceptar cualquier archivo.
        $detallePedido = $this->distribucion->obtenerDetalleClientePedido((int) $idPedido, $this->esAdministrador ? null : $this->idEmpleadoSesion); // El repartidor solo accede a sus entregas.
        // Rechaza pedidos no existentes o asignados a otra persona.
        if ($detallePedido === null) { // Oculta la existencia de recursos ajenos.
            http_response_code(404); // Devuelve un estado uniforme para seguridad.
            exit('Pedido no encontrado.'); // Detiene el procesamiento del archivo.
        } // Finaliza la autorización de pedido.
        // Genera un token CSRF estable durante la sesión de operación.
        if (!isset($_SESSION['tokenRepartidor']) || !is_string($_SESSION['tokenRepartidor'])) { // Conserva el token entre cargas y reintentos.
            $_SESSION['tokenRepartidor'] = bin2hex(random_bytes(32)); // Crea un secreto impredecible de formulario.
        } // Finaliza la inicialización del token.
        // Inicializa los mensajes de la pantalla de evidencia.
        $mensajeEvidencia = ''; // No muestra errores al abrir el formulario por primera vez.
        $tipoMensajeEvidencia = 'danger'; // Usa error como valor seguro por defecto.
        // Recupera el aviso de éxito después de una redirección GET.
        if (isset($_SESSION['resultadoEvidencia']) && is_array($_SESSION['resultadoEvidencia'])) { // Aplica POST-Redirect-GET al guardado exitoso.
            $mensajeEvidencia = (string) ($_SESSION['resultadoEvidencia']['mensaje'] ?? ''); // Recupera el mensaje temporal de la operación.
            $tipoMensajeEvidencia = ($_SESSION['resultadoEvidencia']['tipo'] ?? '') === 'success' ? 'success' : 'danger'; // Limita la clase Bootstrap a valores conocidos.
            unset($_SESSION['resultadoEvidencia']); // Consume el aviso para que no reaparezca al recargar.
        } // Finaliza la lectura del resultado de sesión.
        // Procesa evidencia exclusivamente mediante POST.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { // Mantiene lecturas y escrituras en métodos HTTP distintos.
            // Recupera el token enviado solo si su tipo es texto.
            $tokenEnviado = isset($_POST['token_repartidor']) && is_string($_POST['token_repartidor']) ? $_POST['token_repartidor'] : ''; // Descarta arreglos inesperados.
            // Rechaza solicitudes externas que no tengan el token de sesión actual.
            if (!hash_equals((string) $_SESSION['tokenRepartidor'], $tokenEnviado)) { // Evita falsificación de solicitudes entre sitios.
                http_response_code(403); // Comunica que el formulario no está autorizado.
                exit('La solicitud no es válida. Actualiza la página e inténtalo nuevamente.'); // No guarda archivos con token incorrecto.
            } // Finaliza la comprobación CSRF.
            // Recupera el nombre del receptor como texto y limpia espacios exteriores.
            $nombreRecibe = isset($_POST['nombre_recibe']) && is_string($_POST['nombre_recibe']) ? trim($_POST['nombre_recibe']) : ''; // Mantiene opcional el dato personal.
            // Elimina caracteres de control que no tienen representación válida en una nota.
            $nombreRecibe = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombreRecibe) ?? ''; // Evita almacenar saltos y caracteres de control.
            // Limita el receptor a una longitud compatible con el registro de evidencia.
            if (strlen($nombreRecibe) > 100) { // Impide que el valor exceda el tamaño razonable del formulario.
                $mensajeEvidencia = 'El nombre de quien recibe no debe superar 100 caracteres.'; // Explica cómo corregir el campo.
            } // Finaliza la validación de longitud del nombre.
            // Recupera el archivo únicamente si PHP entregó una estructura de carga válida.
            $archivoRecibido = isset($_FILES['fotografia']) && is_array($_FILES['fotografia']) ? $_FILES['fotografia'] : null; // No confía en otros campos enviados por el cliente.
            // Distingue la ausencia de archivo de errores reales en la transferencia.
            $codigoCarga = $archivoRecibido !== null ? (isset($archivoRecibido['error']) && is_scalar($archivoRecibido['error']) ? (int) $archivoRecibido['error'] : UPLOAD_ERR_EXTENSION) : UPLOAD_ERR_NO_FILE; // Normaliza el código estándar incluso con una carga malformada.
            // Permite continuar con una nota cuando no se adjuntó imagen.
            $hayFotografia = $codigoCarga !== UPLOAD_ERR_NO_FILE; // El nombre puede funcionar como evidencia textual alternativa.
            // Rechaza el envío si faltan fotografía y nombre de quien recibió.
            if ($mensajeEvidencia === '' && !$hayFotografia && $nombreRecibe === '') { // Aplica la regla de evidencia mínima en servidor.
                $mensajeEvidencia = 'Falta la evidencia de entrega'; // Presenta exactamente el mensaje del requisito.
            } // Finaliza la validación de evidencia mínima.
            // Inicializa la ruta guardada para poder borrarla si falla la persistencia.
            $rutaAbsolutaGuardada = null; // Permanece null cuando el envío se registra solo como nota.
            // Solo procesa la carga si las validaciones iniciales no detectaron errores.
            if ($mensajeEvidencia === '' && $hayFotografia) { // Continúa con MIME y tamaño cuando existe un archivo.
                // Comprueba el código de carga que devuelve PHP antes de leer el temporal.
                if ($codigoCarga !== UPLOAD_ERR_OK || !isset($archivoRecibido['tmp_name']) || !is_string($archivoRecibido['tmp_name']) || !is_uploaded_file($archivoRecibido['tmp_name'])) { // Rechaza cargas parciales o manipuladas.
                    $mensajeEvidencia = 'No se pudo recibir la fotografía. Selecciónala nuevamente e inténtalo otra vez.'; // Permite reintentar sin cerrar sesión.
                } else { // Valida el tamaño y el contenido del archivo recibido.
                    // Define el límite de archivo permitido después de la compresión en el navegador.
                    $tamanoArchivo = isset($archivoRecibido['size']) && is_scalar($archivoRecibido['size']) ? (int) $archivoRecibido['size'] : 0; // No confía en la etiqueta de tipo del navegador.
                    // Rechaza archivos vacíos o mayores al límite de ocho megabytes de PHP.
                    if ($tamanoArchivo < 1 || $tamanoArchivo > 8 * 1024 * 1024) { // Controla el tamaño real informado por PHP.
                        $mensajeEvidencia = 'La fotografía debe pesar menos de 8 MB. Selecciónala nuevamente.'; // Informa el límite que debe respetarse.
                    } else { // Comprueba MIME real y estructura de imagen.
                        // Comprueba que PHP tenga Fileinfo para validar el MIME real antes de almacenar.
                        if (!class_exists('finfo')) { // No confía en el tipo enviado si falta la extensión requerida.
                            $mensajeEvidencia = 'No está disponible la validación segura de imágenes. Inténtalo más tarde.'; // Informa el problema y no almacena archivos sin validar.
                        } else { // Valida MIME, estructura y dimensiones de la fotografía.
                            // Inspecciona el tipo real de archivo usando la extensión Fileinfo de PHP.
                            $detectorMime = new finfo(FILEINFO_MIME_TYPE); // No usa el tipo declarado en el formulario.
                            // Obtiene MIME desde el contenido temporal recibido.
                            $mimeReal = $detectorMime->file($archivoRecibido['tmp_name']); // Identifica el formato real del archivo.
                            // Permite solo los tres formatos de imagen definidos por el contexto técnico.
                            $extensionesPermitidas = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']; // Relaciona MIME validado con extensión fija.
                            // Verifica que el contenido también se pueda interpretar como imagen.
                            $datosImagen = @getimagesize($archivoRecibido['tmp_name']); // Descarta archivos arbitrarios renombrados con extensión de imagen.
                            // Rechaza formatos no admitidos, datos corruptos o imágenes de dimensiones excesivas.
                            if (!isset($extensionesPermitidas[$mimeReal]) || $datosImagen === false || ($datosImagen['mime'] ?? '') !== $mimeReal || (int) ($datosImagen[0] ?? 0) > 12000 || (int) ($datosImagen[1] ?? 0) > 12000 || (int) ($datosImagen[0] ?? 0) * (int) ($datosImagen[1] ?? 0) > 40000000) { // Repite validación por contenido real y limita imágenes desproporcionadas.
                                $mensajeEvidencia = 'El formato de imagen no es válido. Usa JPG, PNG o WebP.'; // Informa los formatos aceptados.
                            } else { // Prepara un nombre seguro y mueve el archivo a su carpeta pública.
                                try { // Captura fallos al crear directorios o generar el nombre.
                                    // Calcula la carpeta física desde la raíz del proyecto.
                                    $directorioEvidencias = dirname(__DIR__, 2) . '/public/uploads/evidencias'; // Mantiene los archivos dentro del directorio solicitado.
                                    // Crea automáticamente el directorio si todavía no existe.
                                    if (!is_dir($directorioEvidencias) && !mkdir($directorioEvidencias, 0755, true) && !is_dir($directorioEvidencias)) { // Tolera que otro proceso lo cree simultáneamente.
                                        throw new RuntimeException('No fue posible preparar el almacenamiento de evidencias.'); // Deja el pedido pendiente para reintentar.
                                    } // Finaliza la creación del directorio.
                                    // Crea un nombre aleatorio no controlado por el usuario.
                                    $nombreArchivo = 'evidencia_PED_' . (int) $idPedido . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extensionesPermitidas[$mimeReal]; // Evita colisiones y nombres ejecutables.
                                    // Compone la ruta física completa del nuevo archivo.
                                    $rutaAbsolutaGuardada = $directorioEvidencias . '/' . $nombreArchivo; // Conserva el directorio fuera de la entrada del usuario.
                                    // Mueve el archivo temporal de PHP a la carpeta final pública.
                                    if (!move_uploaded_file($archivoRecibido['tmp_name'], $rutaAbsolutaGuardada)) { // Comprueba el resultado real de la transferencia.
                                        $rutaAbsolutaGuardada = null; // No intenta eliminar una ruta que no se creó.
                                        throw new RuntimeException('No fue posible guardar la fotografía. Inténtalo nuevamente.'); // Informa un error recuperable.
                                    } // Finaliza la comprobación del movimiento del archivo.
                                    // Conserva en la base una ruta relativa desde public/.
                                    $rutaRelativaFoto = 'uploads/evidencias/' . $nombreArchivo; // Permite abrir la evidencia desde la aplicación.
                                } catch (Throwable $excepcion) { // Controla fallos de sistema de archivos sin perder la sesión.
                                    error_log('Falló el almacenamiento de evidencia del módulo de reparto.'); // Registra un mensaje genérico sin datos de archivo.
                                    $mensajeEvidencia = $excepcion instanceof RuntimeException ? $excepcion->getMessage() : 'Ocurrió un error al guardar la fotografía. Inténtalo nuevamente.'; // Presenta errores controlados para permitir otro intento.
                                } // Finaliza el control de almacenamiento.
                            } // Finaliza la comprobación de formato de imagen.
                        } // Finaliza la validación segura de MIME y Fileinfo.
                    } // Finaliza el control de tamaño.
                } // Finaliza la recepción del archivo.
            } else { // Conserva una cadena vacía cuando solo se recibió una nota del receptor.
                $rutaRelativaFoto = ''; // La columna de evidencia almacenará la nota mediante el modelo.
            } // Finaliza el procesamiento condicional de la fotografía.
            // Guarda la evidencia solo cuando no hubo error de validación o almacenamiento.
            if ($mensajeEvidencia === '') { // No actualiza el estado si falló cualquier comprobación.
                try { // Controla errores PDO manteniendo el archivo disponible solo mientras se intenta guardar.
                    // Registra evidencia, fecha y estado, aplicando de nuevo la propiedad del pedido.
                    $evidenciaRegistrada = $this->distribucion->registrarEvidenciaEntrega((int) $idPedido, $rutaRelativaFoto, $nombreRecibe, $this->esAdministrador ? null : $this->idEmpleadoSesion); // La autorización se repite en el modelo.
                    // Rechaza entregas que ya cambiaron o no se pueden actualizar.
                    if (!$evidenciaRegistrada) { // Evita una confirmación visual sin cambio en la base.
                        $mensajeEvidencia = 'La entrega ya fue registrada o dejó de estar asignada. Actualiza tus pedidos.'; // Informa una condición de negocio recuperable.
                    } else { // Prepara el resultado de éxito para la siguiente carga.
                        $_SESSION['resultadoEvidencia'] = ['tipo' => 'success', 'mensaje' => 'La evidencia de entrega se guardó correctamente.']; // Muestra una alerta verde luego de redirigir.
                        header('Location: index.php?c=repartidor&a=evidencia&id=' . (int) $idPedido, true, 303); // Aplica POST-Redirect-GET.
                        exit; // Evita volver a procesar el archivo al actualizar.
                    } // Finaliza el resultado de guardado.
                } catch (Throwable $excepcion) { // Oculta detalles internos de base de datos.
                    error_log('Falló la actualización del registro de evidencia de entrega.'); // Registra el fallo sin datos personales ni SQL.
                    $mensajeEvidencia = 'Ocurrió un error al guardar la evidencia. La sesión sigue activa; inténtalo nuevamente.'; // Permite reintentar sin cerrar la sesión.
                } // Finaliza el manejo del error de actualización.
                // Elimina la imagen nueva cuando no se pudo guardar su referencia en la base.
                if ($mensajeEvidencia !== '' && $rutaAbsolutaGuardada !== null && is_file($rutaAbsolutaGuardada)) { // Evita archivos huérfanos en un pedido que no se actualizó.
                    unlink($rutaAbsolutaGuardada); // Limpia únicamente la ruta generada por este controlador.
                } // Finaliza la limpieza de archivos no referenciados.
            } // Finaliza la persistencia de evidencia.
        } // Finaliza el procesamiento de POST.
        // Conserva la identidad autenticada para la vista de evidencia.
        $usuarioVista = $_SESSION['user']; // Mantiene el nombre y rol de la sesión.
        // Indica si la entrega ya fue cerrada y el formulario debe ocultarse.
        $entregaFinalizada = (string) ($detallePedido['estado_entrega'] ?? '') === 'ENTREGADO'; // Evita capturar evidencia de una entrega ya finalizada.
        // Renderiza la cámara/archivo, nombre opcional y estado de guardado.
        require dirname(__DIR__) . '/views/repartidor/evidencia.php'; // Mantiene el HTML en su vista aislada.
    } // Finaliza la acción de evidencia.
} // Finaliza la definición de RepartidorController.

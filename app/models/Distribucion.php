<?php
// Activa la comprobación estricta de tipos para las operaciones de distribución.
declare(strict_types=1); // Evita conversiones implícitas al consultar y asignar pedidos.

// Declara el modelo responsable de las consultas y escrituras de distribución.
class Distribucion // Mantiene el acceso a la base de datos fuera del controlador y las vistas.
{ // Inicia la definición del modelo.
    // Conserva la conexión PDO compartida por la aplicación.
    private PDO $db; // Reutiliza la conexión configurada en el punto de entrada.

    // Recibe la conexión ya configurada sin abrir otra conexión al SGBD.
    public function __construct(PDO $db) // Inyecta la dependencia requerida por las consultas.
    { // Inicia la asignación de la conexión.
        // Guarda PDO para utilizarlo en todos los métodos del modelo.
        $this->db = $db; // Mantiene una única conexión por solicitud.
    } // Finaliza el constructor.

    // Obtiene pedidos preparados que todavía no tienen repartidor ni registro de distribución.
    public function obtenerPedidosTerminados(): array // Devuelve una fila por pedido disponible para asignación.
    { // Inicia la consulta de pedidos listos.
        // Prepara una lectura con folio, cliente, dirección, colonia, artículos e importe.
        $consulta = $this->db->prepare('SELECT p.id_pedido, v.folio_nota, c.nombre_razonsocial, p.direccion_entrega, c.colonia, COUNT(t.id_detalle_ticket) AS cantidad_articulos, COALESCE(SUM(t.total), 0) AS total_pedido ' // Incluye los datos que la tarjeta de asignación necesita presentar.
            . 'FROM pedido AS p ' // Usa pedido como entidad principal de la disponibilidad.
            . 'INNER JOIN venta AS v ON v.id_venta = p.id_venta ' // Recupera el folio visible de la venta relacionada.
            . 'INNER JOIN cliente AS c ON c.id_cliente = v.id_cliente ' // Recupera el nombre y la colonia del cliente.
            . 'LEFT JOIN ticket AS t ON t.id_venta = v.id_venta ' // Conserva pedidos aunque el detalle esté vacío.
            . 'LEFT JOIN distribution AS d ON d.id_pedido = p.id_pedido ' // Excluye pedidos que ya tienen asignación registrada.
            . 'WHERE p.estado_preparacion = :estado_preparado AND p.id_empleado_rep IS NULL AND d.id_distribucion IS NULL ' // Solo toma pedidos preparados y aún no asignados.
            . 'GROUP BY p.id_pedido, v.folio_nota, c.nombre_razonsocial, p.direccion_entrega, c.colonia ' // Agrupa los artículos para devolver una tarjeta por pedido.
            . 'ORDER BY v.fecha_venta ASC, p.id_pedido ASC'); // Prioriza los pedidos más antiguos.
        // Ejecuta la consulta con el único estado compatible con el ENUM real de pedido.
        $consulta->execute([':estado_preparado' => 'PREPARADO']); // Mantiene el estado fuera de la instrucción SQL.
        // Devuelve filas asociativas para que el controlador las prepare para la vista.
        return $consulta->fetchAll(PDO::FETCH_ASSOC); // No modifica ninguna tabla.
    } // Finaliza la consulta de pedidos disponibles.

    // Obtiene repartidores activos para asignación o filtrado del tablero.
    public function obtenerRepartidoresDisponibles(): array // Devuelve identidad y nombre de cada repartidor activo.
    { // Inicia la lectura de repartidores.
        // Prepara la consulta con los campos de identificación y nombre disponibles en empleado.
        $consulta = $this->db->prepare("SELECT id_empleado, CONCAT_WS(' ', nombre, NULLIF(seg_nombre, ''), apellido_p, NULLIF(apellido_m, '')) AS nombre_completo FROM empleado WHERE rol = :rol_repartidor AND estado = :estado_activo ORDER BY nombre, apellido_p, apellido_m"); // Excluye cuentas inactivas y otros roles.
        // Ejecuta la consulta con valores parametrizados y estado activo verdadero.
        $consulta->execute([':rol_repartidor' => 'REPARTIDOR', ':estado_activo' => 1]); // Respeta el ENUM de roles existente.
        // Entrega el listado asociativo sin exponer información sensible de las cuentas.
        return $consulta->fetchAll(PDO::FETCH_ASSOC); // Omite contraseñas y datos que no usa distribución.
    } // Finaliza la consulta de repartidores activos.

    // Asigna varios pedidos preparados a un repartidor dentro de una transacción.
    public function asignarPedidos(array $idsPedidos, int $idRepartidor): bool // Recibe IDs seleccionados y un repartidor validado por el controlador.
    { // Inicia la asignación transaccional.
        // Normaliza los identificadores a enteros positivos y elimina selecciones duplicadas.
        $idsNormalizados = array_values(array_unique(array_filter(array_map('intval', $idsPedidos), static fn (int $id): bool => $id > 0))); // Evita repetir una inserción con el mismo pedido.
        // Rechaza una lista vacía o un repartidor inválido antes de abrir la transacción.
        if ($idsNormalizados === [] || $idRepartidor < 1) { // La operación requiere pedidos y un destinatario válido.
            throw new InvalidArgumentException('Selecciona al menos un pedido y un repartidor válido.'); // Explica el dato requerido sin consultar la base.
        } // Finaliza la validación inicial.

        // Inicia la transacción para que todas las asignaciones se confirmen o reviertan juntas.
        $this->db->beginTransaction(); // Evita dejar pedidos parcialmente asignados.
        // Intenta mantener la consistencia incluso cuando una consulta falla durante el proceso.
        try { // Agrupa verificaciones, inserciones y actualizaciones en una unidad atómica.
            // Bloquea y confirma que la cuenta seleccionada siga activa y tenga rol repartidor.
            $consultaRepartidor = $this->db->prepare('SELECT id_empleado FROM empleado WHERE id_empleado = :id_empleado AND rol = :rol_repartidor AND estado = :estado_activo FOR UPDATE'); // Evita asignar a una cuenta inactiva.
            // Ejecuta la verificación usando el ID validado y valores fijos para el rol y estado.
            $consultaRepartidor->execute([':id_empleado' => $idRepartidor, ':rol_repartidor' => 'REPARTIDOR', ':estado_activo' => 1]); // Bloquea la fila mientras dura la transacción.
            // Detiene la operación si el repartidor ya no está disponible.
            if ($consultaRepartidor->fetchColumn() === false) { // Revalida el listado presentado antes del envío.
                throw new RuntimeException('El repartidor seleccionado ya no está disponible.'); // Hace que la transacción se revierta.
            } // Finaliza la validación del repartidor.

            // Prepara una verificación bloqueante para cada pedido seleccionado.
            $consultaPedido = $this->db->prepare('SELECT p.id_pedido FROM pedido AS p LEFT JOIN distribution AS d ON d.id_pedido = p.id_pedido WHERE p.id_pedido = :id_pedido AND p.estado_preparacion = :estado_preparado AND p.id_empleado_rep IS NULL AND d.id_distribucion IS NULL FOR UPDATE'); // Evita doble asignación concurrente.
            // Prepara el registro de logística usando el estado permitido por el ENUM real.
            $insertarDistribucion = $this->db->prepare('INSERT INTO distribution (id_pedido, estado_entrega) VALUES (:id_pedido, :estado_entrega)'); // La tabla real se confirmó con SHOW TABLES.
            // Prepara la actualización del repartidor en la fila existente del pedido.
            $actualizarPedido = $this->db->prepare('UPDATE pedido SET id_empleado_rep = :id_repartidor WHERE id_pedido = :id_pedido AND estado_preparacion = :estado_preparado AND id_empleado_rep IS NULL'); // No escribe un estado ajeno al ENUM estado_preparacion.

            // Recorre los IDs normalizados y valida cada pedido antes de persistir su asignación.
            foreach ($idsNormalizados as $idPedido) { // La transacción cubre la selección completa.
                // Comprueba que el pedido todavía esté preparado, libre y sin distribución.
                $consultaPedido->execute([':id_pedido' => $idPedido, ':estado_preparado' => 'PREPARADO']); // Bloquea la fila hasta confirmar o revertir.
                // Aborta la lista completa si el pedido ya cambió o no existe.
                if ($consultaPedido->fetchColumn() === false) { // Evita crear asignaciones duplicadas o inválidas.
                    throw new RuntimeException('Uno de los pedidos seleccionados ya no está disponible. Actualiza la lista e inténtalo nuevamente.'); // Revierte cualquier operación anterior de esta transacción.
                } // Finaliza la validación de disponibilidad del pedido.
                // Registra la asignación con el valor que el esquema admite para un pedido recién asignado.
                $insertarDistribucion->execute([':id_pedido' => $idPedido, ':estado_entrega' => 'POR_ASIGNAR']); // El ENUM real no admite el literal ASIGNADO.
                // Asocia el repartidor al pedido sin alterar su estado de preparación PREPARADO.
                $actualizarPedido->execute([':id_repartidor' => $idRepartidor, ':id_pedido' => $idPedido, ':estado_preparado' => 'PREPARADO']); // La asignación se representa en distribution.estado_entrega.
                // Confirma que la fila de pedido se haya actualizado como se esperaba.
                if ($actualizarPedido->rowCount() !== 1) { // Evita confirmar una asignación que no quedó vinculada al pedido.
                    throw new RuntimeException('No fue posible vincular el pedido con el repartidor seleccionado.'); // Revierte la inserción asociada.
                } // Finaliza la comprobación de actualización.
            } // Finaliza la asignación de todos los pedidos.

            // Confirma de forma conjunta las inserciones y vínculos preparados.
            $this->db->commit(); // Hace visibles las asignaciones completas.
            // Informa al controlador que la transacción terminó correctamente.
            return true; // Permite presentar una notificación de éxito.
        } catch (Throwable $excepcion) { // Controla errores de consulta, validación o integridad.
            // Revierte cualquier cambio parcial que todavía esté pendiente.
            if ($this->db->inTransaction()) { // Evita intentar revertir una transacción ya cerrada.
                $this->db->rollBack(); // Deja el conjunto de pedidos como estaba antes del envío.
            } // Finaliza la reversión condicional.
            // Propaga el error para que el controlador presente un aviso controlado.
            throw $excepcion; // Conserva el motivo técnico para el registro interno.
        } // Finaliza el control atómico de la asignación.
    } // Finaliza la asignación de pedidos.

    // Consulta las entregas y aplica filtros opcionales de fecha de asignación y repartidor.
    public function consultarTableroEntregas(?string $fecha, ?int $idRepartidor): array // Devuelve los datos visibles del tablero Kanban.
    { // Inicia la consulta del tablero.
        // Inicializa condiciones y parámetros para construir filtros opcionales seguros.
        $condiciones = []; // Solo contiene fragmentos SQL constantes definidos aquí.
        // Inicializa valores parametrizados para fecha y repartidor.
        $parametros = []; // Ningún valor de la solicitud se concatena al SQL.
        // Agrega el filtro de fecha únicamente cuando el controlador validó una fecha.
        if ($fecha !== null && $fecha !== '') { // Permite mostrar todas las fechas si el filtro está vacío.
            $condiciones[] = 'DATE(d.fecha_asignacion) = :fecha_asignacion'; // Filtra por el día en que se asignó la entrega.
            $parametros[':fecha_asignacion'] = $fecha; // Conserva la fecha como parámetro de la sentencia.
        } // Finaliza la incorporación del filtro de fecha.
        // Agrega el filtro de repartidor únicamente cuando se eligió un ID positivo.
        if ($idRepartidor !== null && $idRepartidor > 0) { // Permite mostrar todos los repartidores cuando no hay selección.
            $condiciones[] = 'p.id_empleado_rep = :id_repartidor'; // Filtra usando la relación guardada en pedido.
            $parametros[':id_repartidor'] = $idRepartidor; // Vincula el identificador con tipo entero.
        } // Finaliza la incorporación del filtro de repartidor.
        // Construye la cláusula WHERE solo con expresiones estáticas ya definidas.
        $filtroSql = $condiciones === [] ? '' : ' WHERE ' . implode(' AND ', $condiciones); // Evita SQL dinámico proveniente del usuario.
        // Prepara la lectura de entrega, pedido, cliente y nombre del repartidor.
        $consultaSql = 'SELECT d.id_distribucion, d.id_pedido, d.fecha_asignacion, d.fecha_entrega, d.estado_entrega, d.evidencia_entrega_url, ' // Recupera estado y fechas de la logística.
            . 'v.folio_nota, c.nombre_razonsocial, p.direccion_entrega, ' // Recupera folio, cliente y destino.
            . 'CONCAT_WS(\' \', e.nombre, NULLIF(e.seg_nombre, \'\'), e.apellido_p, NULLIF(e.apellido_m, \'\')) AS nombre_repartidor ' // Presenta el nombre legible de la cuenta asignada.
            . 'FROM distribution AS d ' // Usa el nombre confirmado de la tabla real.
            . 'INNER JOIN pedido AS p ON p.id_pedido = d.id_pedido ' // Relaciona la asignación con su pedido.
            . 'INNER JOIN venta AS v ON v.id_venta = p.id_venta ' // Recupera el folio de la venta.
            . 'INNER JOIN cliente AS c ON c.id_cliente = v.id_cliente ' // Recupera el cliente asociado a la venta.
            . 'LEFT JOIN empleado AS e ON e.id_empleado = p.id_empleado_rep' // Conserva entregas aunque la relación de empleado no esté disponible.
            . $filtroSql // Añade solamente los criterios fijos que correspondan.
            . ' ORDER BY d.fecha_asignacion DESC, d.id_distribucion DESC'; // Coloca arriba las asignaciones más recientes.
        // Prepara la consulta para que los filtros permanezcan separados del SQL.
        $consulta = $this->db->prepare($consultaSql); // Usa PDO con preparaciones nativas.
        // Ejecuta la consulta con cero o más parámetros permitidos.
        $consulta->execute($parametros); // Mantiene la fecha y el ID fuera del texto SQL.
        // Devuelve las filas asociativas que el controlador organizará por estado.
        return $consulta->fetchAll(PDO::FETCH_ASSOC); // Realiza únicamente una operación de lectura.
    } // Finaliza la consulta del tablero.

    // Lista las entregas pendientes de una persona repartidora o todas para administración.
    public function listarAsignadosPorRepartidor(?int $idRepartidor): array // El valor null solo se utiliza en la vista administrativa.
    { // Inicia la consulta móvil de pedidos asignados.
        // Inicializa el filtro SQL y sus valores asociados.
        $filtroRepartidor = ''; // Mantiene la consulta general de administración sin restricción individual.
        $parametros = [':estado_asignado' => 'POR_ASIGNAR', ':estado_ruta' => 'EN_CAMINO']; // Conserva estados válidos del ENUM real.
        // Limita estrictamente los resultados cuando se recibió el ID del repartidor autenticado.
        if ($idRepartidor !== null) { // La sesión de REPARTIDOR siempre aporta su propio identificador.
            $filtroRepartidor = ' AND p.id_empleado_rep = :id_repartidor'; // No permite elegir otro repartidor desde la URL.
            $parametros[':id_repartidor'] = $idRepartidor; // Vincula el identificador de sesión como parámetro.
        } // Finaliza la preparación del filtro de persona.
        // Prepara la consulta agregada de folio, cliente, dirección, productos e importe.
        $consulta = $this->db->prepare('SELECT p.id_pedido, v.folio_nota, c.nombre_razonsocial, p.direccion_entrega, ' // Recupera los datos principales que necesita cada tarjeta móvil.
            . 'COUNT(DISTINCT t.id_detalle_ticket) AS cantidad_articulos, v.total_venta, d.estado_entrega, d.fecha_asignacion ' // Cuenta líneas de artículos sin duplicarlas en la agrupación.
            . 'FROM distribution AS d ' // Usa el nombre real de la tabla confirmado para este sistema.
            . 'INNER JOIN pedido AS p ON p.id_pedido = d.id_pedido ' // Relaciona cada entrega con su pedido.
            . 'INNER JOIN venta AS v ON v.id_venta = p.id_venta ' // Recupera folio y total de la venta.
            . 'LEFT JOIN cliente AS c ON c.id_cliente = v.id_cliente ' // Conserva el pedido si faltaran datos del cliente.
            . 'LEFT JOIN ticket AS t ON t.id_venta = v.id_venta ' // Calcula cuántos renglones de productos tiene el pedido.
            . 'WHERE d.estado_entrega IN (:estado_asignado, :estado_ruta)' // Excluye entregas concluidas o no realizadas.
            . $filtroRepartidor // Añade solo una condición SQL fija para el repartidor autenticado.
            . ' GROUP BY p.id_pedido, v.folio_nota, c.nombre_razonsocial, p.direccion_entrega, v.total_venta, d.estado_entrega, d.fecha_asignacion' // Agrupa la información en una tarjeta por pedido.
            . ' ORDER BY d.fecha_asignacion ASC, p.id_pedido ASC'); // Presenta primero las asignaciones más antiguas.
        // Ejecuta la lectura con parámetros preparados y valores del enum existente.
        $consulta->execute($parametros); // Mantiene IDs y estados fuera de la instrucción SQL.
        // Devuelve la lista asociativa para que el controlador la entregue a la vista.
        return $consulta->fetchAll(PDO::FETCH_ASSOC); // No realiza cambios en la base de datos.
    } // Finaliza la consulta de entregas pendientes.

    // Obtiene el detalle de un pedido y opcionalmente restringe el resultado a un repartidor.
    public function obtenerDetalleClientePedido(int $idPedido, ?int $idRepartidor): ?array // Null permite la supervisión administrativa de todos los pedidos.
    { // Inicia la búsqueda de datos de contacto y entrega.
        // Prepara una consulta con datos del cliente y los metadatos de la entrega.
        $consulta = $this->db->prepare('SELECT p.id_pedido, v.folio_nota, v.total_venta, d.estado_entrega, d.evidencia_entrega_url, ' // Identifica el pedido y su situación logística.
            . 'c.nombre_razonsocial, c.telefono, p.direccion_entrega, ' // Obtiene contacto y dirección de entrega registrados.
            . "CONCAT_WS(', ', NULLIF(c.calle, ''), NULLIF(c.colonia, ''), NULLIF(c.codigo_postal, ''), NULLIF(c.ciudad, '')) AS referencias_domicilio, " // Usa los campos existentes como referencias adicionales.
            . 'COUNT(DISTINCT t.id_detalle_ticket) AS cantidad_articulos ' // Cuenta los artículos sin duplicarlos.
            . 'FROM distribution AS d ' // Selecciona solo pedidos con registro de distribución.
            . 'INNER JOIN pedido AS p ON p.id_pedido = d.id_pedido ' // Confirma que el identificador pertenezca a una entrega.
            . 'INNER JOIN venta AS v ON v.id_venta = p.id_venta ' // Recupera la venta y su folio.
            . 'LEFT JOIN cliente AS c ON c.id_cliente = v.id_cliente ' // Conserva el pedido si el cliente no está disponible.
            . 'LEFT JOIN ticket AS t ON t.id_venta = v.id_venta ' // Calcula el conteo del detalle asociado.
            . 'WHERE p.id_pedido = :id_pedido AND (:repartidor_sin_filtro IS NULL OR p.id_empleado_rep = :id_repartidor) ' // Rechaza pedidos ajenos cuando el actor es repartidor.
            . 'GROUP BY p.id_pedido, v.folio_nota, v.total_venta, d.estado_entrega, d.evidencia_entrega_url, c.nombre_razonsocial, c.telefono, p.direccion_entrega, c.calle, c.colonia, c.codigo_postal, c.ciudad LIMIT 1'); // Reduce el resultado al pedido solicitado.
        // Ejecuta la lectura con ID de pedido y alcance de acceso parametrizados.
        $consulta->execute([':id_pedido' => $idPedido, ':repartidor_sin_filtro' => $idRepartidor, ':id_repartidor' => $idRepartidor]); // Usa nombres de parámetros distintos para preparaciones nativas.
        // Recupera el registro o indica que el pedido no existe o no pertenece al usuario.
        $detallePedido = $consulta->fetch(PDO::FETCH_ASSOC); // Mantiene diferenciados los pedidos autorizados.
        // Devuelve una fila asociativa o null si no se encontró dentro del alcance permitido.
        return $detallePedido === false ? null : $detallePedido; // Evita exponer si un ID ajeno sí existe.
    } // Finaliza la búsqueda del detalle del pedido.

    // Registra evidencia, hora y estado de entrega para un pedido asignado.
    public function registrarEvidenciaEntrega(int $idPedido, string $rutaFoto, string $nombreRecibe, ?int $idRepartidor): bool // Null se limita a acciones de supervisión administrativa.
    { // Inicia la actualización de la entrega.
        // Determina si existe una imagen almacenada o una nota de recepción capturada.
        $evidenciaPersistida = trim($rutaFoto) !== '' ? trim($rutaFoto) : 'Recepción registrada por: ' . trim($nombreRecibe); // Usa el campo existente para guardar una ruta o nota.
        // Rechaza llamadas sin evidencia de imagen ni nombre de recepción.
        if ($idPedido < 1 || trim($evidenciaPersistida) === '' || ($rutaFoto === '' && trim($nombreRecibe) === '')) { // Repite en modelo la regla obligatoria del formulario.
            return false; // Evita marcar entregas sin evidencia.
        } // Finaliza la validación de la evidencia.
        // Prepara la actualización solo para entregas todavía asignadas o en camino.
        $consulta = $this->db->prepare('UPDATE distribution AS d INNER JOIN pedido AS p ON p.id_pedido = d.id_pedido SET d.evidencia_entrega_url = :evidencia, d.fecha_entrega = CURRENT_TIMESTAMP, d.estado_entrega = :estado_entregado WHERE p.id_pedido = :id_pedido AND (:repartidor_sin_filtro IS NULL OR p.id_empleado_rep = :id_repartidor) AND d.estado_entrega IN (:estado_asignado, :estado_ruta)'); // Impide cerrar pedidos ajenos o ya concluidos.
        // Ejecuta el cambio con evidencia, estados e identidad completamente parametrizados.
        $consulta->execute([ // Conserva los valores externos fuera del SQL.
            ':evidencia' => $evidenciaPersistida, // Guarda ruta relativa o nota dentro de la columna existente.
            ':estado_entregado' => 'ENTREGADO', // Usa el literal permitido por el enum real de distribution.
            ':id_pedido' => $idPedido, // Limita la actualización a un único pedido.
            ':repartidor_sin_filtro' => $idRepartidor, // Permite consulta global solo si el actor es administrador.
            ':id_repartidor' => $idRepartidor, // Aplica la propiedad del pedido para repartidores.
            ':estado_asignado' => 'POR_ASIGNAR', // Acepta una entrega que todavía no inició la ruta.
            ':estado_ruta' => 'EN_CAMINO', // Acepta una entrega actualmente en camino.
        ]); // Finaliza la actualización parametrizada.
        // Informa si la entrega pasó efectivamente a estado ENTREGADO.
        return $consulta->rowCount() === 1; // No confirma pedidos inexistentes, ajenos o ya terminados.
    } // Finaliza el registro de evidencia de entrega.


    // Actualiza una entrega a EN_CAMINO o NO_ENTREGADO con sus reglas de transicion.
    public function actualizarEstadoEntrega(int $idPedido, string $nuevoEstado, ?string $motivo = null): bool // Recibe el pedido, el destino y el motivo opcional.
    { // Inicia la actualizacion parametrizada del estado.
        // Rechaza identificadores invalidos y destinos fuera de las dos acciones moviles.
        if ($idPedido < 1 || !in_array($nuevoEstado, ['EN_CAMINO', 'NO_ENTREGADO'], true)) { // Limita la escritura a los estados confirmados en el enum.
            return false; // No ejecuta SQL con datos invalidos.
        } // Finaliza la validacion inicial.
        // Prepara el cambio de ruta solo si el pedido todavia esta POR_ASIGNAR.
        if ($nuevoEstado === 'EN_CAMINO') { // Restringe el inicio de ruta a la transicion inicial.
            $consulta = $this->db->prepare('UPDATE distribution SET estado_entrega = :estado_destino WHERE id_pedido = :id_pedido AND estado_entrega = :estado_actual'); // No permite repetir ni saltar transiciones.
            // Ejecuta el cambio con el pedido y los estados parametrizados.
            $consulta->execute([':estado_destino' => 'EN_CAMINO', ':id_pedido' => $idPedido, ':estado_actual' => 'POR_ASIGNAR']); // Conserva todos los valores fuera del SQL.
        } else { // Procesa el unico otro destino admitido, NO_ENTREGADO.
            // Limpia el motivo antes de guardarlo en la columna de evidencia existente.
            $motivoNormalizado = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $motivo)); // Descarta caracteres de control.
            // Rechaza motivos vacios o superiores al espacio disponible en VARCHAR(255).
            if ($motivoNormalizado === '' || strlen($motivoNormalizado) > 225) { // Reserva espacio para el prefijo de motivo.
                return false; // No registra una entrega fallida sin explicacion.
            } // Finaliza la validacion del motivo.
            // Prepara el cierre fallido con fecha actual y solo desde estado EN_CAMINO.
            $consulta = $this->db->prepare('UPDATE distribution SET estado_entrega = :estado_destino, fecha_entrega = NOW(), evidencia_entrega_url = :evidencia WHERE id_pedido = :id_pedido AND estado_entrega = :estado_actual'); // Mantiene el cambio atomico en una sentencia parametrizada.
            // Guarda el motivo y cambia el estado con valores parametrizados.
            $consulta->execute([':estado_destino' => 'NO_ENTREGADO', ':evidencia' => 'MOTIVO_NO_ENTREGA: ' . $motivoNormalizado, ':id_pedido' => $idPedido, ':estado_actual' => 'EN_CAMINO']); // Registra fecha y motivo sin modificar el esquema.
        } // Finaliza la seleccion de transicion.
        // Confirma que una sola entrega cambio efectivamente de estado.
        return $consulta->rowCount() === 1; // Informa si el pedido existia y conservaba el estado previo esperado.
    } // Finaliza la actualizacion del estado de entrega.

} // Finaliza la definición de Distribucion.

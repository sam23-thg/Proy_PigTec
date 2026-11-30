<?php
// Activa la comprobación estricta de tipos para el modelo de facturación.
declare(strict_types=1); // Mantiene tipos previsibles en consultas y generación del archivo.

// Declara el modelo que consulta ventas y produce comprobantes PDF nativos.
class Factura // Separa la lectura de datos y el formato PDF del flujo HTTP.
{ // Inicia la definición de la clase Factura.
    // Conserva la conexión PDO recibida desde el enrutador.
    private PDO $baseDatos; // Permite consultar y actualizar únicamente los datos del módulo.
    // Conserva la raíz del proyecto para construir rutas de almacenamiento seguras.
    private string $raizProyecto; // Evita depender del directorio de ejecución de PHP.
    // Conserva la clave secreta usada para firmar los enlaces públicos.
    private string $claveSecreta; // Mantiene el secreto fuera de las vistas y de la URL.

    // Recibe PDO y carga el secreto desde el archivo de entorno existente.
    public function __construct(PDO $baseDatos) // Reutiliza la conexión configurada por la aplicación.
    { // Inicia la preparación del modelo.
        // Guarda la conexión compartida con las demás solicitudes.
        $this->baseDatos = $baseDatos; // Evita abrir una conexión adicional.
        // Resuelve la raíz desde la ubicación fija de este archivo.
        $this->raizProyecto = dirname(__DIR__, 2); // Ubica public/uploads sin usar rutas del navegador.
        // Determina el archivo de entorno local del proyecto.
        $archivoEntorno = $this->raizProyecto . '/.env'; // Conserva la configuración fuera del directorio público.
        // Lee las variables locales si el archivo está disponible.
        $configuracionEntorno = is_file($archivoEntorno) ? parse_ini_file($archivoEntorno, false, INI_SCANNER_RAW) : false; // No registra ni muestra valores secretos.
        // Obtiene la clave dedicada o usa la clave de base de datos para mantener compatibilidad.
        $claveConfigurada = is_array($configuracionEntorno) ? (string) ($configuracionEntorno['FACTURA_CLAVE_SECRETA'] ?? '') : ''; // Permite definir una clave exclusiva sin alterar el esquema.
        // Rechaza claves vacías para que el token no se firme con una cadena predecible.
        if ($claveConfigurada === '') { // Protege el acceso público ante una configuración incompleta.
            throw new RuntimeException('No está configurada una clave segura para los enlaces de factura.'); // Evita crear enlaces con firma débil.
        } // Termina la comprobación de la clave.
        // Guarda el secreto para las operaciones HMAC de esta instancia.
        $this->claveSecreta = $claveConfigurada; // Limita el uso de la clave al modelo.
    } // Termina el constructor.

    // Recupera el encabezado y todas las líneas de una venta con datos relacionados.
    public function obtenerVentaCompleta(int $idVenta): ?array // Devuelve null cuando la venta no existe o carece de detalle.
    { // Inicia la consulta de lectura de la venta.
        // Prepara una consulta parametrizada que respeta los nombres reales del esquema.
        $consulta = $this->baseDatos->prepare('SELECT v.id_venta, v.folio_nota, v.fecha_venta, v.metodo_pago, v.total_venta, v.estado_venta, c.id_cliente, c.nombre_razonsocial, c.telefono, c.calle, c.colonia, c.codigo_postal, c.ciudad, e.nombre AS nombre_vendedor, e.apellido_p AS apellido_p_vendedor, e.apellido_m AS apellido_m_vendedor, t.id_detalle_ticket, t.id_producto, t.cantidad_kg, t.precio_kg, t.total AS total_linea, p.nombre_producto FROM venta v INNER JOIN cliente c ON c.id_cliente = v.id_cliente INNER JOIN empleado e ON e.id_empleado = v.id_empleado_ven INNER JOIN ticket t ON t.id_venta = v.id_venta INNER JOIN producto p ON p.id_producto = t.id_producto WHERE v.id_venta = :id_venta ORDER BY t.id_detalle_ticket'); // Lee la venta sin insertar ni alterar inventario.
        // Ejecuta la consulta con el identificador enlazado como entero.
        $consulta->bindValue(':id_venta', $idVenta, PDO::PARAM_INT); // Evita interpolar datos recibidos por HTTP.
        // Ejecuta la lectura preparada.
        $consulta->execute(); // No realiza ninguna escritura en la base de datos.
        // Recupera las filas con el modo asociativo configurado en PDO.
        $filas = $consulta->fetchAll(PDO::FETCH_ASSOC); // Cada resultado corresponde a un artículo de ticket.
        // Devuelve ausencia cuando no hay una venta íntegra que facturar.
        if ($filas === []) { // Exige que exista venta y al menos una línea de ticket.
            return null; // No inventa datos para una venta inexistente.
        } // Termina la comprobación de resultados.
        // Conserva los campos del encabezado y prepara una colección independiente de artículos.
        $venta = $filas[0]; // Los campos de cliente y vendedor son iguales en cada línea.
        // Inicializa el detalle sin las columnas propias de un artículo.
        $venta['productos'] = []; // Mantiene las líneas agrupadas para vistas y PDF.
        // Recorre cada artículo leído y construye su representación de salida.
        foreach ($filas as $fila) { // No confía en estructuras construidas por el navegador.
            // Añade solo los campos propios de la línea de ticket.
            $venta['productos'][] = ['id_detalle_ticket' => (int) $fila['id_detalle_ticket'], 'id_producto' => (int) $fila['id_producto'], 'nombre_producto' => (string) $fila['nombre_producto'], 'cantidad_kg' => (float) $fila['cantidad_kg'], 'precio_kg' => (float) $fila['precio_kg'], 'total_linea' => (float) $fila['total_linea']]; // Conserva el precio y total almacenados.
        } // Termina la agrupación de productos.
        // Normaliza los importes principales para cálculos de presentación.
        $venta['id_venta'] = (int) $venta['id_venta']; // Expone el identificador como entero.
        $venta['folio_nota'] = (int) $venta['folio_nota']; // Mantiene el folio real de la nota.
        $venta['total_venta'] = (float) $venta['total_venta']; // Conserva el total cobrado por la venta.
        // Calcula el subtotal desde los importes guardados por cada ticket.
        $venta['subtotal'] = round(array_sum(array_column($venta['productos'], 'total_linea')), 2); // Evita consultar o recalcular datos en la vista.
        // Deriva el IVA historico de la diferencia que ya existe en la venta guardada.
        $venta['iva'] = max(0.0, round($venta['total_venta'] - $venta['subtotal'], 2)); // Conserva el IVA historico solo si ya estaba incluido en el total guardado.

        // Devuelve los datos completos consultados y agrupados.
        return $venta; // Mantiene el modelo como única fuente de datos de la factura.
    } // Termina la consulta completa.

    // Actualiza el teléfono del cliente relacionado con una venta mediante PDO.
    public function actualizarTelefono(int $idCliente, string $telefono): bool // Recibe valores validados por el controlador.
    { // Inicia la actualización permitida por HU18.
        // Prepara la única escritura admitida para este modelo.
        $consulta = $this->baseDatos->prepare('UPDATE cliente SET telefono = :telefono WHERE id_cliente = :id_cliente'); // No cambia ninguna otra columna ni tabla.
        // Ejecuta el cambio con parámetros explícitos.
        $consulta->execute([':telefono' => $telefono, ':id_cliente' => $idCliente]); // Conserva el número como texto para respetar ceros iniciales.
        // Informa que la sentencia se ejecutó correctamente aunque el número ya fuera igual.
        return $consulta->rowCount() >= 0; // Un resultado sin cambios sigue siendo una operación exitosa.
    } // Termina la actualización del teléfono.

    // Genera el token HMAC con el identificador y el folio de nota reales.
    public function generarToken(int $idVenta, int $folioNota): string // Aplica la fórmula definida en arquitectura_context.md.
    { // Inicia la firma determinista del enlace público.
        // Combina los valores del encabezado en el orden acordado.
        $mensajeFirmado = $idVenta . '|' . $folioNota; // Impide que el folio se sustituya en el enlace.
        // Devuelve una firma SHA-256 hexadecimal ligada a la clave privada.
        return hash_hmac('sha256', $mensajeFirmado, $this->claveSecreta); // No expone el secreto en la respuesta.
    } // Termina la generación del token.

    // Comprueba una firma pública contra el folio de venta almacenado.
    public function validarToken(int $idVenta, string $token): bool // Rechaza firmas incorrectas antes de revelar datos.
    { // Inicia la validación del enlace.
        // Prepara la consulta mínima para obtener el folio autoritativo.
        $consulta = $this->baseDatos->prepare('SELECT folio_nota FROM venta WHERE id_venta = :id_venta LIMIT 1'); // Evita aceptar un folio enviado por el cliente.
        // Enlaza el identificador recibido por la ruta pública.
        $consulta->bindValue(':id_venta', $idVenta, PDO::PARAM_INT); // Mantiene la sentencia parametrizada.
        // Ejecuta la lectura del folio.
        $consulta->execute(); // Consulta únicamente venta.
        // Convierte el folio disponible a entero.
        $folioNota = $consulta->fetchColumn(); // Devuelve false si la venta no existe.
        // Rechaza registros sin folio o firmas que no sean cadenas.
        if ($folioNota === false || $token === '') { // Evita comparar datos ausentes.
            return false; // No revela si el identificador existe.
        } // Termina la comprobación de entradas.
        // Calcula la firma que corresponde a los valores almacenados.
        $firmaEsperada = $this->generarToken($idVenta, (int) $folioNota); // Usa exactamente id|folio dentro de HMAC.
        // Compara firmas en tiempo constante para reducir filtraciones laterales.
        return hash_equals($firmaEsperada, $token); // Solo una coincidencia habilita la descarga.
    } // Termina la validación del token.

    // Construye la ruta privada del PDF asociado al folio numérico.
    public function obtenerRutaPdf(int $folioNota): string // La carpeta queda bajo protección del servidor web.
    { // Inicia el cálculo de la ruta física.
        // Resuelve el destino absoluto desde la raíz del proyecto.
        return $this->raizProyecto . '/public/uploads/facturas/FAC-' . $folioNota . '.pdf'; // No incorpora rutas enviadas por el usuario.
    } // Termina la resolución del destino.

    // Genera y almacena el comprobante en formato PDF 1.4 sin dependencias externas.
    public function generarComprobantePdf(array $venta): string // Recibe una venta validada y sus productos consultados.
    { // Inicia la generación nativa del documento.
        // Lee el folio ya normalizado por la consulta completa.
        $folioNota = (int) ($venta['folio_nota'] ?? 0); // No admite nombres de archivo controlados externamente.
        // Rechaza una estructura incompleta antes de generar bytes.
        if ($folioNota < 1 || empty($venta['productos']) || !is_array($venta['productos'])) { // Exige encabezado y detalle.
            throw new InvalidArgumentException('La venta no contiene datos suficientes para generar la factura.'); // Evita crear comprobantes vacíos.
        } // Termina la validación de datos.
        // Resuelve el directorio de almacenamiento requerido por HU18.
        $directorio = dirname($this->obtenerRutaPdf($folioNota)); // Mantiene el nombre de archivo ligado al folio.
        // Crea la carpeta cuando todavía no está disponible.
        if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) { // Soporta la primera factura en una instalación nueva.
            throw new RuntimeException('No fue posible preparar el almacenamiento de facturas.'); // Evita continuar con una ruta inexistente.
        } // Termina la preparación del directorio.

        // --- DISEÑO PERSONALIZADO EN PDF NATIVO (ESTILO COMPROBANTE LIMPIO) ---
        // Paleta del proyecto: vino #6d1431 → 0.42 0.08 0.19 | gris oscuro → 0.12 0.16 0.23
        $anchoPagina = 595; // A4 en puntos.
        $altoPagina  = 842;
        $margenIzq   = 45;
        $margenDer   = $anchoPagina - 45;

        // Escapa texto a WinAnsi para usarlo en comandos PDF.
        $escapar = static function (string $texto): string {
            $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);
            $limpio = $convertido === false ? '' : $convertido;
            return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $limpio);
        };

        // Genera un comando BT...ET para colocar texto en coordenadas PDF.
        $textoEn = static function (string $texto, float $x, float $y, string $fuente = 'F1', int $tam = 10) use ($escapar): string {
            return 'BT /' . $fuente . ' ' . $tam . ' Tf ' . round($x, 2) . ' ' . round($y, 2) . ' Td (' . $escapar($texto) . ') Tj ET' . "\n";
        };

        // Aproxima el ancho en puntos del texto para alinear importes a la derecha.
        $anchoTexto = static function (string $texto, string $fuente = 'F1', int $tam = 10) use ($escapar): float {
            $factor = ($fuente === 'F2') ? 0.54 : 0.50;
            return strlen($escapar($texto)) * $tam * $factor;
        };

        // Dibuja una línea horizontal con grosor y tono de gris configurables.
        $lineaHorizontal = static function (float $x1, float $x2, float $y, float $grosor = 0.8, string $gris = '0.75'): string {
            return $gris . ' G ' . round($grosor, 2) . " w\n" . round($x1, 2) . ' ' . round($y, 2) . " m\n" . round($x2, 2) . ' ' . round($y, 2) . " l\nS\n";
        };

        // Dibuja un rectángulo relleno en el color RGB actual.
        $rectanguloRelleno = static function (float $x, float $y, float $w, float $h): string {
            return round($x, 2) . ' ' . round($y, 2) . ' ' . round($w, 2) . ' ' . round($h, 2) . " re\nf\n";
        };

        // Construye los elementos estructurados del comprobante.
        $elementos = [];

        // Encabezado de datos de la factura.
        $elementos[] = ['tipo' => 'par', 'izq' => 'Factura: FAC-' . $folioNota, 'der' => 'Nota: V-' . (int) $venta['id_venta'], 'negrita' => true];
        $elementos[] = ['tipo' => 'par', 'izq' => 'Fecha: ' . (string) $venta['fecha_venta'], 'der' => 'Estado: ' . (string) $venta['estado_venta'], 'negrita' => false];
        $elementos[] = ['tipo' => 'par', 'izq' => 'Metodo de pago: ' . (string) $venta['metodo_pago'], 'der' => '', 'negrita' => false];
        $elementos[] = ['tipo' => 'linea'];

        // Datos del cliente y vendedor.
        $vendedor = trim((string) $venta['nombre_vendedor'] . ' ' . (string) $venta['apellido_p_vendedor'] . ' ' . (string) $venta['apellido_m_vendedor']);
        $elementos[] = ['tipo' => 'par', 'izq' => 'Cliente: ' . (string) $venta['nombre_razonsocial'], 'der' => '', 'negrita' => false];
        $elementos[] = ['tipo' => 'par', 'izq' => 'Telefono: ' . (string) ($venta['telefono'] ?? ''), 'der' => 'Vendedor: ' . $vendedor, 'negrita' => false];

        // Domicilio solo cuando tiene datos reales (omite N/A).
        $partesDomicilio = array_filter([
            trim((string) ($venta['calle'] ?? '')),
            trim((string) ($venta['colonia'] ?? '')),
            trim((string) ($venta['codigo_postal'] ?? '')),
            trim((string) ($venta['ciudad'] ?? '')),
        ], static fn(string $v): bool => $v !== '' && strtoupper($v) !== 'N/A');
        if ($partesDomicilio !== []) {
            $elementos[] = ['tipo' => 'par', 'izq' => 'Domicilio: ' . implode(', ', $partesDomicilio), 'der' => '', 'negrita' => false];
        }

        $elementos[] = ['tipo' => 'linea'];
        $elementos[] = ['tipo' => 'encabezado_tabla'];

        // Una fila por producto.
        foreach ($venta['productos'] as $producto) {
            $cantFmt   = number_format((float) $producto['cantidad_kg'], 3, '.', ',') . ' kg';
            $precioFmt = '$' . number_format((float) $producto['precio_kg'], 2, '.', ',');
            $impFmt    = '$' . number_format((float) $producto['total_linea'], 2, '.', ',');
            $elementos[] = [
                'tipo'    => 'item',
                'nombre'  => (string) $producto['nombre_producto'],
                'detalle' => $cantFmt . ' x ' . $precioFmt . '/kg',
                'importe' => $impFmt,
            ];
        }

        // Totales.
        $elementos[] = ['tipo' => 'linea'];
        $elementos[] = ['tipo' => 'total', 'etiqueta' => 'Subtotal:', 'valor' => '$' . number_format((float) $venta['subtotal'], 2, '.', ','), 'destacado' => false];
        $elementos[] = ['tipo' => 'total', 'etiqueta' => 'IVA (16%):', 'valor' => '$' . number_format((float) $venta['iva'], 2, '.', ','), 'destacado' => false];
        $elementos[] = ['tipo' => 'total', 'etiqueta' => 'TOTAL:', 'valor' => '$' . number_format((float) $venta['total_venta'], 2, '.', ','), 'destacado' => true];

        // Paginación automática según el peso visual de cada elemento.
        $paginasElementos = [];
        $actual           = [];
        $pesoActual       = 0.0;
        $capacidadPagina  = 560.0;

        foreach ($elementos as $el) {
            $costo = match ($el['tipo']) {
                'item'             => 30.0,
                'encabezado_tabla' => 22.0,
                'linea'            => 12.0,
                'total'            => !empty($el['destacado']) ? 24.0 : 16.0,
                default            => 16.0,
            };
            if ($actual !== [] && ($pesoActual + $costo) > $capacidadPagina) {
                $paginasElementos[] = $actual;
                $actual             = [];
                $pesoActual         = 0.0;
            }
            $actual[]    = $el;
            $pesoActual += $costo;
        }
        if ($actual !== []) {
            $paginasElementos[] = $actual;
        }

        // Objetos PDF fijos: catálogo, árbol de páginas y fuentes.
        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $referenciasPaginas = [];
        $totalPaginas       = count($paginasElementos);

        foreach ($paginasElementos as $indicePagina => $listaElementos) {
            $idPagina    = 5 + ($indicePagina * 2);
            $idContenido = $idPagina + 1;
            $cp          = ''; // contenidoPagina

            // --- BANDA SUPERIOR: color vino del proyecto (#6d1431 → 0.42 0.08 0.19) ---
            $cp .= "0.42 0.08 0.19 rg\n";
            $cp .= $rectanguloRelleno($margenIzq - 5, 775, $margenDer - $margenIzq + 10, 42);

            // Franja de acento rosa delgada debajo de la banda vino (#be185d → 0.75 0.09 0.36)
            $cp .= "0.75 0.09 0.36 rg\n";
            $cp .= $rectanguloRelleno($margenIzq - 5, 773, $margenDer - $margenIzq + 10, 3);

            // Texto del encabezado en blanco.
            $cp .= "1 1 1 rg\n";
            $cp .= $textoEn('TOCINERIA EL GUERO', $margenIzq + 8, 795, 'F2', 14);
            $cp .= $textoEn('COMPROBANTE DIGITAL DE VENTA', $margenIzq + 8, 781, 'F1', 9);

            // Número de folio alineado a la derecha dentro de la banda.
            $folioTexto = 'FAC-' . $folioNota;
            $cp .= $textoEn($folioTexto, $margenDer - $anchoTexto($folioTexto, 'F2', 11) - 4, 788, 'F2', 11);

            // Restaura color de texto para el cuerpo.
            $cp .= "0.12 0.16 0.23 rg\n";
            $y = 752.0;

            foreach ($listaElementos as $el) {

                if ($el['tipo'] === 'linea') {
                    $cp .= $lineaHorizontal($margenIzq, $margenDer, $y + 4, 0.7, '0.80');
                    $y  -= 12.0;

                } elseif ($el['tipo'] === 'par') {
                    $fuenteIzq = !empty($el['negrita']) ? 'F2' : 'F1';
                    $tamPar    = !empty($el['negrita']) ? 10 : 10;
                    $cp .= $textoEn((string) $el['izq'], $margenIzq, $y, $fuenteIzq, $tamPar);
                    if ((string) $el['der'] !== '') {
                        $derTexto = (string) $el['der'];
                        $xDer     = $margenDer - $anchoTexto($derTexto, 'F1', 10);
                        $cp      .= $textoEn($derTexto, $xDer, $y, 'F1', 10);
                    }
                    $y -= 16.0;

                } elseif ($el['tipo'] === 'encabezado_tabla') {
                    // Fondo gris muy claro para la cabecera de la tabla.
                    $cp .= "0.94 0.92 0.93 rg\n";
                    $cp .= $rectanguloRelleno($margenIzq - 3, $y - 4, $margenDer - $margenIzq + 6, 18);
                    // Texto de la cabecera en color vino.
                    $cp .= "0.42 0.08 0.19 rg\n";
                    $cp .= $textoEn('PRODUCTO / DETALLE', $margenIzq + 2, $y, 'F2', 9);
                    $xImp = $margenDer - $anchoTexto('IMPORTE', 'F2', 9) - 2;
                    $cp  .= $textoEn('IMPORTE', $xImp, $y, 'F2', 9);
                    $cp  .= "0.12 0.16 0.23 rg\n";
                    $y   -= 22.0;

                } elseif ($el['tipo'] === 'item') {
                    $cp .= $textoEn((string) $el['nombre'], $margenIzq, $y, 'F2', 10);
                    $impTexto = (string) $el['importe'];
                    $xImp     = $margenDer - $anchoTexto($impTexto, 'F2', 10);
                    $cp      .= $textoEn($impTexto, $xImp, $y, 'F2', 10);
                    $y       -= 13.0;
                    // Detalle en gris secundario.
                    $cp .= "0.40 0.43 0.48 rg\n";
                    $cp .= $textoEn((string) $el['detalle'], $margenIzq + 8, $y, 'F1', 9);
                    $cp .= "0.12 0.16 0.23 rg\n";
                    $y  -= 17.0;

                } elseif ($el['tipo'] === 'total') {
                    $destacado = !empty($el['destacado']);
                    $fuenteTot = $destacado ? 'F2' : 'F1';
                    $tamTot    = $destacado ? 12 : 10;

                    if ($destacado) {
                        // Fondo vino claro para el total final.
                        $cp .= "0.42 0.08 0.19 rg\n";
                        $cp .= $rectanguloRelleno($margenDer - 198, $y - 5, 198, 20);
                        $cp .= "1 1 1 rg\n";
                    }

                    $etiq = (string) $el['etiqueta'];
                    $val  = (string) $el['valor'];
                    $xVal = $margenDer - $anchoTexto($val, $fuenteTot, $tamTot) - ($destacado ? 4 : 0);
                    $xEtiq = $xVal - 95 - $anchoTexto($etiq, $fuenteTot, $tamTot);
                    $cp   .= $textoEn($etiq, max($margenIzq, $xEtiq), $y, $fuenteTot, $tamTot);
                    $cp   .= $textoEn($val, $xVal, $y, $fuenteTot, $tamTot);

                    if ($destacado) {
                        $cp .= "0.12 0.16 0.23 rg\n";
                    }
                    $y -= $destacado ? 24.0 : 16.0;
                }
            }

            // --- PIE DE PÁGINA ---
            $cp .= $lineaHorizontal($margenIzq, $margenDer, 55, 0.6, '0.75');
            // Franja de acento rosa en el pie.
            $cp .= "0.75 0.09 0.36 rg\n";
            $cp .= $rectanguloRelleno($margenIzq - 5, 42, $margenDer - $margenIzq + 10, 2);
            $cp .= "0.42 0.08 0.19 rg\n";
            $cp .= $textoEn('Tocineria El Guero - Comprobante Digital', $margenIzq, 30, 'F1', 8);
            $pagTexto = 'Pagina ' . ($indicePagina + 1) . ' de ' . $totalPaginas;
            $cp .= $textoEn($pagTexto, $margenDer - $anchoTexto($pagTexto, 'F1', 8), 30, 'F1', 8);
            $cp .= "0.12 0.16 0.23 rg\n";

            $objetos[$idPagina]    = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $anchoPagina . ' ' . $altoPagina . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $idContenido . ' 0 R >>';
            $objetos[$idContenido] = '<< /Length ' . strlen($cp) . " >>\nstream\n" . $cp . 'endstream';
            $referenciasPaginas[]  = $idPagina . ' 0 R';
        }

        // Árbol de páginas.
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $referenciasPaginas) . '] /Count ' . $totalPaginas . ' >>';

        // Ensambla el archivo PDF con tabla xref y trailer.
        ksort($objetos);
        $documento      = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $desplazamientos = [0];
        foreach ($objetos as $idObjeto => $cuerpoObjeto) {
            $desplazamientos[$idObjeto] = strlen($documento);
            $documento .= $idObjeto . " 0 obj\n" . $cuerpoObjeto . "\nendobj\n";
        }
        $inicioXref = strlen($documento);
        $documento .= "xref\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        for ($idObjeto = 1; $idObjeto <= count($objetos); $idObjeto++) {
            $documento .= sprintf("%010d 00000 n \n", $desplazamientos[$idObjeto]);
        }
        $documento .= "trailer\n<< /Size " . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n" . $inicioXref . "\n%%EOF";

        // Guarda el archivo y devuelve su ruta.
        $rutaPdf = $this->obtenerRutaPdf($folioNota);
        if (file_put_contents($rutaPdf, $documento, LOCK_EX) === false) {
            throw new RuntimeException('No fue posible guardar el comprobante PDF.');
        }
        return $rutaPdf;
    } // Termina la generación nativa del PDF.
} // Termina la clase Factura.
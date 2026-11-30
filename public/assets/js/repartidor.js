// Espera a que el formulario de evidencia esté disponible antes de enlazar interacciones.
document.addEventListener('DOMContentLoaded', () => { // Inicializa la captura después de procesar el HTML.
    // Localiza el formulario de evidencia presente solo en la vista de captura.
    const formularioEvidencia = document.querySelector('[data-formulario-evidencia]'); // Reutiliza el archivo JS en las otras pantallas.
    // Termina la inicialización cuando la vista no contiene evidencia fotográfica.
    if (!formularioEvidencia) { // Evita buscar controles inexistentes.
        return; // Deja el script inactivo fuera de la vista de evidencia.
    } // Finaliza la comprobación de la vista actual.

    // Localiza el selector de fotografía y cámara del formulario.
    const campoFotografia = formularioEvidencia.querySelector('[data-fotografia-entrega]'); // Recibe la captura elegida por el repartidor.
    // Localiza el contenedor que presenta la vista previa reducida.
    const contenedorVistaPrevia = formularioEvidencia.querySelector('[data-contenedor-vista-previa]'); // Oculta la vista previa mientras no haya JPEG listo.
    // Localiza la imagen de vista previa.
    const imagenVistaPrevia = formularioEvidencia.querySelector('[data-vista-previa]'); // Muestra únicamente la versión optimizada.
    // Localiza el texto que informa el tamaño final.
    const textoNombreFotografia = formularioEvidencia.querySelector('[data-nombre-fotografia]'); // Confirma que se preparó el archivo ligero.
    // Localiza el aviso para errores de compresión.
    const avisoFotografia = formularioEvidencia.querySelector('[data-estado-fotografia]'); // Presenta errores dentro del formulario.
    // Localiza el indicador de compresión en curso.
    const indicadorCompresion = formularioEvidencia.querySelector('[data-progreso-fotografia]'); // Informa que la foto se está procesando.
    // Localiza el botón para enviar la evidencia.
    const botonEnviar = formularioEvidencia.querySelector('[data-enviar-evidencia]'); // Se bloquea mientras el archivo se prepara.

    // Define el máximo que el servidor acepta en la carga final.
    const maximoBytes = 8 * 1024 * 1024; // Mantiene el original dentro del limite PHP de ocho megabytes.
    // Define el lado más largo permitido para reducir memoria y tamaño.
    const ladoMaximo = 640; // Reduce el lado máximo a 640 píxeles para teléfonos con poca memoria.
    // Conserva la URL de la vista previa para poder liberarla.
    let urlVistaPrevia = ''; // Evita acumular recursos entre capturas.
    // Indica si el procesamiento está activo.
    let compresionEnCurso = false; // Evita interacciones y envíos duplicados.
    // Indica si el archivo seleccionado ya fue sustituido por el JPEG ligero.
    let archivoComprimidoListo = false; // Impide enviar la captura original.

    // Presenta u oculta un error usando texto seguro.
    const mostrarAviso = (mensaje) => { // Centraliza los mensajes de formato y compresión.
        avisoFotografia.textContent = mensaje; // Evita insertar HTML recibido de errores.
        avisoFotografia.hidden = mensaje === ''; // Oculta el aviso cuando no hay problema.
    }; // Finaliza la actualización del aviso.

    // Convierte el tamaño del archivo a una unidad legible.
    const formatoTamano = (bytes) => { // Mantiene el texto compacto en pantallas móviles.
        if (bytes < 1024 * 1024) { // Presenta en kilobytes los archivos menores a un megabyte.
            return `${Math.max(1, Math.round(bytes / 1024))} KB`; // Evita mostrar cero para archivos pequeños.
        } // Finaliza la conversión a kilobytes.
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`; // Presenta megabytes con dos decimales.
    }; // Finaliza el formato del tamaño.

    // Codifica el canvas como JPEG con calidad fija de 0.70.
    const convertirCanvasABlob = (canvas) => new Promise((resolver, rechazar) => { // Adapta toBlob a async/await.
        canvas.toBlob((blob) => { // Solicita al navegador la codificación JPEG.
            if (blob) { // Comprueba que Canvas haya generado datos válidos.
                resolver(blob); // Entrega el JPEG comprimido al flujo de captura.
            } else { // Maneja navegadores que no logren exportar el canvas.
                rechazar(new Error('El navegador no pudo comprimir la fotografía.')); // Permite mostrar un error recuperable.
            } // Finaliza la validación del Blob.
        }, 'image/jpeg', 0.70); // Fija formato y calidad para reducir el peso.
    }); // Finaliza la promesa de codificación.

    // Redimensiona la foto durante su decodificación para reducir el pico de memoria del celular.
    const comprimirFotografia = async (archivo) => { // Prepara la foto en un solo bitmap reducido para limitar el uso de memoria.
        if (typeof createImageBitmap !== 'function') { // Confirma que el navegador admita decodificacion con reduccion.
            throw new Error('Este navegador no permite optimizar la foto. Actualizalo e intentalo de nuevo.'); // Evita enviar una fotografia original sin preparar.
        } // Finaliza la comprobacion de compatibilidad.
        const bitmap = await createImageBitmap(archivo, { resizeWidth: ladoMaximo, resizeQuality: 'high' }); // Solicita al navegador una decodificacion reducida.
        const canvas = document.createElement('canvas'); // Crea un lienzo temporal para el JPEG final.
        try { // Asegura la liberacion de memoria ante cualquier resultado.
            const ladoMayor = Math.max(bitmap.width, bitmap.height); // Identifica la dimension que controla el tamano final.
            if (!bitmap.width || !bitmap.height || !ladoMayor) { // Rechaza una imagen que el navegador no pudo decodificar.
                throw new Error('No se pudo leer la imagen. Selecciona otra fotografia.'); // Permite reintentar con una imagen valida.
            } // Finaliza la validacion de dimensiones.
            const escala = Math.min(1, ladoMaximo / ladoMayor); // Reduce proporcionalmente el lado mayor hasta 640 pixeles.
            canvas.width = Math.max(1, Math.round(bitmap.width * escala)); // Reserva solo el ancho necesario para la imagen final.
            canvas.height = Math.max(1, Math.round(bitmap.height * escala)); // Reserva solo el alto necesario para la imagen final.
            const contexto = canvas.getContext('2d', { alpha: false }); // Solicita un contexto ligero para fotografia JPEG.
            if (!contexto) { // Comprueba que el navegador pueda crear el lienzo.
                throw new Error('No se pudo preparar la foto en este navegador.'); // Evita enviar el original sin optimizar.
            } // Finaliza la validacion del contexto.
            contexto.fillStyle = '#ffffff'; // Define un fondo para areas transparentes.
            contexto.fillRect(0, 0, canvas.width, canvas.height); // Limpia el lienzo antes de dibujar.
            contexto.drawImage(bitmap, 0, 0, canvas.width, canvas.height); // Dibuja el bitmap una sola vez en el tamano final.
            const blobComprimido = await convertirCanvasABlob(canvas); // Codifica la imagen como JPEG de calidad 0.70.
            if (blobComprimido.size < 1 || blobComprimido.size > maximoBytes) { // Conserva el limite de carga de ocho megabytes.
                throw new Error('La foto comprimida supera 8 MB. Intenta tomar otra fotografia.'); // Informa el limite cuando una imagen excepcional lo excede.
            } // Finaliza la validacion de peso.
            return new File([blobComprimido], 'evidencia_entrega.jpg', { type: 'image/jpeg', lastModified: Date.now() }); // Entrega al formulario solo el JPEG reducido.
        } finally { // Libera recursos graficos inmediatamente despues de crear el Blob.
            bitmap.close(); // Libera el unico bitmap usado para procesar la fotografia.
            canvas.width = 0; // Vacía la memoria horizontal del lienzo.
            canvas.height = 0; // Vacía la memoria vertical del lienzo.
        } // Finaliza la liberacion explicita de memoria.
    }; // Finaliza la optimizacion previa al envio.
    // Libera la vista previa activa y retira la imagen anterior del DOM.
    const limpiarVistaPrevia = () => { // Evita mantener archivos previos en memoria.
        if (urlVistaPrevia !== '') { // Revoca solo las URL creadas por esta vista.
            URL.revokeObjectURL(urlVistaPrevia); // Libera el objeto temporal anterior.
            urlVistaPrevia = ''; // Limpia la referencia al recurso revocado.
        } // Finaliza la liberación de URL.
        imagenVistaPrevia.removeAttribute('src'); // Deja de mostrar la fotografía anterior.
        imagenVistaPrevia.hidden = false; // Restablece la imagen para una selección nueva.
        textoNombreFotografia.textContent = ''; // Limpia el nombre y tamaño previos.
        contenedorVistaPrevia.hidden = true; // Oculta la vista previa vacía.
    }; // Finaliza la limpieza de la previsualización.

    // Comprime la imagen apenas se selecciona para no previsualizar el original pesado.
    campoFotografia.addEventListener('change', async () => { // Procesa cada captura o archivo seleccionado.
        const archivoOriginal = campoFotografia.files && campoFotografia.files[0] ? campoFotografia.files[0] : null; // Toma solo el archivo elegido.
        mostrarAviso(''); // Limpia errores anteriores antes de validar.
        limpiarVistaPrevia(); // Libera cualquier previsualización anterior.
        archivoComprimidoListo = false; // Bloquea el envío mientras el archivo no esté optimizado.
        if (!archivoOriginal) { // Permite continuar si la foto fue retirada.
            return; // El servidor seguirá validando el nombre opcional del receptor.
        } // Finaliza el caso sin archivo.
        if (!archivoOriginal.type.startsWith('image/')) { // Filtra selecciones que no sean imágenes.
            mostrarAviso('Selecciona un archivo de imagen.'); // Informa el tipo esperado.
            campoFotografia.value = ''; // Elimina el archivo incompatible del formulario.
            return; // Espera una selección válida.
        } // Finaliza la validación del tipo.
        compresionEnCurso = true; // Marca el inicio del proceso para evitar envíos.
        campoFotografia.disabled = true; // Evita cambiar la selección mientras se procesa.
        botonEnviar.disabled = true; // Bloquea el envío hasta tener el JPEG ligero.
        indicadorCompresion.hidden = false; // Muestra el mensaje de compresión solicitado.
        try { // Informa fallos sin enviar el archivo original.
            const archivoComprimido = await comprimirFotografia(archivoOriginal); // Genera el JPEG limitado a 640 píxeles.
            if (typeof DataTransfer !== 'function') { // Comprueba si el navegador permite reemplazar el archivo.
                throw new Error('Este navegador no permite preparar el archivo comprimido.'); // Evita enviar la imagen original.
            } // Finaliza la validación de DataTransfer.
            const transferencia = new DataTransfer(); // Crea una lista de archivos compatible con el input.
            transferencia.items.add(archivoComprimido); // Añade solo la imagen JPEG reducida.
            campoFotografia.files = transferencia.files; // Sustituye la fotografía original en el formulario.
            urlVistaPrevia = URL.createObjectURL(archivoComprimido); // Crea una vista previa desde el Blob ligero.
            imagenVistaPrevia.src = urlVistaPrevia; // Muestra únicamente el JPEG reducido.
            textoNombreFotografia.textContent = `Fotografía optimizada · ${formatoTamano(archivoComprimido.size)}`; // Informa el peso listo para enviar.
            contenedorVistaPrevia.hidden = false; // Muestra la imagen después de finalizar la compresión.
            archivoComprimidoListo = true; // Autoriza el envío del archivo ligero.
        } catch (errorCompresion) { // Conserva una foto valida si el navegador no logra comprimirla.
            const archivoActual = campoFotografia.files && campoFotografia.files[0] ? campoFotografia.files[0] : null; // Comprueba que el selector conserve un archivo.
            if (archivoOriginal.size > 0 && archivoOriginal.size <= maximoBytes) { // Permite enviar originales que caben en el limite del servidor.
                if (archivoActual !== archivoOriginal && typeof DataTransfer === 'function') { // Restaura el original si la compresion ya habia sustituido la seleccion.
                    const transferenciaOriginal = new DataTransfer(); // Prepara la lista de archivos para el formulario.
                    transferenciaOriginal.items.add(archivoOriginal); // Recupera el archivo elegido por el repartidor.
                    campoFotografia.files = transferenciaOriginal.files; // Conserva la foto original para subirla.
                } // Finaliza la restauracion condicional.
                limpiarVistaPrevia(); // Libera cualquier objeto URL generado antes del fallo.
                imagenVistaPrevia.hidden = true; // Evita volver a decodificar una imagen que agoto la memoria.
                textoNombreFotografia.textContent = `Foto original lista para enviar · ${formatoTamano(archivoOriginal.size)}`; // Confirma que el archivo se conservara sin vista previa.
                contenedorVistaPrevia.hidden = false; // Muestra solo el estado de archivo listo.
                archivoComprimidoListo = true; // Permite enviar el original validado por tamaño.
                mostrarAviso(''); // Retira el error porque se puede continuar con la carga.
            } else { // Rechaza archivos que no caben en el limite PHP.
                campoFotografia.value = ''; // Impide enviar una foto demasiado grande sin optimizar.
                imagenVistaPrevia.hidden = false; // Restablece el elemento para la siguiente seleccion.
                mostrarAviso('No se pudo comprimir la foto y supera 8 MB. Elige una imagen JPG o PNG de menor resolucion.'); // Indica una alternativa concreta para continuar.
            } // Finaliza el uso alternativo del original.
        } finally { // Restablece los controles al terminar el proceso.
            compresionEnCurso = false; // Permite iniciar un nuevo intento.
            campoFotografia.disabled = false; // Habilita otra captura si hace falta.
            botonEnviar.disabled = false; // Permite enviar la evidencia ligera o solo textual.
            indicadorCompresion.hidden = true; // Oculta el estado de procesamiento finalizado.
        } // Finaliza la recuperación de controles.
    }); // Finaliza el procesamiento al cambiar la fotografía.

    // Impide enviar si la compresión sigue activa o el archivo no quedó optimizado.
    formularioEvidencia.addEventListener('submit', (evento) => { // Revalida el estado antes de enviar al servidor.
        const hayArchivo = Boolean(campoFotografia.files && campoFotografia.files.length > 0); // Detecta si se adjuntará fotografía.
        if (compresionEnCurso || (hayArchivo && !archivoComprimidoListo)) { // No permite transmitir el archivo original.
            evento.preventDefault(); // Detiene la solicitud hasta tener un JPEG optimizado.
            mostrarAviso('Espera a que termine la compresión de la imagen.'); // Da contexto si se intentó enviar durante el proceso.
        } // Finaliza la protección del envío.
    }); // Finaliza la validación de envío.

    // Libera la URL de vista previa cuando se abandona la pantalla.
    window.addEventListener('pagehide', () => { // Evita conservar el Blob después de navegar fuera.
        if (urlVistaPrevia !== '') { // Revoca solo la URL temporal vigente.
            URL.revokeObjectURL(urlVistaPrevia); // Libera la memoria asociada con la previsualización.
        } // Finaliza la limpieza condicional.
    }); // Finaliza la limpieza al salir de la vista.
}); // Finaliza la inicialización del formulario.
// Controla el modal de reporte sin depender de JavaScript de Bootstrap externo.
document.addEventListener('DOMContentLoaded', () => { // Inicializa los modales despues de crear las tarjetas.
    // Mueve cada modal fuera de las tarjetas para que el contenedor no lo recorte.
    document.querySelectorAll('[data-modal-no-entregado]').forEach((modalNoEntregado) => { // Prepara cada reporte pendiente.
        document.body.appendChild(modalNoEntregado); // Coloca el modal sobre el resto de la interfaz.
    }); // Finaliza la preparacion de los modales.

    // Abre el modal solicitado por el boton de cada pedido.
    document.addEventListener('click', (evento) => { // Maneja botones presentes en cualquier tarjeta.
        const botonAbrir = evento.target.closest('[data-bs-toggle="modal"]'); // Busca el activador aunque se toque su icono.
        if (botonAbrir) { // Continua solo cuando se activo un modal.
            const selectorModal = botonAbrir.getAttribute('data-bs-target'); // Recupera el identificador indicado por la tarjeta.
            const modalSolicitado = selectorModal ? document.querySelector(selectorModal) : null; // Localiza unicamente el modal del pedido.
            if (modalSolicitado) { // Verifica que la tarjeta tenga un modal asociado.
                modalSolicitado.classList.add('modal-visible'); // Muestra la capa con estilos locales.
                modalSolicitado.setAttribute('aria-hidden', 'false'); // Anuncia la apertura a tecnologias de asistencia.
                const campoMotivo = modalSolicitado.querySelector('[data-motivo-no-entregado]'); // Localiza el motivo obligatorio.
                if (campoMotivo) { // Comprueba que el campo pertenezca al modal solicitado.
                    campoMotivo.focus(); // Lleva el cursor al campo de captura.
                } // Finaliza el enfoque del motivo.
            } // Finaliza la comprobacion del modal asociado.
            return; // Evita tratar el activador como un boton de cierre.
        } // Finaliza la deteccion del activador.

        // Cierra el modal cuando se pulsa la X o Cancelar.
        const botonCerrar = evento.target.closest('[data-cerrar-modal]'); // Detecta los controles de cierre del formulario.
        if (botonCerrar) { // Continua solo para una accion de cierre.
            const modalAbierto = botonCerrar.closest('[data-modal-no-entregado]'); // Recupera el modal propietario del boton.
            if (modalAbierto) { // Verifica que el boton pertenezca a un modal valido.
                modalAbierto.classList.remove('modal-visible'); // Oculta la capa sin recargar el listado.
                modalAbierto.setAttribute('aria-hidden', 'true'); // Informa que el modal ya no esta visible.
            } // Finaliza la comprobacion del modal propietario.
        } // Finaliza la deteccion del cierre.

        // Cierra el modal si se toca la zona oscura exterior al formulario.
        if (evento.target.matches('[data-modal-no-entregado].modal-visible')) { // Comprueba que el toque sea sobre el fondo.
            evento.target.classList.remove('modal-visible'); // Oculta el modal seleccionado.
            evento.target.setAttribute('aria-hidden', 'true'); // Actualiza el estado accesible.
        } // Finaliza el cierre por fondo.
    }); // Finaliza el manejo de interacciones tactiles.

    // Permite cerrar el modal con la tecla Escape en teclados disponibles.
    document.addEventListener('keydown', (evento) => { // Escucha la tecla de salida estandar.
        if (evento.key === 'Escape') { // Actua solo ante Escape.
            document.querySelectorAll('[data-modal-no-entregado].modal-visible').forEach((modalAbierto) => { // Recorre los modales que sigan abiertos.
                modalAbierto.classList.remove('modal-visible'); // Oculta cada modal activo.
                modalAbierto.setAttribute('aria-hidden', 'true'); // Actualiza su estado accesible.
            }); // Finaliza el cierre de modales activos.
        } // Finaliza la validacion de la tecla.
    }); // Finaliza el atajo de teclado.
}); // Finaliza el controlador local de modales.
// Espera a que el documento esté disponible antes de conectar los controles.
document.addEventListener('DOMContentLoaded', () => { // Evita buscar elementos antes de que el navegador construya la página.
    // Localiza el formulario separado que contiene las casillas de pedidos.
    const formularioPedidos = document.querySelector('[data-formulario-pedidos]'); // Solo existe en la pantalla de asignación.
    // Localiza el formulario que confirma el repartidor y envía la selección.
    const formularioConfirmar = document.querySelector('[data-formulario-confirmar]'); // Solo existe en la pantalla de asignación.
    // Prepara el formulario de filtros del tablero, si la vista actual es el tablero.
    const formularioFiltros = document.querySelector('[data-filtros-tablero]'); // Separa la inicialización de las dos pantallas.

    // Inicializa el conteo, validaciones y transferencia de pedidos para asignación.
    if (formularioPedidos && formularioConfirmar) { // Omite esta lógica al cargar la pantalla de estados.
        // Obtiene todas las casillas que representan pedidos asignables.
        const casillasPedidos = Array.from(formularioPedidos.querySelectorAll('[data-pedido-seleccionable]')); // Conserva una referencia a la lista renderizada por PHP.
        // Localiza el texto que muestra cuántos pedidos se seleccionaron.
        const textoConteo = document.querySelector('[data-conteo-pedidos]'); // Mantiene el contador cerca del selector.
        // Localiza el campo para elegir un repartidor activo.
        const selectorRepartidor = formularioConfirmar.querySelector('[data-selector-repartidor]'); // Se valida tanto en la interfaz como en el servidor.
        // Localiza el área que alojará los IDs seleccionados dentro del formulario final.
        const seleccionOculta = formularioConfirmar.querySelector('[data-seleccion-oculta]'); // Permite que el formulario final envíe todos los IDs.
        // Localiza el botón que confirma la operación.
        const botonConfirmar = formularioConfirmar.querySelector('[data-confirmar-asignacion]'); // Se bloquea hasta completar los requisitos.
        // Localiza la retroalimentación visual del formulario.
        const errorAsignacion = formularioConfirmar.querySelector('[data-error-asignacion]'); // Mantiene el mensaje junto al selector.

        // Devuelve únicamente las casillas marcadas en la lista de pedidos.
        const pedidosSeleccionados = () => casillasPedidos.filter((casilla) => casilla.checked); // Centraliza el conteo y el envío.

        // Copia los pedidos seleccionados al formulario que contiene el repartidor.
        const sincronizarSeleccionOculta = () => { // Evita depender de controles externos a un formulario HTML.
            // Elimina IDs antiguos para no duplicar datos en envíos sucesivos.
            seleccionOculta.replaceChildren(); // Construye el estado POST desde las casillas actuales.
            // Crea un campo oculto por cada pedido seleccionado.
            pedidosSeleccionados().forEach((casilla) => { // Mantiene los IDs que el usuario marcó en la lista.
                // Crea un campo nuevo mediante las APIs seguras del DOM.
                const campoPedido = document.createElement('input'); // Evita concatenar HTML con datos dinámicos.
                // Define el campo como oculto para que el servidor reciba el ID seleccionado.
                campoPedido.type = 'hidden'; // No agrega un control visual duplicado.
                // Usa el nombre de arreglo que el controlador valida en POST.
                campoPedido.name = 'id_pedidos[]'; // Conserva todos los pedidos dentro de la solicitud.
                // Copia el identificador de la casilla generada desde la base de datos.
                campoPedido.value = casilla.value; // No acepta IDs nuevos escritos manualmente.
                // Agrega el valor al formulario de confirmación.
                seleccionOculta.append(campoPedido); // Sincroniza el formulario antes de enviarlo.
            }); // Finaliza la copia de pedidos seleccionados.
        }; // Finaliza la sincronización de IDs.

        // Actualiza el contador, los controles y la lista de campos POST ocultos.
        const actualizarAsignacion = () => { // Se ejecuta al cambiar una casilla o el selector.
            // Obtiene la selección vigente para evitar contar casillas sin marcar.
            const seleccion = pedidosSeleccionados(); // La misma lista se usa para contar y serializar.
            // Muestra la cantidad seleccionada usando texto seguro.
            textoConteo.textContent = String(seleccion.length); // Actualiza la cifra visible sin insertar marcado.
            // Bloquea la confirmación si falta selección o repartidor disponible.
            botonConfirmar.disabled = seleccion.length === 0 || !selectorRepartidor.value || selectorRepartidor.disabled; // Refuerza el estado requerido de la interfaz.
            // Sincroniza el mensaje visual con el selector de repartidor.
            selectorRepartidor.classList.remove('is-invalid'); // Limpia un error previo mientras cambia la selección.
            // Borra el mensaje de validación mientras el formulario está completo.
            errorAsignacion.textContent = ''; // Evita mostrar errores que ya fueron corregidos.
            // Oculta visualmente la retroalimentación vacía.
            errorAsignacion.classList.remove('d-block'); // Mantiene limpio el panel.
            // Actualiza los campos hidden que enviará el formulario final.
            sincronizarSeleccionOculta(); // Garantiza que el POST use exactamente la selección visible.
        }; // Finaliza la actualización de la asignación.

        // Recalcula la pantalla cada vez que cambia un pedido marcado.
        casillasPedidos.forEach((casilla) => { // Registra los eventos en las casillas renderizadas por el servidor.
            // Sincroniza conteo y campos ocultos al cambiar el estado de selección.
            casilla.addEventListener('change', actualizarAsignacion); // Mantiene la interfaz reactiva sin atributos inline.
        }); // Finaliza el registro de eventos de selección.

        // Recalcula la disponibilidad del botón cuando se elige un repartidor.
        selectorRepartidor.addEventListener('change', actualizarAsignacion); // Evita habilitar el envío sin destino válido.

        // Comprueba una última vez los datos antes de enviar el formulario.
        formularioConfirmar.addEventListener('submit', (evento) => { // Mantiene la validación del navegador como apoyo y no como única protección.
            // Obtiene la cantidad seleccionada en el instante del envío.
            const seleccion = pedidosSeleccionados(); // Evita confiar en el estado previo del botón.
            // Sincroniza la selección antes de que el navegador serialice los campos.
            sincronizarSeleccionOculta(); // Conserva todos los pedidos marcados en el POST.
            // Rechaza el envío si falta selección o repartidor activo.
            if (seleccion.length === 0 || !selectorRepartidor.value || selectorRepartidor.disabled) { // Repite las reglas de servidor para claridad visual.
                // Evita que una solicitud incompleta llegue al servidor.
                evento.preventDefault(); // No procesa un formulario inválido.
                // Marca el selector cuando falta un repartidor válido.
                selectorRepartidor.classList.toggle('is-invalid', !selectorRepartidor.value || selectorRepartidor.disabled); // Señala el control que se debe corregir.
                // Muestra una instrucción concreta para el error actual.
                errorAsignacion.textContent = seleccion.length === 0 ? 'Selecciona al menos un pedido.' : 'Selecciona un repartidor disponible.'; // Explica cómo completar la asignación.
                // Hace visible la explicación del error.
                errorAsignacion.classList.add('d-block'); // Asegura que Bootstrap muestre la retroalimentación.
            } // Finaliza la validación final de asignación.
        }); // Finaliza el evento de envío del formulario.

        // Inicializa el contador y el estado del botón al cargar la pantalla.
        actualizarAsignacion(); // Evita permitir confirmación en una carga sin selección.
    } // Finaliza la inicialización de la vista de asignación.

    // Mantiene la validación de fecha y el estado de actualización en los filtros del tablero.
    if (formularioFiltros) { // Omite estos eventos cuando se visita únicamente la pantalla de asignación.
        // Localiza el botón que envía los filtros GET.
        const botonActualizar = formularioFiltros.querySelector('[data-actualizar-tablero]'); // Permite informar el estado del envío.
        // Localiza el selector de fecha para ejecutar validación del navegador.
        const campoFecha = formularioFiltros.querySelector('[data-filtro-fecha]'); // Los controles date verifican el formato estándar.
        // Verifica la validez nativa antes de enviar el formulario.
        formularioFiltros.addEventListener('submit', (evento) => { // Mantiene los filtros como navegación GET reutilizable.
            // Detiene el envío cuando la fecha no cumple el formato del control.
            if (campoFecha && !campoFecha.checkValidity()) { // No sustituye la validación estricta del controlador.
                // Evita enviar una fecha mal formada.
                evento.preventDefault(); // Mantiene el filtro actual sin alterar la URL.
                // Presenta el mensaje nativo junto al selector.
                campoFecha.reportValidity(); // Aprovecha la accesibilidad integrada del navegador.
                // Termina este manejador antes de cambiar el estado del botón.
                return; // Conserva la acción original si el dato no es válido.
            } // Finaliza la validación del filtro fecha.
            // Indica que el tablero está consultando los filtros seleccionados.
            if (botonActualizar) { // Comprueba que el botón exista antes de actualizarlo.
                // Evita enviar de nuevo el formulario mientras carga la respuesta.
                botonActualizar.disabled = true; // Reduce envíos repetidos por doble clic.
                // Comunica el estado de carga con una etiqueta clara.
                botonActualizar.textContent = 'Actualizando…'; // Mantiene una respuesta visible para el usuario.
            } // Finaliza el cambio de estado del botón.
        }); // Finaliza el manejador del filtro.
    } // Finaliza la inicialización de filtros del tablero.
}); // Finaliza la preparación de las pantallas de distribución.

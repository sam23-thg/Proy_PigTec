// Espera a que el navegador interprete los elementos de facturación cargados con defer.
'use strict'; // Activa reglas estrictas para detectar errores de JavaScript.
// Busca el campo de teléfono de la factura.
const campoTelefonoFactura = document.querySelector('#telefono-factura'); // Puede no existir en páginas que no muestran la factura.
// Busca el formulario AJAX que actualiza el teléfono del cliente.
const formularioTelefonoFactura = document.querySelector('[data-factura-telefono]'); // Mantiene la llamada separada del HTML.
// Normaliza y valida el campo telefónico cuando está presente.
if (campoTelefonoFactura instanceof HTMLInputElement) { // Protege la página pública donde no se carga este control.
    // Conserva únicamente dígitos y limita el campo a diez posiciones.
    campoTelefonoFactura.addEventListener('input', () => { // Valida en tiempo real conforme se captura.
        campoTelefonoFactura.value = campoTelefonoFactura.value.replace(/\D/g, '').slice(0, 10); // Elimina espacios, signos y letras.
        const valido = /^[0-9]{10}$/.test(campoTelefonoFactura.value); // Aplica exactamente diez dígitos.
        campoTelefonoFactura.classList.toggle('is-valid', valido); // Da una señal visual positiva al completar el número.
        campoTelefonoFactura.classList.toggle('is-invalid', campoTelefonoFactura.value.length > 0 && !valido); // Marca en rojo una entrada incompleta.
        campoTelefonoFactura.setCustomValidity(valido ? '' : 'Ingresa exactamente 10 dígitos.'); // Refuerza la validación nativa del navegador.
        // Localiza el enlace de WhatsApp asociado al comprobante generado.
        const enlaceWhatsAppTelefono = document.querySelector('[data-enviar-whatsapp]'); // Puede no existir mientras no se genere el PDF.
        // Mantiene WhatsApp deshabilitado si el teléfono es inválido o no se ha guardado.
        if (enlaceWhatsAppTelefono instanceof HTMLAnchorElement) { // Exige guardar los cambios del contacto antes de compartir.
            // Lee el número persistido que se usó al preparar la pantalla.
            const telefonoGuardado = (enlaceWhatsAppTelefono.dataset.numeroWhatsapp || '').replace(/^52/, ''); // Retira el código de país para comparar diez dígitos.
            // Comprueba que el campo coincida con el último número guardado.
            const puedeCompartir = valido && campoTelefonoFactura.value === telefonoGuardado; // Evita enviar al número anterior o uno no guardado.
            // Refleja el estado actual del teléfono en el enlace.
            enlaceWhatsAppTelefono.classList.toggle('disabled', !puedeCompartir); // Evita la activación visual con datos pendientes.
            // Expone la disponibilidad del control a tecnologías asistivas.
            enlaceWhatsAppTelefono.setAttribute('aria-disabled', puedeCompartir ? 'false' : 'true'); // Mantiene sincronizado el estado accesible.
        } // Termina la sincronización del enlace.
    }); // Termina la validación en tiempo real.
} // Termina la configuración del campo telefónico.
// Configura el envío AJAX si la pantalla contiene su formulario protegido.
if (formularioTelefonoFactura instanceof HTMLFormElement) { // Evita registrar eventos cuando la factura no está seleccionada.
    // Intercepta el envío para conservar la pantalla y mostrar la respuesta del servidor.
    formularioTelefonoFactura.addEventListener('submit', async (evento) => { // El servidor vuelve a validar rol, CSRF y teléfono.
        evento.preventDefault(); // Evita una recarga que perdería la vista previa.
        if (!(campoTelefonoFactura instanceof HTMLInputElement) || !campoTelefonoFactura.reportValidity()) { // Exige un número completo antes de enviar.
            return; // Conserva el formulario para corregir la captura.
        } // Termina la validación del navegador.
        const boton = formularioTelefonoFactura.querySelector('button[type="submit"]'); // Localiza el botón para evitar envíos duplicados.
        const contenedorMensaje = formularioTelefonoFactura.querySelector('[data-factura-mensaje]'); // Localiza el área accesible de respuesta.
        const token = formularioTelefonoFactura.querySelector('input[name="token_csrf"]'); // Recupera el token incluido por la vista.
        if (!(boton instanceof HTMLButtonElement) || !(contenedorMensaje instanceof HTMLElement) || !(token instanceof HTMLInputElement)) { // Comprueba los elementos que requiere el flujo AJAX.
            return; // No envía una solicitud incompleta por un marcado inesperado.
        } // Termina la comprobación de elementos.
        boton.disabled = true; // Evita enviar dos veces mientras responde el servidor.
        contenedorMensaje.textContent = 'Guardando teléfono…'; // Informa que la operación está en curso.
        contenedorMensaje.className = 'small mt-2 text-secondary'; // Presenta el estado con texto secundario.
        try { // Captura fallos de red y errores de respuesta.
            const datos = new FormData(formularioTelefonoFactura); // Envía los campos existentes sin reconstruir valores de sesión.
            const respuesta = await fetch(formularioTelefonoFactura.action, { method: 'POST', body: datos, headers: { Accept: 'application/json' }, credentials: 'same-origin' }); // Mantiene la cookie de sesión del usuario autorizado.
            const resultado = await respuesta.json(); // Lee el mensaje generado por el controlador.
            contenedorMensaje.textContent = resultado.mensaje || 'No fue posible guardar el teléfono.'; // Inserta texto sin interpretar HTML.
            contenedorMensaje.className = 'small mt-2 ' + (respuesta.ok && resultado.exito ? 'text-success' : 'text-danger'); // Refleja el estado de la respuesta.
            if (respuesta.ok && resultado.exito) { // Actualiza el número usado por WhatsApp solo tras confirmación.
                const botonWhatsApp = document.querySelector('[data-enviar-whatsapp]'); // Obtiene el enlace de envío si hay PDF.
                if (botonWhatsApp instanceof HTMLAnchorElement) { // Comprueba que la acción está disponible.
                    botonWhatsApp.dataset.numeroWhatsapp = '52' + campoTelefonoFactura.value; // Añade el prefijo internacional mexicano.
                    botonWhatsApp.classList.remove('disabled'); // Habilita el enlace para el número recién guardado.
                    botonWhatsApp.removeAttribute('aria-disabled'); // Informa la habilitación a tecnología asistiva.
                } // Termina la actualización del enlace.
            } // Termina la actualización posterior al guardado.
        } catch (excepcion) { // Maneja desconexiones y respuestas que no sean JSON válido.
            contenedorMensaje.textContent = 'No fue posible guardar el teléfono. Inténtalo nuevamente.'; // No expone el error técnico.
            contenedorMensaje.className = 'small mt-2 text-danger'; // Señala que la operación falló.
        } finally { // Restaura el botón en todos los resultados.
            boton.disabled = false; // Permite volver a intentar después de la respuesta.
        } // Termina el manejo de estado del formulario.
    }); // Termina el evento de actualización telefónica.
} // Termina la configuración AJAX.
// Configura la apertura de WhatsApp con el mensaje editable.
document.querySelectorAll('[data-enviar-whatsapp]').forEach((elemento) => { // Solo procesa botones presentes después de generar el PDF.
    // Intercepta el clic para codificar el texto actual con encodeURIComponent.
    elemento.addEventListener('click', (evento) => { // Conserva la acción dentro de un gesto directo del usuario.
        if (!(elemento instanceof HTMLAnchorElement)) { // Descarta nodos distintos al enlace esperado.
            return; // No genera navegación para un control inesperado.
        } // Termina la comprobación del enlace.
        const telefono = elemento.dataset.numeroWhatsapp || ''; // Lee el número internacional preparado por el controlador.
        const campoMensaje = document.getElementById(elemento.dataset.idMensaje || ''); // Obtiene el mensaje editable asociado al botón.
        const campoTelefonoActual = document.querySelector('#telefono-factura'); // Recupera el campo editable si existe en esta vista.
        const telefonoSinPrefijo = telefono.replace(/^52/, ''); // Conserva únicamente los diez dígitos nacionales para comparar.
        const telefonoSinCambios = !(campoTelefonoActual instanceof HTMLInputElement) || campoTelefonoActual.value === telefonoSinPrefijo; // Solo acepta el último número guardado.
        if (!/^52[0-9]{10}$/.test(telefono) || !(campoMensaje instanceof HTMLTextAreaElement) || !telefonoSinCambios) { // Valida número, mensaje y persistencia antes de abrir WhatsApp.
            evento.preventDefault(); // Impide navegar a una dirección incompleta.
            return; // Conserva la pantalla y no transmite datos erróneos.
        } // Termina la validación previa.
        const mensaje = campoMensaje.value.trim(); // Conserva los cambios que hizo el vendedor.
        const destino = 'https://wa.me/' + telefono + '?text=' + encodeURIComponent(mensaje); // Usa el endpoint oficial y codifica el mensaje completo.
        elemento.href = destino; // Mantiene un href funcional para teclado y menú contextual.
        window.open(destino, '_blank', 'noopener,noreferrer'); // Abre WhatsApp Web o la aplicación oficial.
        evento.preventDefault(); // Evita abrir una segunda pestaña por la acción predeterminada del enlace.
    }); // Termina el evento de WhatsApp.
}); // Termina la configuración de enlaces de WhatsApp.
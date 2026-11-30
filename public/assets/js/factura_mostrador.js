// Activa el modo estricto para detectar errores en las interacciones de mostrador.
'use strict'; // Limita asignaciones accidentales en el flujo temporal.
// Busca el campo donde se escribe el telefono de contacto.
const campoTelefonoMostrador = document.querySelector('#telefono-factura'); // El campo existe solo en esta vista.
// Busca el enlace que comparte el comprobante por WhatsApp.
const enlaceWhatsAppMostrador = document.querySelector('[data-enviar-whatsapp]'); // El enlace aparece cuando el PDF esta disponible.
// Busca el texto editable que acompanara la factura.
const mensajeWhatsAppMostrador = document.querySelector('[data-mensaje-whatsapp]'); // Conserva el texto que el vendedor puede ajustar.
// Prepara el enlace oficial con el telefono temporal y el mensaje actual.
const actualizarEnlaceMostrador = () => { // Centraliza la validacion del unico dato temporal.
    // Comprueba que el campo exista como control de texto.
    if (!(campoTelefonoMostrador instanceof HTMLInputElement)) { // Evita operar sobre un elemento inesperado.
        return; // Termina sin afectar otras paginas.
    } // Termina la comprobacion del campo.
    // Conserva solo los digitos ingresados y limita el telefono a diez posiciones.
    campoTelefonoMostrador.value = campoTelefonoMostrador.value.replace(/\D/g, '').slice(0, 10); // Evita espacios y signos.
    // Comprueba el formato nacional requerido por WhatsApp.
    const telefonoValidoMostrador = /^[0-9]{10}$/.test(campoTelefonoMostrador.value); // Exige diez digitos.
    // Presenta la validacion visual conforme se captura el numero.
    campoTelefonoMostrador.classList.toggle('is-valid', telefonoValidoMostrador); // Marca el formato completo.
    // Senala entradas parciales sin bloquear la edicion.
    campoTelefonoMostrador.classList.toggle('is-invalid', campoTelefonoMostrador.value.length > 0 && !telefonoValidoMostrador); // Ayuda a corregir el numero.
    // Conserva el enlace deshabilitado hasta tener telefono y contenido validos.
    if (!(enlaceWhatsAppMostrador instanceof HTMLAnchorElement) || !(mensajeWhatsAppMostrador instanceof HTMLTextAreaElement)) { // Comprueba que PDF y mensaje esten presentes.
        return; // La generacion del comprobante sigue disponible sin telefono.
    } // Termina la comprobacion del enlace.
    // Habilita WhatsApp unicamente para un numero nacional completo.
    if (telefonoValidoMostrador) { // Construye el destino desde el valor no persistente.
        const numeroInternacionalMostrador = '52' + campoTelefonoMostrador.value; // Agrega el prefijo de Mexico.
        const mensajeCodificadoMostrador = encodeURIComponent(mensajeWhatsAppMostrador.value.trim()); // Codifica el texto editable.
        enlaceWhatsAppMostrador.href = 'https://wa.me/' + numeroInternacionalMostrador + '?text=' + mensajeCodificadoMostrador; // Usa el sitio oficial.
        enlaceWhatsAppMostrador.dataset.numeroWhatsapp = numeroInternacionalMostrador; // Actualiza solo el destino temporal.
        enlaceWhatsAppMostrador.classList.remove('disabled'); // Habilita la accion visual.
        enlaceWhatsAppMostrador.removeAttribute('aria-disabled'); // Expone el estado activo.
    } else { // Retira el destino mientras el telefono sea incompleto.
        enlaceWhatsAppMostrador.href = '#'; // Evita conservar un numero anterior.
        enlaceWhatsAppMostrador.dataset.numeroWhatsapp = ''; // Borra el destino temporal previo.
        enlaceWhatsAppMostrador.classList.add('disabled'); // Deshabilita la accion visual.
        enlaceWhatsAppMostrador.setAttribute('aria-disabled', 'true'); // Expone el estado deshabilitado.
    } // Termina la preparacion del enlace.
}; // Termina la funcion de actualizacion.
// Valida el campo y renueva el destino cuando cambia el telefono.
if (campoTelefonoMostrador instanceof HTMLInputElement) { // Configura el control que existe en la vista.
    campoTelefonoMostrador.addEventListener('input', actualizarEnlaceMostrador); // Recalcula el enlace en cada cambio.
} // Termina la configuracion del telefono.
// Renueva el texto codificado cuando se edita el mensaje de WhatsApp.
if (mensajeWhatsAppMostrador instanceof HTMLTextAreaElement) { // Configura el mensaje editable.
    mensajeWhatsAppMostrador.addEventListener('input', actualizarEnlaceMostrador); // Mantiene texto y enlace sincronizados.
} // Termina la configuracion del mensaje.
// Configura los valores iniciales al cargar la pantalla.
actualizarEnlaceMostrador(); // Evita habilitar WhatsApp hasta validar el telefono.

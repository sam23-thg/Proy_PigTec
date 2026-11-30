<?php
// Título visible en la barra superior móvil (la vista puede definir $tituloBarra antes de incluir este partial).
$tituloBarra = isset($tituloBarra) ? htmlspecialchars((string) $tituloBarra, ENT_QUOTES, 'UTF-8') : 'Sistema de Gestión';
?>
<!-- Capa de superposición que oscurece el contenido cuando el sidebar está abierto en móvil. -->
<button class="superposicion-modulo" id="superposicionModulo" type="button" aria-label="Cerrar menú lateral"></button>

<!-- Botón flotante para reabrir la barra en escritorio cuando está cerrada. -->
<!-- Se posiciona con CSS; el JS lo conecta al toggle de escritorio. -->
<button class="boton-reabrir-barra-modulo" id="reabrirBarraModulo" type="button"
        aria-label="Abrir menú lateral" aria-controls="barraLateralModulo"
        aria-expanded="false">☰</button>

<!-- Barra superior fija solo visible en pantallas móviles (< 992px). -->
<div class="barra-superior-modulo" id="barraSuperiorModulo">
    <!-- Botón hamburguesa que abre y cierra la barra lateral en móvil. -->
    <button class="boton-hamburguesa-modulo" id="hamburgesaModulo" type="button"
            aria-label="Abrir menú lateral" aria-controls="barraLateralModulo"
            aria-expanded="false">☰</button>
    <!-- Título de la pantalla actual. -->
    <p class="titulo-modulo-movil"><?= $tituloBarra ?></p>
</div>

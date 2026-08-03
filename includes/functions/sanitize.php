<?php
/*
 * ----------------------------------------------------------------------
 *  AYUDANTES DE SANEAMIENTO
 *
 *  Funciones cortas para escapar valores antes de imprimirlos en HTML
 *  y prevenir ataques XSS (Cross-Site Scripting).
 * ----------------------------------------------------------------------
 */

/**
 * Atajo de htmlspecialchars para imprimir datos de forma segura.
 * @param mixed $texto Valor a escapar.
 * @return string Texto seguro para HTML.
 */
function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

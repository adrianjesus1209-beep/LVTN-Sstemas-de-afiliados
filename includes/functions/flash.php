<?php
/*
 * ----------------------------------------------------------------------
 *  AYUDANTES DE MENSAJES FLASH Y REDIRECCIÓN
 *
 *  Un mensaje flash es un aviso (éxito, error, información) que se
 *  guarda en la sesión para mostrarlo UNA sola vez en la siguiente
 *  página. Esto reemplaza la escritura directa de $_SESSION en los
 *  scripts de proceso.
 * ----------------------------------------------------------------------
 */

/**
 * Guarda un mensaje flash para mostrarlo en la próxima página.
 * @param string $tipo    Clave del mensaje (ej. 'success', 'error').
 * @param string $mensaje Texto del mensaje.
 */
function set_flash($tipo, $mensaje) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][$tipo] = $mensaje;
}

/**
 * Recupera y borra un mensaje flash concreto.
 * @param string $tipo Clave del mensaje.
 * @return string|null El mensaje, o null si no existe.
 */
function get_flash($tipo) {
    if (isset($_SESSION['flash'][$tipo])) {
        $mensaje = $_SESSION['flash'][$tipo];
        unset($_SESSION['flash'][$tipo]);
        return $mensaje;
    }
    return null;
}

/**
 * Recupera y borra TODOS los mensajes flash pendientes.
 * @return array Arreglo asociativo [tipo => mensaje, ...].
 */
function get_all_flashes() {
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

/**
 * Redirige a otra página y detiene la ejecución.
 * @param string $url Dirección de destino.
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

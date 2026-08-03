<?php
/*
 * ----------------------------------------------------------------------
 *  AYUDANTES DE AUTENTICACIÓN
 *
 *  Funciones reutilizables para comprobar si el usuario está logueado
 *  y si tiene rol de administrador. Evitan repetir el mismo bloque de
 *  seguridad en todas las páginas.
 * ----------------------------------------------------------------------
 */

/**
 * ¿Hay un usuario con sesión iniciada?
 * @return bool
 */
function es_logueado() {
    return isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
}

/**
 * ¿El usuario actual tiene rol de administrador?
 * @return bool
 */
function es_admin() {
    return es_logueado() && isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'admin';
}

/**
 * Barrera de seguridad para páginas privadas.
 * Si el visitante no ha iniciado sesión, lo redirige al login.
 */
function requiere_login() {
    if (!es_logueado()) {
        redirect(BASE_URL . '/pages/auth/login.php');
    }
}

/**
 * Barrera de seguridad para páginas de administrador.
 * Si el visitante no es admin, lo redirige al login.
 */
function requiere_admin() {
    if (!es_admin()) {
        set_flash('error', "Acceso restringido. Solo los administradores pueden entrar al panel.");
        redirect(BASE_URL . '/pages/auth/login.php');
    }
}

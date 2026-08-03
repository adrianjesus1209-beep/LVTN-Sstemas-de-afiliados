<?php
/*
 * ----------------------------------------------------------------------
 *  ARCHIVO DE ARRANQUE COMÚN (BOOTSTRAP)
 *
 *  Punto de inicio para todas las páginas y scripts del sistema.
 *  Se encarga de:
 *   1. Iniciar (o reanudar) la sesión de forma segura.
 *   2. Cargar la configuración centralizada.
 *   3. Cargar las funciones auxiliares (auth, flash, sanitize, etc.).
 *
 *  Uso en cada archivo:
 *     require_once __DIR__ . '/includes/bootstrap.php';
 * ----------------------------------------------------------------------
 */

// 1. Sesión (solo la inicia si aún no existe).
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Configuración centralizada.
require_once __DIR__ . '/../config/config.php';

// 3. Funciones auxiliares.
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/flash.php';
require_once __DIR__ . '/functions/sanitize.php';
require_once __DIR__ . '/functions/notifications.php';
require_once __DIR__ . '/functions/uploads.php';

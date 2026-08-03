<?php
/*
 * -------------------------------------------------------------
 *  ARCHIVO PARA CERRAR LA SESIÓN (LOGOUT)
 *
 *  Este script se encarga de que un usuario salga de su cuenta
 *  de forma segura y completa.
 * -------------------------------------------------------------
 */

// --- PASO 1: Iniciar o reanudar la sesión ---
// Aunque parezca raro, para poder DESTRUIR una sesión, primero
// tenemos que "acceder" a ella. Por eso usamos el arranque común
// (bootstrap.php) que hace session_start() de forma segura.
require_once '../../includes/bootstrap.php';

// --- PASO 2: Vaciar todos los datos guardados en la sesión ---
// Esto es como agarrar la "caja" de la sesión y sacarle todo lo que tiene adentro.
// Borramos variables como 'user_id', 'username', 'loggedin', etc.
// Al igualar $_SESSION a un array vacío, limpiamos todos sus datos de una vez.
$_SESSION = array();

// --- PASO 3: Destruir la sesión por completo ---
// Ahora que la "caja" está vacía, la eliminamos del servidor.
// Esta es la acción final que cierra la sesión y asegura que el usuario
// ya no está identificado en el sistema.
session_destroy();

// --- PASO 4: Redirigir al usuario a la página de inicio ---
// Una vez que la sesión está cerrada, no tiene sentido que el usuario
// se quede en una página en blanco. Lo enviamos a la página principal.
header("Location: ../../index.php");

// --- PASO 5: Detener la ejecución del script ---
// Le decimos al código que pare aquí. Esto es una buena práctica para
// asegurarse de que la redirección (header) se ejecute correctamente
// y no se procese nada más por accidente.
exit;
?>
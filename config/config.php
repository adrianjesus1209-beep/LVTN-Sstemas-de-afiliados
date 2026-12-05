<?php
/*
 * ----------------------------------------------------------------------
 *  CONFIGURACIÓN CENTRALIZADA DE LVTN
 *
 *  Este archivo es la única fuente de verdad de los valores de
 *  configuración del sistema: conexión a la base de datos, claves de
 *  encriptación, precio de la membresía, rutas del proyecto y la lista
 *  de bancos de Venezuela.
 *
 *  Para cambiar un valor, solo se modifica aquí y se refleja en todo
 *  el sistema. No repitas estos valores en otros archivos.
 * ----------------------------------------------------------------------
 */

// ===================== BASE DE DATOS =====================
// $servername: Dirección del servidor. 'localhost' significa que la
// base de datos está en el mismo computador que la web.
$DB_HOST = "localhost";

// $username: Nombre de usuario para entrar a la base de datos.
$DB_USER = "root";

// $password: Contraseña del usuario (vacía en pruebas locales).
$DB_PASS = "";

// $dbname: Nombre específico de la base de datos.
$DB_NAME = "lvtn_db";

// ===================== SEGURIDAD =====================
// ¡ADVERTENCIA DE SEGURIDAD CRÍTICA!
// Esta clave es como la "llave maestra" de nuestra caja fuerte.
// NUNCA debes usar la misma en un sitio real. Es SECRETA.
// Para generar una nueva, ejecuta: echo bin2hex(random_bytes(16));
if (!defined('ENCRYPTION_KEY')) {
    define('ENCRYPTION_KEY', '5a31557041433721337436773978244b'); // ¡¡¡CAMBIA ESTA CLAVE!!!
}
if (!defined('ENCRYPTION_IV_METHOD')) {
    define('ENCRYPTION_IV_METHOD', 'aes-256-cbc');
}

// ===================== NEGOCIO =====================
// Precio de la membresía. Si cambia, se actualiza en todos los cálculos.
if (!defined('MEMBERSHIP_PRICE')) {
    define('MEMBERSHIP_PRICE', 3.00);
}

// ===================== RUTAS DEL PROYECTO =====================
// Base URL del sitio (ej. '/LVTN' en local, '/' si está en la raíz del dominio).
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Proyectos/Sistemas/LVTN-Sstemas-de-afiliados');
}
// Directorio donde se guardan las fotos de perfil.
define('UPLOAD_DIR', __DIR__ . '/../uploads/perfiles/');

// ===================== LISTA DE BANCOS (VENEZUELA) =====================
// Fuente única de los bancos. Código => Nombre legible.
// Usado en el perfil del asesor y en el panel de administración.
$bancos_venezuela = [
    '0102' => 'Banco de Venezuela',
    '0104' => 'Banco Venezolano de Crédito',
    '0105' => 'Banco Mercantil',
    '0108' => 'BBVA Provincial',
    '0114' => 'Bancaribe',
    '0115' => 'Banco Exterior',
    '0128' => 'Banco Caroní',
    '0134' => 'Banesco',
    '0137' => 'Banco Sofitasa',
    '0138' => 'Banco Plaza',
    '0146' => 'Bangente',
    '0151' => 'Banco Fondo Común',
    '0156' => '100% Banco',
    '0157' => 'Delsur Banco Universal',
    '0163' => 'Banco del Tesoro',
    '0168' => 'Bancrecer',
    '0169' => 'Mi Banco',
    '0171' => 'Banco Activo',
    '0172' => 'Bancamiga',
    '0173' => 'Banco Internacional de Desarrollo',
    '0174' => 'Banplus',
    '0175' => 'Banco Bicentenario',
    '0177' => 'Banfanb',
    '0191' => 'Banco Nacional de Crédito',
];

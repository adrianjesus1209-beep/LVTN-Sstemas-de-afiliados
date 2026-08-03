<?php
/*
 * ----------------------------------------------------------------------
 *  ARCHIVO DE AYUDANTES DE ENCRIPTACIÓN
 *
 *  Este archivo es como la "caja fuerte" del sistema. Contiene las
 *  herramientas para tomar datos sensibles (como un número de cuenta)
 *  y "revolverlos" (encriptarlos) para que nadie pueda leerlos si
 *  acceden a la base de datos. También tiene la herramienta para
 *  "desenredarlos" (desencriptarlos) cuando los necesitamos.
 * ----------------------------------------------------------------------
 */

// --- PASO 1: LAS CONSTANTES DE SEGURIDAD ---
// La clave de encriptación (ENCRYPTION_KEY) y el método
// (ENCRYPTION_IV_METHOD) se definen en config/config.php.
// Cargamos la configuración por si este archivo se usa sin que
// antes se haya cargado db_connection.php.
require_once __DIR__ . '/../config/config.php';


/*
 * ----------------------------------------------------------------------
 *  FUNCIÓN PARA ENCRIPTAR (Guardar en la caja fuerte)
 * ----------------------------------------------------------------------
 */
function encrypt_data($data) {
    // Si no nos dan nada para encriptar, no hacemos nada.
    if (empty($data)) return null;
    
    // 1. Preparamos la llave maestra (la convertimos a un formato que la función entiende).
    $key = hex2bin(ENCRYPTION_KEY);
    
    // 2. Creamos un "Vector de Inicialización" (IV).
    // Piensa en el IV como un "ingrediente secreto y aleatorio" que añadimos cada vez.
    // Esto asegura que si encriptamos la misma palabra (ej. "hola") dos veces,
    // el resultado será COMPLETAMENTE DIFERENTE cada vez, lo que es mucho más seguro.
    $iv_length = openssl_cipher_iv_length(ENCRYPTION_IV_METHOD);
    $iv = openssl_random_pseudo_bytes($iv_length);
    
    // 3. ¡La magia! Encriptamos los datos usando la llave y el IV aleatorio.
    $encrypted = openssl_encrypt($data, ENCRYPTION_IV_METHOD, $key, 0, $iv);
    
    // 4. Juntamos el IV al principio del dato encriptado (IV + dato).
    // Hacemos esto para que cuando queramos desencriptar, sepamos cuál fue el "ingrediente secreto" que usamos.
    // Luego, codificamos todo en base64 para que se pueda guardar de forma segura como texto en la base de datos.
    return base64_encode($iv . $encrypted);
}


/*
 * ----------------------------------------------------------------------
 *  FUNCIÓN PARA DESENCRIPTAR (Abrir la caja fuerte)
 * ----------------------------------------------------------------------
 */
function decrypt_data($data) {
    // Si no nos dan nada encriptado, no hacemos nada.
    if (empty($data)) return null;
    
    // 1. Preparamos la llave maestra, igual que antes.
    $key = hex2bin(ENCRYPTION_KEY);
    
    // 2. Decodificamos los datos que vienen de la base de datos para volver a tener (IV + dato).
    $data = base64_decode($data);
    
    // 3. Separamos el "ingrediente secreto" (IV) del dato encriptado.
    // Sabemos exactamente cuánto mide el IV, así que lo "cortamos" del principio.
    $iv_length = openssl_cipher_iv_length(ENCRYPTION_IV_METHOD);
    $iv = substr($data, 0, $iv_length);
    $encrypted = substr($data, $iv_length); // Lo que queda es el dato encriptado.
    
    // 4. ¡La magia inversa! Usamos la llave y el IV que extrajimos para "desenredar" los datos.
    return openssl_decrypt($encrypted, ENCRYPTION_IV_METHOD, $key, 0, $iv);
}
?>
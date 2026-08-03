<?php
/*
 * -------------------------------------------------------------
 *  ARCHIVO DE CONEXIÓN A LA BASE DE DATOS
 *
 *  Este archivo es como la "llave maestra" de la página web.
 *  Lee las credenciales desde config/config.php y abre la
 *  conexión con la base de datos, donde se guarda toda la
 *  información importante (usuarios, pagos, etc.).
 * -------------------------------------------------------------
 */

// Cargamos la configuración centralizada (base de datos, claves, etc.).
require_once __DIR__ . '/../config/config.php';

// Creamos la conexión usando los valores de configuración.
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Configuramos el idioma para letras especiales (ñ, á, etc.).
$conn->set_charset("utf8mb4");

// Comprobamos si la conexión funcionó.
if ($conn->connect_error) {
    die("La conexión con la base de datos falló. Error: " . $conn->connect_error);
}
?>

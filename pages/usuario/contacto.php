<?php
/*
 * =================================================================
 *  SECCIÓN 1: PREPARACIÓN DEL SERVIDOR (PHP)
 * =================================================================
 * Este código se ejecuta primero para determinar si el visitante
 * ha iniciado sesión y así poder mostrarle el menú correcto.
 */

// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php'; // Incluimos la conexión a la base de datos.

// Creamos una variable "bandera": $usuario_logueado.
// Se pone en 'true' si el usuario ya inició sesión.
// Si no, se queda en 'false'. Usaremos esta variable más abajo en el HTML.
$usuario_logueado = es_logueado();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- ================================================================= -->
    <!--  SECCIÓN 2: CABECERA DEL DOCUMENTO (METADATOS Y ESTILOS)         -->
    <!-- ================================================================= -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto - LVTN</title>

    <!-- Aquí se cargan las fuentes de letra (Google Fonts) y los íconos (Font Awesome) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Hoja de estilos principal del sitio -->
    <link rel="stylesheet" href="../../css/style.css">

    <!-- SCRIPT PARA LA BARRA DE CARGA VISUAL -->
    <!-- Este pequeño script controla la animación de la barra de carga en la parte superior de la página. -->
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        const loadingBar = document.getElementById('loading-bar');
        if (loadingBar) {
          loadingBar.classList.add('loading');
          window.addEventListener('load', function() {
            loadingBar.classList.remove('loading');
            loadingBar.classList.add('finished');
          });
        }
      });
    </script>
</head>
<body>
    <!-- ================================================================= -->
    <!--  SECCIÓN 3: ESTRUCTURA PRINCIPAL DEL CUERPO (BODY)              -->
    <!-- ================================================================= -->

    <!-- Elemento visual para la barra de carga en la parte superior -->
    <div id="loading-bar"></div>

    <!-- Estructura de capas para el fondo con efecto visual -->
    <div class="page-background"></div>
    <div class="page-content">

        <!-- BARRA DE NAVEGACIÓN (HEADER) -->
        <!-- Esta sección decide qué menú mostrar -->
        <header>
            <?php
            // Aquí revisamos nuestra variable "bandera" ($usuario_logueado).
            if ($usuario_logueado) {
                // Si el usuario ha iniciado sesión, incluimos el menú privado.
                include '../../includes/_header_privado.php';
            } else {
                // Si no, incluimos el menú público con los botones de Login/Registro.
                include '../../includes/_header_publico.php';
            }
            ?>
        </header>

        <!-- CONTENIDO PRINCIPAL DE LA PÁGINA DE CONTACTO -->
        <main class="static-page">
            <div class="content-container">
                <h1>Contacto</h1>
                <p>Si tienes alguna pregunta, consulta o deseas saber más sobre nuestras oportunidades, no dudes en escribirnos.</p>
                <br>
                <h2>Información de Contacto</h2>
                <p><strong>Empresa:</strong> LVTN Corp.</p>
                <!-- 'mailto:' crea un enlace que abre el programa de correo del usuario. -->
                <p><strong>Email:</strong> <a href="mailto:empirelvtn2025@gmail.com">empirelvtn2025@gmail.com</a></p>
                
                <!-- SECCIÓN DE ICONOS DE REDES SOCIALES -->
                <div class="social-icons-contact">
                    <h3>También puedes encontrarnos en:</h3>

                    <!-- Enlace a YouTube -->
                    <!-- target="_blank" abre el enlace en una nueva pestaña. rel="noopener noreferrer" es por seguridad. -->
                    <a href="https://www.youtube.com/@Leviatan_LVTN" target="_blank" rel="noopener noreferrer" title="YouTube">
                        <i class="fa-brands fa-youtube"></i>
                    </a>

                    <!-- Enlace a WhatsApp -->
                    <!-- 'wa.me/' es la URL oficial de WhatsApp para iniciar chats. -->
                    <a href="https://wa.me/34123456789" target="_blank" rel="noopener noreferrer" title="WhatsApp">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </main>

        <!-- PIE DE PÁGINA -->
        <footer>
            <?php
            // Incluimos el pie de página desde un archivo separado para reutilizarlo en todas las páginas.
            include '../../includes/_footer.php';
            ?>
        </footer>

    </div> <!-- Cierre del div .page-content -->
</body>
</html>
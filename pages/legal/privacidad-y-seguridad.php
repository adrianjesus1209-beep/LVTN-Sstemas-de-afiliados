<?php
/*
 * =================================================================
 *  SECCIÓN 1: PREPARACIÓN DEL SERVIDOR (PHP)
 * =================================================================
 * Este código revisa si la persona que visita la página ya ha
 * iniciado sesión.
 */

// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php'; // Incluimos la conexión a la base de datos.

// Esta variable es como un interruptor. La llamamos $usuario_logueado.
// Se pone en 'encendido' (true) si el usuario ya inició sesión.
// Si no, se queda en 'apagado' (false).
// Más abajo la usaremos para decidir qué menú mostrar.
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
    <title>Privacidad y Seguridad - LVTN</title>
    
    <!-- Aquí se cargan las fuentes de letra (Google Fonts) y los íconos (Font Awesome) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Hoja de estilos principal del sitio -->
    <link rel="stylesheet" href="../../css/style.css">

    <!-- SCRIPT PARA LA BARRA DE CARGA VISUAL -->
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

    <!-- Elemento visual para la barra de carga -->
    <div id="loading-bar"></div>

    <!-- Estructura de capas para el fondo con efecto visual -->
    <div class="page-background"></div>
    <div class="page-content">
    
        <!-- BARRA DE NAVEGACIÓN (HEADER) -->
        <header>
            <?php
            // Aquí revisamos nuestro "interruptor" ($usuario_logueado).
            if ($usuario_logueado) {
                // Si está 'encendido' (true), mostramos el menú para usuarios registrados.
                include '../../includes/_header_privado.php';
            } else {
                // Si está 'apagado' (false), mostramos el menú para el público general.
                include '../../includes/_header_publico.php';
            }
            ?>
        </header>

        <!-- CONTENIDO PRINCIPAL - TEXTO DE POLÍTICA DE PRIVACIDAD -->
        <!-- La clase "static-page" le da un estilo general a las páginas de solo texto. -->
        <main class="static-page">
            <div class="content-container">
                <h1>Política de Privacidad y Seguridad</h1>
                <p class="last-updated">Última actualización: 01 de agosto de 2025</p>
                
                <p>En LVTN, tu confianza lo es todo. Por eso hemos creado una política de privacidad clara y transparente. Aquí te explicamos cómo cuidamos tu información en cada paso del camino.</p>
                
                <h2>1. ¿Qué Información Recopilamos?</h2>
                <p>Con el fin de que tu cuenta funcione correctamente y mejorar tu experiencia, recopilamos únicamente los datos esenciales: tu información de contacto, los datos de pago de forma segura y cómo interactúas con la plataforma.</p>
                
                <h2>2. ¿Cómo Usamos tus Datos?</h2>
                <p>Tus datos se utilizan solo para asegurar el buen funcionamiento de tu cuenta, procesar tus ganancias, mejorar continuamente la plataforma y mantenerte informado con comunicaciones esenciales sobre tu servicio.</p>
                
                <h2>3. Nuestro Compromiso de Seguridad</h2>
                <p>Aplicamos protocolos de seguridad de vanguardia para su protección. Bajo ninguna circunstancia se procederá a la venta de sus datos. La divulgación a terceros solo se efectuará en estricto cumplimiento de los requerimientos legales.</p>
                
                <h2>4. El Control es Tuyo</h2>
                <p>Usted mantiene el control total sobre su información. Dispone del derecho a acceder, rectificar o eliminar sus datos directamente desde su panel de cuenta en cualquier momento.</p>

                <h2>5. Actualizaciones de la Política</h2>
                <p>Cualquier cambio significativo en esta política será comunicado de forma proactiva para garantizar su pleno conocimiento. Nuestro compromiso con la transparencia es inquebrantable.</p>
                
                <h2>6. Contacto y Consultas</h2>
                <p>Si surgieran dudas, nuestro personal especializado está preparado para ofrecerle asistencia. Le invitamos a utilizar nuestro formulario de soporte o contactarnos por correo electrónico para garantizar una respuesta expedita a sus consultas.</p>

            </div>
        </main>

        <!-- PIE DE PÁGINA -->
        <footer>
            <?php 
            // Incluimos el pie de página desde un archivo separado.
            include '../../includes/_footer.php'; 
            ?>
        </footer>

    </div> <!-- Cierre del div .page-content -->
</body>
</html>
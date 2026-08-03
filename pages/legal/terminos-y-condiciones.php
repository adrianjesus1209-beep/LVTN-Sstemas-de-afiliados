<?php
/*
 * =================================================================
 *  SECCIÓN 1: PREPARACIÓN DEL SERVIDOR (PHP)
 * =================================================================
 * Este código revisa si la persona que visita la página ya ha
 * iniciado sesión para saber qué menú mostrarle.
 */

// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php'; // Incluimos la conexión a la base de datos.

// Creamos una variable que funciona como un interruptor: $usuario_logueado.
// Se pone en 'encendido' (true) si el usuario ya inició sesión.
// Si no, se queda en 'apagado' (false).
// La usaremos más abajo para mostrar el menú correcto.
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
    <title>Términos y Condiciones - LVTN</title>
    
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
                // Si está 'encendido' (true), mostramos el menú para usuarios que ya entraron.
                include '../../includes/_header_privado.php';
            } else {
                // Si está 'apagado' (false), mostramos el menú para el público general.
                include '../../includes/_header_publico.php';
            }
            ?>
        </header>

        <!-- CONTENIDO PRINCIPAL - TEXTO DE TÉRMINOS Y CONDICIONES -->
        <!-- La clase "static-page" le da un estilo general a las páginas de solo texto. -->
        <main class="static-page">
            <div class="content-container">
                <h1>Términos y Condiciones de Uso</h1>
                <p class="last-updated">Última actualización: 01 de agosto de 2025</p>

                <p>Bienvenido a LVTN. Estos términos y condiciones describen las reglas y regulaciones para el uso del sitio web de LVTN. Al acceder a este sitio web, asumimos que aceptas estos términos y condiciones. No continúes usando LVTN si no estás de acuerdo con todo lo aquí establecido.</p>

                <h2>1. Cuentas de Usuario</h2>
                <p>Para acceder a ciertas funciones, como las oportunidades de negocio, deberás crear una cuenta. Eres responsable de mantener segura tu contraseña y de todo lo que ocurra en tu cuenta.</p>

                <h2>2. Propiedad Intelectual</h2>
                <p>El servicio, el logo, los textos y todo el contenido original son propiedad de LVTN y están protegidos por ley. No puedes copiarlos o usarlos sin nuestro permiso.</p>

                <h2>3. Uso Aceptable</h2>
                <p>Te comprometes a no usar la plataforma para nada ilegal o prohibido. Esto incluye no revender nuestro contenido, no realizar actividades fraudulentas y no intentar hackear nuestros sistemas.</p>
                <ul>
                    <li>No distribuir ni revender contenido sin permiso.</li>
                    <li>No participar en actividades engañosas.</li>
                    <li>No intentar acceder a partes del sistema a las que no tienes permiso.</li>
                </ul>

                <h2>4. Pagos y Suscripciones</h2>
                <p>Algunas partes del servicio requieren una compra. Al pagar, aceptas que tu información de pago es correcta. Todos los pagos se manejan de forma segura a través de terceros.</p>

                <h2>5. Límite de Responsabilidad</h2>
                <p>LVTN no se hace responsable de pérdidas o daños que puedan surgir por el uso de nuestro servicio. Usas la plataforma bajo tu propio riesgo.</p>

                <h2>6. Cambios en los Términos</h2>
                <p>Podemos cambiar estos términos en cualquier momento. Si el cambio es importante, te avisaremos con antelación. Seguir usando el servicio significa que aceptas los nuevos términos.</p>

                <h2>7. Contacto</h2>
                <p>Si tienes alguna pregunta sobre estos Términos, puedes escribirnos a nuestro correo: <strong>empirelvtn2025@gmail.com</strong>.</p>
                
            </div>
        </main>

        <!-- PIE DE PÁGINA -->
        <footer>
            <?php 
            // Incluimos el pie de página desde un archivo separado para reutilizarlo.
            include '../../includes/_footer.php'; 
            ?>
        </footer>

    </div> <!-- Cierre del div .page-content -->
</body>
</html>
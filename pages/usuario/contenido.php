<?php
/*
 * =================================================================
 *  SECCIÓN 1: SEGURIDAD Y PREPARACIÓN DEL SERVIDOR (PHP)
 * =================================================================
 * Esta es la parte más importante de esta página.
 * Se asegura de que SOLO los usuarios que han iniciado sesión puedan verla.
 */

// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';

// BARRERA DE SEGURIDAD:
// Si el visitante no ha iniciado sesión, lo "expulsamos" a la página de login.
requiere_login();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- ================================================================= -->
    <!--  SECCIÓN 2: CABECERA DEL DOCUMENTO (METADATOS Y ESTILOS)         -->
    <!-- ================================================================= -->
    <meta charset="UTF-8">
    <title>Contenido - LVTN</title>

    <!-- Hoja de estilos principal (necesaria para la barra de carga y el fondo) -->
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

    <!-- Estilos específicos para esta página de "en construcción" -->
    <style>
        html, body {
            height: 100%;
            margin: 0;
            /* Usamos la estructura de capas para el fondo, igual que en otras páginas */
        }

        /* Centramos el contenido vertical y horizontalmente */
        .content-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            height: 100vh; /* Ocupa toda la altura de la pantalla */
        }
        
        h1 {
            font-size: 4rem; /* Un tamaño de letra grande pero legible */
            color: #fff;
            margin-bottom: 20px;
        }
        p {
            font-size: 1.2rem;
            color: #aaa;
        }
    </style>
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

        <!-- BARRA DE NAVEGACIÓN -->
        <!-- Como esta página es privada, siempre incluimos el header para usuarios logueados. -->
        <header>
            <?php include '../../includes/_header_privado.php'; ?>
        </header>

        <!-- CONTENIDO PRINCIPAL DE LA PÁGINA -->
        <main>
            <div class="content-container">
                <h1>Contenido en Construcción</h1>
                <p>Aquí se mostrará el acceso a las películas, cursos y demás contenido exclusivo para miembros.</p>
            </div>
        </main>

    </div>
</body>
</html>
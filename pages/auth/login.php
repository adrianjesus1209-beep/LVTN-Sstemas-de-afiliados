<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - LVTN</title>
    
    <!-- Enlaces para estilos y fuentes: Google Fonts, Font Awesome (para el ícono del ojo) y nuestra hoja de estilos. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../../css/style_registro-login.css">
    
    <!-- Script para la barra de carga visual de la página -->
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
    <!-- Elementos para el diseño visual: barra de carga y fondo -->
    <div id="loading-bar"></div>
    <div class="page-background"></div>
    <div class="page-content">
        <header>
            <!-- Barra de navegación superior -->
            <nav>
                <div class="logo"><a href="../../index.php"><img src="../../css/img/logo.png" alt="Logo de LVTN"></a></div>
                <div class="home-button"><a href="../../index.php">HOGAR</a></div>
                <div class="auth-buttons"><a href="registro.php" class="btn btn-register">REGISTRO</a></div>
            </nav>
        </header>
        
        <main class="auth-page">
            <div class="auth-container">
                <h2><span class="letra-roja">I</span>niciar Sesión</h2>

                <?php
                // --- MOSTRAR MENSAJES DE ERROR O ÉXITO ---
                // Revisamos si hay algún mensaje guardado en la sesión desde otra página.
                // Por ejemplo, el mensaje de "Comprobante enviado" aparece aquí.
                $mensajes_flash = get_all_flashes();
                if (!empty($mensajes_flash['error'])) {
                    echo '<div class="message error">'.h($mensajes_flash['error']).'</div>';
                }
                if (!empty($mensajes_flash['success'])) {
                    echo '<div class="message success">'.h($mensajes_flash['success']).'</div>';
                }
                ?>

                <!-- El formulario envía los datos a 'login_process.php' para ser verificados -->
                <form action="../../php/login_process.php" method="POST">
                    <div class="form-group">
                        <label for="identifier">Usuario o Correo Electrónico</label>
                        <!-- Campo para el identificador. El usuario puede escribir su nombre de usuario O su email. -->
                        <input type="text" id="identifier" name="identifier" value="<?=htmlspecialchars($_SESSION['form_data']['identifier'] ?? '')?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <!-- Contenedor para el campo de contraseña y el ícono del "ojo". -->
                        <div class="password-container">
                            <input type="password" id="password" name="password" required>
                            <!-- El ícono del ojo llama a la función de JavaScript para mostrar/ocultar la contraseña. -->
                            <span class="toggle-password" onclick="togglePasswordVisibility('password')">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-submit">INICIAR SESIÓN</button>
                </form>
                <p>¿Eres nuevo en LVTN? <a href="registro.php" class="form-link">Regístrate ahora</a>.</p>
            </div>
        </main>

    <!-- SCRIPT PARA MOSTRAR/OCULTAR CONTRASEÑA -->
    <script>
        // Esta función es idéntica a la de la página de registro.
        function togglePasswordVisibility(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const toggleIcon = passwordField.nextElementSibling.querySelector('i'); 
            
            // Si el campo es de tipo 'password', lo cambiamos a 'text' y cambiamos el ícono.
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                // Si ya se ve, lo volvemos a ocultar y regresamos el ícono original.
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>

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
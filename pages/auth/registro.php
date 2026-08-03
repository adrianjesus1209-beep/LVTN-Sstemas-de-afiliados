<?php
// Arranque común: sesión, configuración y funciones auxiliares.
// (Permite guardar mensajes como "error de contraseña" o "registro exitoso" y
// mostrarlos después de que el formulario se envíe.)
require_once '../../includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - LVTN</title>
    
    <!-- Enlaces para las fuentes de Google Fonts y los íconos de Font Awesome (para el ojo de la contraseña) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <!-- Enlazamos la hoja de estilos específica para el registro y el login -->
    <link rel="stylesheet" href="../../css/style_registro-login.css">

    <!-- Este pequeño script controla una barra de carga simple para mejorar la experiencia visual al cargar la página -->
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
    <!-- Elementos para la barra de carga y el fondo de la página -->
    <div id="loading-bar"></div>
    <div class="page-background"></div>

    <div class="page-content">
        <header>
            <!-- Barra de navegación superior -->
            <nav>
                <div class="logo">
                    <a href="../../index.php"><img src="../../css/img/logo.png" alt="Logo de LVTN"></a>
                </div>
                <div class="home-button">
                    <a href="../../index.php">HOGAR</a>
                </div>
                <div class="auth-buttons">
                    <a href="login.php" class="btn btn-login">INICIAR SESIÓN</a>
                </div>
            </nav>
        </header>

        <main class="auth-page">
            <div class="auth-container">
                <h2><span class="letra-roja">C</span>rear una Cuenta</h2>

                <?php
                // --- MOSTRAR MENSAJES DE ERROR O ÉXITO ---
                // Aquí revisamos si hay algún mensaje guardado en la sesión.

                $mensajes_flash = get_all_flashes();

                // Si existe un mensaje de error, lo mostramos.
                if (isset($mensajes_flash['error'])) {
                    echo '<div class="message error">' . h($mensajes_flash['error']) . '</div>';
                }
                // Hacemos lo mismo para los mensajes de éxito.
                if (isset($mensajes_flash['success'])) {
                    echo '<div class="message success">' . h($mensajes_flash['success']) . '</div>';
                }

                // --- RELLENAR EL FORMULARIO SI HAY UN ERROR ---
                // Si el registro falla, guardamos los datos que el usuario ya escribió para no borrarlos.
                $form_data = $_SESSION['form_data'] ?? [];
                // Y después de recuperarlos, los borramos de la sesión.
                unset($_SESSION['form_data']);
                ?>

                <!-- El formulario envía los datos al archivo 'register_process.php' usando el método POST -->
                <form action="../../php/register_process.php" method="POST">
                    
                    <div class="form-group">
                        <label for="username">Nombre de Usuario</label>
                        <!-- El atributo 'value' usa PHP para rellenar el campo con el dato que el usuario ya había ingresado -->
                        <input type="text" id="username" name="username" required 
                            value="<?= htmlspecialchars($form_data['username'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required
                            value="<?= htmlspecialchars($form_data['email'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" required>
                            <!-- Este es el ícono del "ojo" que al hacer clic llama a la función de JavaScript -->
                            <span class="toggle-password" onclick="togglePasswordVisibility('password')">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Confirmar Contraseña</label>
                        <input type="password" id="password_confirm" name="password_confirm" required>
                    </div>

                    <div class="form-group">
                        <label for="promo_code">Código Promocional (Opcional)</label>
                        <input type="text" id="promo_code" name="promo_code"
                            value="<?= htmlspecialchars($form_data['promo_code'] ?? '') ?>">
                    </div>

                    <div class="form-group-terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            Acepto los <a href="../legal/terminos-y-condiciones.php" target="_blank">Términos y Condiciones</a>
                            y la <a href="../legal/privacidad-y-seguridad.php" target="_blank">Política de Privacidad</a>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-submit">REGISTRARME</button>
                </form>
                <p>¿Ya tienes una cuenta? <a href="login.php" class="form-link">Inicia sesión aquí</a>.</p>
            </div>
        </main>

    <!-- SCRIPT PARA MOSTRAR/OCULTAR CONTRASEÑA -->
    <script>
        // Esta función de JavaScript se encarga de cambiar la visibilidad de la contraseña.
        function togglePasswordVisibility(fieldId) {
            // Obtenemos el campo de la contraseña y el ícono del ojo.
            const passwordField = document.getElementById(fieldId);
            const toggleIcon = passwordField.nextElementSibling.querySelector('i'); 
            
            // Si el campo es de tipo 'password', lo cambiamos a 'text' para que se vea.
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                // Y cambiamos el ícono del ojo abierto al ojo cerrado.
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                // Si ya se ve, lo volvemos a ocultar poniéndolo como tipo 'password'.
                passwordField.type = 'password';
                // Y regresamos el ícono al ojo abierto.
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

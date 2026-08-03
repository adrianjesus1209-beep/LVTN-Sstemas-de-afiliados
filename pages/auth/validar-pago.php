<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';

// --- MEDIDA DE SEGURIDAD ---
// Verificamos si el ID del nuevo usuario existe en la sesión.
// Si no existe, significa que nadie se ha registrado en este momento,
// por lo que redirigimos a la página de login para evitar accesos directos.
if (!isset($_SESSION['new_user_id_for_payment'])) {
    header('Location: login.php');
    exit(); // Detenemos la ejecución del script.
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LVTN - Validar Pago</title>

    <!-- Enlaces a las fuentes de Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet"> 
    
    <!-- ====================================================== -->
    <!--           ENLACES A NUESTRAS HOJAS DE ESTILO (CSS)     -->
    <!-- ====================================================== -->
    <link rel="stylesheet" href="../../css/style.css"> 
    <link rel="stylesheet" href="../../css/style_registro-login.css">
    <!-- ====================================================== -->

</head>
<body>
    <!-- Elementos para la barra de carga y el fondo de la página -->
    <div id="loading-bar"></div>
    <div class="page-background"></div>
    <div class="page-content">

    <header>
        <?php 
        // Incluimos el encabezado público. Lo hacemos desde un archivo separado
        // para no tener que repetir el mismo código en todas las páginas.
        require '../../includes/_header_publico.php'; 
        ?>
    </header>

    <main>
        <div class="auth-page"> 
            <div class="auth-container payment-page"> 
                <h2><span class="letra-roja">Último</span> Paso</h2>

                <?php
                // Mostramos los mensajes de éxito o error que vienen desde el registro.
                $mensajes_flash = get_all_flashes();
                if (isset($mensajes_flash['success'])) {
                    echo '<p class="message success">' . h($mensajes_flash['success']) . '</p>';
                }
                if (isset($mensajes_flash['error'])) {
                    echo '<p class="message error">' . h($mensajes_flash['error']) . '</p>';
                }
                ?>

                <!-- SECCIÓN 1: INSTRUCCIONES DE PAGO -->
                <div class="payment-instructions">
                    <h4>Paso 1: Realiza el Pago</h4>
                    <p>Para activar tu cuenta, realiza la transferencia con los siguientes datos. Guarda el comprobante, lo necesitarás en el siguiente paso.</p>
                    <ul>
                        <!-- IMPORTANTE: Estos datos son de ejemplo, hay que reemplazarlos con los datos reales de la cuenta bancaria. -->
                        <li><strong>Banco:</strong> <span>[NOMBRE DE TU BANCO]</span></li>
                        <li><strong>Número de Cuenta:</strong> <span>[TU NÚMERO DE CUENTA]</span></li>
                        <li><strong>Titular:</strong> <span>[TU NOMBRE COMPLETO]</span></li>
                        <li><strong>Monto:</strong> <span>[PRECIO DE LA AFILIACIÓN]</span></li>
                        <li><strong>Concepto:</strong> <span>Activación LVTN</span></li>
                    </ul>
                </div>

                <hr> <!-- Una línea para separar visualmente las dos secciones -->

                <!-- SECCIÓN 2: FORMULARIO PARA VALIDAR EL PAGO -->
                <div class="payment-validation-form">
                    <h4>Paso 2: Ingresa tu Comprobante</h4>
                    <p>Introduce los <strong>últimos 8 dígitos</strong> de la referencia u operación que aparece en tu comprobante.<br><br> <strong>Atención:</strong><br> Si deseas actualizar tu comprobante, puedes hacerlo.<br>Sin embargo, debe ser legítimo.<br>De lo contrario, no podremos validar tu cuenta. </p>

                    <!-- Este formulario enviará los datos a 'validar-pago_process.php' -->
                    <form action="../../php/validar-pago_process.php" method="POST">
                        
                        <!-- Campo oculto: El usuario no lo ve, pero envía el ID del usuario junto con el formulario.
                            Así, el siguiente script sabrá a quién pertenece el comprobante. -->
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['new_user_id_for_payment']); ?>">
                        
                        <div class="form-group">
                            <label for="codigo_comprobante">Código de Comprobante (8 dígitos)</label>
                            <!-- Atributos de validación:
                                - required: no se puede enviar vacío.
                                - minlength/maxlength="8": debe tener exactamente 8 caracteres.
                                - pattern: solo permite letras y números.
                                - title: mensaje que aparece si el patrón no se cumple. -->
                            <input type="text" id="codigo_comprobante" name="codigo_comprobante" required minlength="8" maxlength="8" pattern="[a-zA-Z0-9]{8}" title="El código debe tener exactamente 8 caracteres alfanuméricos.">
                        </div>

                        <button type="submit" class="btn-submit">Enviar y Finalizar</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <?php 
        // Incluimos el pie de página, también desde un archivo reutilizable.
        include '../../includes/_footer.php'; 
        ?>
    </footer>

    </div>

</body>
</html>
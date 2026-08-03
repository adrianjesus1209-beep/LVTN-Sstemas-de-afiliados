<?php
/*
 * -----------------------------------------------------------------
 *  PASO 1: PREPARACIÓN Y SEGURIDAD
 * -----------------------------------------------------------------
 */
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php';
require_once '../../php/encryption_helpers.php'; // Para desencriptar datos bancarios.
require_once '../../php/commission_logic.php'; // Para calcular niveles y ganancias.

// Barrera de seguridad: si no hay una sesión iniciada, se redirige al login.
requiere_login();
$user_id = $_SESSION['user_id']; // Obtenemos el ID del usuario logueado.

/*
 * -----------------------------------------------------------------
 *  PASO 2: OBTENER TODOS LOS DATOS DEL USUARIO
 * -----------------------------------------------------------------
 */
// La lista de bancos y la función para generar el HTML del <select>.
// ($bancos_venezuela viene de config/config.php, la fuente única de este dato.)
function generar_opciones_banco($bancos, $banco_seleccionado = null) {
    $html = '<option value="">-- Seleccione un banco --</option>';
    foreach ($bancos as $codigo => $nombre) {
        $selected = ($codigo == $banco_seleccionado) ? 'selected' : '';
        $html .= "<option value=\"{$codigo}\" {$selected}>{$nombre} ({$codigo})</option>";
    }
    return $html;
}

// 2.1: Obtener datos básicos del usuario de la tabla 'usuarios'.
$stmt_user = $conn->prepare("SELECT username, telegram_usuario, nombre_completo, email, codigo_referido_propio, foto_perfil FROM usuarios WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();
if (!$user_data) { session_destroy(); header('Location: login.php'); exit; }

// 2.2: Obtener datos bancarios (si existen).
$stmt_bank = $conn->prepare("SELECT * FROM datos_bancarios_asesores WHERE id_usuario = ?");
$stmt_bank->bind_param("i", $user_id);
$stmt_bank->execute();
$bank_data_raw = $stmt_bank->get_result()->fetch_assoc();
$stmt_bank->close();
$bank_data = []; // Preparamos un array vacío para los datos desencriptados.
if ($bank_data_raw) {
    $bank_data = $bank_data_raw;
    // ¡IMPORTANTE! Desencriptamos los datos sensibles para mostrarlos en los inputs del formulario.
    $bank_data['numero_cuenta'] = decrypt_data($bank_data_raw['numero_cuenta']);
    $bank_data['cedula_pagomovil'] = decrypt_data($bank_data_raw['cedula_pagomovil']);
    $bank_data['telefono_pagomovil'] = decrypt_data($bank_data_raw['telefono_pagomovil']);
}

// 2.3: Calcular estadísticas de referidos.
$codigo_referido_propio = $user_data['codigo_referido_propio'];
$numero_afiliados = 0;
if (!empty($codigo_referido_propio)) {
    // Contamos cuántos usuarios ACTIVOS han usado el código de referido de este usuario.
    $stmt_afiliados = $conn->prepare("SELECT COUNT(id) as total_afiliados FROM usuarios WHERE codigo_referido_usado = ? AND estado_cuenta = 'activo'");
    $stmt_afiliados->bind_param("s", $codigo_referido_propio);
    $stmt_afiliados->execute();
    $resultado_afiliados = $stmt_afiliados->get_result()->fetch_assoc();
    $numero_afiliados = $resultado_afiliados['total_afiliados'];
    $stmt_afiliados->close();
}

// 2.4: Usar la lógica de comisiones para obtener el nivel actual, la ganancia, el progreso, etc.
$commission_details = get_commission_details($numero_afiliados);

// 2.5: Preparar la ruta de la foto de perfil para mostrarla en la imagen.
$ruta_foto_perfil = BASE_URL . '/uploads/perfiles/' . h($user_data['foto_perfil']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil-LVTN</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">

    <!-- Estos estilos en la etiqueta <style> son específicos para esta página de perfil,
         para no sobrecargar el archivo CSS principal con reglas que solo se usan aquí. -->
    <style>
        .form-group input[type="text"], .form-group input[type="email"], .form-group input[type="password"], .form-group textarea, .form-group select, .phone-input-wrapper { width: 100%; padding: 12px 15px; border: 1px solid #555; border-radius: 8px; background-color: rgba(255, 255, 255, 0.05); color: #ffffff; font-size: 1em; font-family: 'Nunito', sans-serif; transition: all 0.3s ease; box-sizing: border-box; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus, .phone-input-wrapper:focus-within { border-color: #d42a3e; background-color: rgba(255, 255, 255, 0.1); outline: none; box-shadow: 0 0 8px rgba(212,42,62,0.5); }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .select-wrapper, .phone-input-wrapper { position: relative; padding: 0; }
        .form-group select { padding: 12px 40px 12px 15px; cursor: pointer; -webkit-appearance: none; -moz-appearance: none; appearance: none; }
        .select-wrapper::after { content: '\f078'; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; top: 50%; right: 18px; transform: translateY(-50%); color: #aaa; font-size: 0.9em; pointer-events: none; transition: color 0.3s ease; }
        .select-wrapper:hover::after { color: #d42a3e; }
        .form-group select option { background-color: #20202a; color: #ffffff; }
        .phone-input-wrapper { display: flex; align-items: center; }
        .phone-prefix { padding: 12px 15px; color: #999; font-weight: bold; font-size: 1em; border-right: 1px solid #555; }
        .phone-input-wrapper input[type="tel"] { width: 100%; padding: 12px 15px; border: none; background-color: transparent; color: #ffffff; font-size: 1em; outline: none; }
        .profile-picture-container { position: relative; width: 150px; height: 150px; margin: 0 auto 25px; }
        .profile-picture-label { display: block; width: 100%; height: 100%; border-radius: 50%; cursor: pointer; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 3px solid #fff; }
        .profile-picture { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease; }
        .profile-picture-label:hover .profile-picture { transform: scale(1.05); filter: brightness(0.7); }
        .picture-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.4); color: white; display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s ease; pointer-events: none; }
        .profile-picture-label:hover .picture-overlay { opacity: 1; }
        .picture-overlay .fa-camera { font-size: 24px; margin-bottom: 5px; }
        .hidden-file-input { display: none; }
        .static-info-data.with-icon { display: flex; align-items: center; justify-content: center; gap: 12px; font-size: 2.2em; color: #d42a3e; font-family: 'Orbitron', sans-serif; margin-top: 10px; }
        .with-icon i { font-size: 0.8em; color: #eee; }
        .contact-form fieldset { background-color: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 25px; margin-bottom: 30px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.3); }
        .contact-form fieldset legend { display: flex; align-items: center; gap: 12px; font-family: 'Orbitron', sans-serif; font-size: 1.2em; font-weight: 700; color: #ffffff; padding: 0 15px; margin-left: 10px; border: none; }
        .contact-form fieldset legend i { color: #d42a3e; font-size: 1.1em; }
        .btn-register, .copy-btn { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .btn-register:hover, .copy-btn:hover { transform: translateY(-3px); }
        .btn-register:hover { box-shadow: 0 5px 20px rgba(255, 60, 82, 0.5); }
        .copy-btn:hover { box-shadow: 0 5px 20px rgba(205, 59, 83, 0.5); }
        .stat-details { font-size: 0.9em; color: #aaa; margin-top: 10px; }
        .stat-details strong { color: #fff; }
        .progress-container { margin-top: 15px; }
        .progress-bar-background { background-color: rgba(0,0,0,0.3); border-radius: 5px; height: 8px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        .progress-bar-fill { height: 100%; border-radius: 5px; transition: width 0.5s ease-in-out; background-color: #ff1a48ff; box-shadow: inset 0 -1px 1px rgba(255,255,255,0.15); }
        .notice-box { margin: 20px 0; padding: 15px; background-color: rgba(255, 196, 0, 0.1); border: 1px solid rgba(255, 196, 0, 0.5); border-radius: 8px; text-align: center; }
        .notice-box p { margin:0; color: #ffc400; font-size: 0.9em; }
    </style>
</head>
<body>
    <div id="loading-bar"></div>
    <div class="page-background"></div>
    <div class="page-content">
        <header>
            <?php include '../../includes/_header_privado.php'; // Incluimos el encabezado para usuarios logueados. ?>
        </header>
        <main class="static-page">
            <div class="content-container">
                <h1>Mi Perfil</h1>
                <?php
                // Mostramos mensajes de éxito o error que vienen del script que procesa el formulario.
                $mensajes_flash = get_all_flashes();
                if (isset($mensajes_flash['success_message'])) { echo '<p class="message success">' . h($mensajes_flash['success_message']) . '</p>'; }
                if (isset($mensajes_flash['error_message'])) { echo '<p class="message error">' . h($mensajes_flash['error_message']) . '</p>'; }
                ?>
                <div class="edit-profile-layout">
                    <!-- COLUMNA IZQUIERDA: FORMULARIO DE EDICIÓN -->
                    <div class="edit-form-column">
                        <form action="../../php/edit_process.php" method="POST" class="contact-form" enctype="multipart/form-data">
                            <!-- Sección para cambiar la foto de perfil -->
                            <div class="profile-picture-container">
                                <label for="foto_perfil" class="profile-picture-label"><img src="<?php echo $ruta_foto_perfil; ?>" alt="" id="imagePreview" class="profile-picture"><div class="picture-overlay"><i class="fas fa-camera"></i><span>Cambiar</span></div></label>
                                <input type="file" id="foto_perfil" name="foto_perfil" class="hidden-file-input" accept="image/jpeg, image/png, image/gif">
                            </div>
                            <p style="text-align: center; margin-top: -15px; margin-bottom: 30px; font-size: 0.9em; color: #888;">Haz clic en la foto de perfil para cambiarla (máx 1MB).</p>
                            
                            <!-- Campos de datos personales -->
                            <div class="form-group"><label for="nombre_completo">Nombre Completo</label><input type="text" id="nombre_completo" name="nombre_completo" value="<?php echo htmlspecialchars($user_data['nombre_completo'] ?? ''); ?>" required pattern="[a-zA-ZñÑáéíóúÁÉÍÓÚüÜ\s]+" title="Solo se permiten letras y espacios."></div>
                            <div class="form-group"><label for="email">Correo Electrónico</label><input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required></div>

                            <!-- Campo de Telegram condicional: solo se muestra si el usuario ya guardó datos de pago. -->
                            <?php if (!empty($bank_data_raw)): ?>
                                <div class="form-group">
                                    <label for="telegram_usuario">Usuario de Telegram</label>
                                    <input type="text" id="telegram_usuario" name="telegram_usuario" value="<?= htmlspecialchars($user_data['telegram_usuario'] ?? '') ?>" placeholder="@TuUsuario" pattern="^@.*" title="El usuario de Telegram debe comenzar con @.">
                                    <p style="font-size: 0.85em; color: #999; margin-top: 5px;">Ingresa tu usuario de Telegram comenzando con @. Esencial para validar tu ingreso al grupo.</p>
                                </div>
                            <?php else: ?>
                                <div class="notice-box"><p><i class="fas fa-info-circle"></i> Para añadir tu usuario de Telegram, primero debes configurar un método de pago en la sección de abajo.</p></div>
                            <?php endif; ?>
                            
                            <hr>

                            <!-- Sección plegable para cambiar la contraseña -->
                            <div class="collapsible-container">
                                <button type="button" class="collapsible-button">Cambiar Contraseña</button>
                                <div class="collapsible-content">
                                    <div class="content-inner">
                                        <p style="color: #919191ff; font-size: 0.9em;">Déjalos en blanco si no quieres cambiarla.</p>
                                        <div class="form-group"><label for="new_password">Nueva Contraseña</label><input type="password" id="new_password" name="new_password"></div>
                                        <div class="form-group"><label for="confirm_password">Confirmar Nueva Contraseña</label><input type="password" id="confirm_password" name="confirm_password"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Sección plegable para los métodos de pago -->
                            <div class="collapsible-container">
                                <button type="button" class="collapsible-button">Métodos de Pago de Comisiones</button>
                                <div class="collapsible-content">
                                    <div class="content-inner">
                                        <p style="color: #bbb; font-size: 0.9em;">Puedes rellenar uno o ambos métodos.</p>
                                        <fieldset>
                                            <legend><i class="fas fa-university"></i> Datos para Transferencia</legend>
                                            <div class="form-group"><label for="banco_transferencia">Banco</label><div class="select-wrapper"><select id="banco_transferencia" name="banco_transferencia"><?php echo generar_opciones_banco($bancos_venezuela, $bank_data['banco_transferencia'] ?? null); ?></select></div></div>
                                            <div class="form-group"><label for="nombre_titular">Nombre Completo del Titular</label><input type="text" id="nombre_titular" name="nombre_titular" value="<?php echo htmlspecialchars($bank_data['nombre_titular'] ?? ''); ?>"></div>
                                            <div class="form-group"><label for="numero_cuenta">Número de Cuenta (20 dígitos)</label><input type="text" id="numero_cuenta" name="numero_cuenta" maxlength="20" pattern="\d{20}" title="Debe contener exactamente 20 dígitos numéricos." value="<?php echo htmlspecialchars($bank_data['numero_cuenta'] ?? ''); ?>"></div>
                                        </fieldset>
                                        <fieldset>
                                            <legend><i class="fas fa-mobile-alt"></i> Datos para Pago Móvil</legend>
                                            <div class="form-group"><label for="banco_pagomovil">Banco</label><div class="select-wrapper"><select id="banco_pagomovil" name="banco_pagomovil"><?php echo generar_opciones_banco($bancos_venezuela, $bank_data['banco_pagomovil'] ?? null); ?></select></div></div>
                                            <div class="form-group"><label for="cedula_pagomovil">Cédula de Identidad</label><input type="text" id="cedula_pagomovil" name="cedula_pagomovil" pattern="\d+" title="Solo números, sin puntos ni comas." value="<?php echo htmlspecialchars($bank_data['cedula_pagomovil'] ?? ''); ?>"></div>
                                            <div class="form-group"><label for="telefono_pagomovil">Número de Teléfono</label><div class="phone-input-wrapper"><span class="phone-prefix">+58</span><input type="tel" id="telefono_pagomovil" name="telefono_pagomovil" pattern="\d+" placeholder="4121234567" value="<?php echo htmlspecialchars($bank_data['telefono_pagomovil'] ?? ''); ?>"></div></div>
                                        </fieldset>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-register" style="margin-top: 30px;">Guardar Cambios</button>
                        </form>
                    </div>
                    <!-- COLUMNA DERECHA: INFORMACIÓN Y ESTADÍSTICAS -->
                    <div class="info-column">
                        <div class="static-info-box">
                            <h3>Nombre de Usuario</h3>
                            <p>Este nombre es único y no se puede cambiar.</p>
                            <div class="static-info-data"><span><?php echo htmlspecialchars($user_data['username']); ?></span></div>
                        </div>
                        <div class="static-info-box">
                            <h3>Afiliados Aprobados</h3>
                            <div class="static-info-data with-icon"><i class="fas fa-users"></i>
                                <?php if (!$commission_details['is_max_level']): ?>
                                    <span><?php echo $numero_afiliados; ?></span><span style="font-size: 0.5em; color: #888; align-self: flex-end; margin-bottom: 5px;">/ <?php echo $commission_details['next_tier_goal']; ?></span>
                                <?php else: ?>
                                    <span><?php echo $numero_afiliados; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="progress-container"><div class="progress-bar-background"><div class="progress-bar-fill" style="width: <?php echo $commission_details['progress_percentage']; ?>%;"></div></div></div>
                            <div class="stat-details">
                                <?php if (!$commission_details['is_max_level']): ?> Progreso a <strong><?php echo $commission_details['tier_name']; ?></strong> <?php else: ?> <strong style="color: #28a745;">¡Nivel Máximo alcanzado! Tu comisión (90%) no subirá más.</strong> <?php endif; ?>
                            </div>
                        </div>
                        <div class="static-info-box">
                            <h3>Ganancia por Venta Actual</h3>
                             <div class="static-info-data with-icon" style="color: #28a745;"><i class="fas fa-dollar-sign" style="color: #eee;"></i><span><?php echo number_format($commission_details['amount_per_sale'], 2); ?></span></div>
                            <div class="stat-details">Nivel: <strong><?php echo $commission_details['tier_name']; ?> (<?php echo $commission_details['percentage']; ?>%)</strong></div>
                        </div>
                        
                        <?php if (!empty($bank_data_raw)): ?>
                        <div class="referral-section">
                            <h3>Tu Código de Referido</h3>
                            <p>Comparte este código con tus clientes para que se te asigne el pago.</p>
                            <div class="referral-code-wrapper"><code id="referralCode"><?php echo htmlspecialchars($user_data['codigo_referido_propio'] ?? 'N/A'); ?></code><button type="button" id="copyBtn" class="copy-btn">Copiar</button></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
        <footer>
            <?php include '../../includes/_footer.php'; ?>
        </footer>
    </div>

    <!-- SCRIPT PARA LOS PANELES PLEGABLES (CONTRASEÑA, PAGOS) -->
    <script>
        var coll = document.getElementsByClassName("collapsible-button");
        for (var i = 0; i < coll.length; i++) {
            coll[i].addEventListener("click", function() {
                this.classList.toggle("active");
                var content = this.nextElementSibling;
                if (content.style.maxHeight) {
                    content.style.maxHeight = null;
                } else {
                    // Se le suma un poco de espacio extra para que no se vea apretado.
                    content.style.maxHeight = (content.scrollHeight + 20) + "px";
                }
            });
        }
    </script>
    <!-- SCRIPT PARA OTRAS INTERACCIONES DE LA PÁGINA -->
    <script>
        // Espera a que todo el HTML esté cargado antes de ejecutar el script.
        document.addEventListener('DOMContentLoaded', (event) => {
            // 1. Hacer que los mensajes de alerta desaparezcan solos después de 4 segundos.
            setTimeout(() => {
                const alert = document.querySelector('.message');
                if(alert){ alert.classList.add('fade-out'); setTimeout(() => alert.remove(), 1000); }
            }, 4000);

            // 2. Lógica del botón "Copiar" para el código de referido.
            const copyButton = document.getElementById('copyBtn');
            const codeElement = document.getElementById('referralCode');
            if (copyButton && codeElement) {
                copyButton.addEventListener('click', () => {
                    navigator.clipboard.writeText(codeElement.innerText).then(() => {
                        const originalText = copyButton.innerText;
                        copyButton.innerText = '¡Copiado!'; // Feedback visual para el usuario.
                        setTimeout(() => { copyButton.innerText = originalText; }, 2000); // Vuelve al texto original.
                    });
                });
            }

            // 3. Lógica para previsualizar la foto de perfil antes de subirla.
            const fileInput = document.getElementById('foto_perfil');
            const imagePreview = document.getElementById('imagePreview');
            if (fileInput && imagePreview) {
                fileInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) { imagePreview.setAttribute('src', e.target.result); };
                        reader.readAsDataURL(file); // Lee el archivo y lo convierte a una URL de datos para mostrar la imagen.
                    }
                });
            }
        });
    </script>
</body>
</html>
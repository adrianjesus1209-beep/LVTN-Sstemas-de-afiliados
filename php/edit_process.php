<?php
require_once '../includes/bootstrap.php';
require_once 'db_connection.php';
require_once 'encryption_helpers.php'; // Necesario para encriptar los datos bancarios.

// --- BARRERA DE SEGURIDAD INICIAL ---
// Si no está logueado, o no viene de un formulario (POST), no tiene nada que hacer aquí.
requiere_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id']; // Obtenemos el ID del usuario que está editando su perfil.

// --- INICIO DE LA TRANSACCIÓN: OPERACIÓN "TODO O NADA" ---
// Creamos una transacción. Si CUALQUIER paso de guardado falla, se deshará TODO.
// Esto evita que los datos queden en un estado inconsistente (ej: se guarda el nombre pero no la contraseña).
$conn->begin_transaction();

try {
    // --- PASO 1: RECOGER Y LIMPIAR TODOS LOS DATOS DEL FORMULARIO ---
    $nombre_completo = htmlspecialchars(trim($_POST['nombre_completo']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    
    // El usuario de Telegram es opcional, así que lo manejamos con cuidado.
    $telegram_usuario = !empty(trim($_POST['telegram_usuario'])) ? trim($_POST['telegram_usuario']) : null;

    // Campos de contraseña (pueden venir vacíos).
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Datos bancarios (también opcionales).
    $banco_transferencia = !empty($_POST['banco_transferencia']) ? trim($_POST['banco_transferencia']) : null;
    $nombre_titular = !empty($_POST['nombre_titular']) ? trim($_POST['nombre_titular']) : null;
    $numero_cuenta = !empty($_POST['numero_cuenta']) ? trim($_POST['numero_cuenta']) : null;
    $banco_pagomovil = !empty($_POST['banco_pagomovil']) ? trim($_POST['banco_pagomovil']) : null;
    $cedula_pagomovil = !empty($_POST['cedula_pagomovil']) ? trim($_POST['cedula_pagomovil']) : null;
    $telefono_pagomovil = !empty($_POST['telefono_pagomovil']) ? trim($_POST['telefono_pagomovil']) : null;

    // --- PASO 2: EL "MURO DE LAS VALIDACIONES" ---
    // Hacemos TODAS las comprobaciones ANTES de intentar guardar nada.
    // Si alguna falla, lanza una 'Exception' que detiene todo y salta al bloque 'catch'.
    if (empty($nombre_completo)) throw new Exception("El nombre completo es obligatorio.");
    if (!preg_match('/^[\p{L}\s]+$/u', $nombre_completo)) throw new Exception("El nombre completo solo puede contener letras y espacios.");
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception("El formato del correo no es válido.");

    // Revisar si el email ya está en uso por OTRO usuario.
    $stmt_check_email = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
    $stmt_check_email->bind_param("si", $email, $user_id);
    $stmt_check_email->execute();
    if ($stmt_check_email->get_result()->num_rows > 0) throw new Exception("El correo electrónico ya está en uso por otro usuario.");
    $stmt_check_email->close();

    // Validaciones de Telegram.
    if ($telegram_usuario !== null) {
        if (substr($telegram_usuario, 0, 1) !== '@') throw new Exception("El usuario de Telegram debe comenzar con el símbolo @.");
        // Revisar si el usuario de Telegram ya está en uso por OTRO usuario.
        $stmt_check_telegram = $conn->prepare("SELECT id FROM usuarios WHERE telegram_usuario = ? AND id != ?");
        $stmt_check_telegram->bind_param("si", $telegram_usuario, $user_id);
        $stmt_check_telegram->execute();
        if ($stmt_check_telegram->get_result()->num_rows > 0) throw new Exception("El usuario de Telegram ya está en uso por otro afiliado.");
        $stmt_check_telegram->close();
    }

    // Validaciones de la nueva contraseña (solo si se escribió algo).
    if (!empty($new_password)) {
        if (strlen($new_password) < 8) throw new Exception("La nueva contraseña debe tener al menos 8 caracteres.");
        if ($new_password !== $confirm_password) throw new Exception("Las contraseñas no coinciden.");
    }

    // Validaciones de los datos bancarios.
    if ($numero_cuenta && !preg_match('/^\d{20}$/', $numero_cuenta)) throw new Exception("El número de cuenta debe tener 20 dígitos.");
    if ($cedula_pagomovil && !preg_match('/^\d+$/', $cedula_pagomovil)) throw new Exception("La cédula solo debe contener números.");
    if ($telefono_pagomovil && !preg_match('/^\d+$/', $telefono_pagomovil)) throw new Exception("El teléfono solo debe contener números.");
    if ($numero_cuenta && (empty($banco_transferencia) || empty($nombre_titular))) throw new Exception("Para la transferencia, faltan el banco o el titular.");
    if ($telefono_pagomovil && (empty($banco_pagomovil) || empty($cedula_pagomovil))) throw new Exception("Para Pago Móvil, faltan el banco o la cédula.");

    // --- PASO 3: GUARDAR EN LA BASE DE DATOS ---
    // Si llegamos aquí, significa que todas las validaciones fueron exitosas.

    // 3.1: Actualizar datos principales del usuario (tabla 'usuarios').
    // Construimos la consulta dinámicamente para incluir la contraseña solo si se cambió.
    $sql_parts = ["nombre_completo = ?", "email = ?", "telegram_usuario = ?"];
    $params = [$nombre_completo, $email, $telegram_usuario];
    $types = "sss";
    if (!empty($new_password)) {
        $sql_parts[] = "password = ?";
        $params[] = password_hash($new_password, PASSWORD_DEFAULT); // ¡Encriptamos la nueva contraseña!
        $types .= "s";
    }
    $params[] = $user_id; // El ID del usuario va al final para el WHERE.
    $types .= "i";
    $sql = "UPDATE usuarios SET " . implode(", ", $sql_parts) . " WHERE id = ?";
    $stmt_update = $conn->prepare($sql);
    $stmt_update->bind_param($types, ...$params); // '...' descompone el array en argumentos individuales.
    if (!$stmt_update->execute()) throw new Exception("Error al actualizar los datos del perfil.");
    $stmt_update->close();

    // 3.2: Actualizar datos bancarios (tabla 'datos_bancarios_asesores').
    // Solo lo hacemos si se envió al menos un dato bancario.
    if ($banco_transferencia || $numero_cuenta || $banco_pagomovil || $telefono_pagomovil) {
        // Encriptamos los datos sensibles ANTES de guardarlos.
        $numero_cuenta_enc = $numero_cuenta ? encrypt_data($numero_cuenta) : null;
        $cedula_pagomovil_enc = $cedula_pagomovil ? encrypt_data($cedula_pagomovil) : null;
        $telefono_pagomovil_enc = $telefono_pagomovil ? encrypt_data($telefono_pagomovil) : null;
        
        // Usamos "INSERT ... ON DUPLICATE KEY UPDATE". Es una forma inteligente de decir:
        // "Intenta insertar esta fila. Si ya existe una fila para este 'id_usuario', actualízala en lugar de fallar".
        $stmt_bank = $conn->prepare("INSERT INTO datos_bancarios_asesores (id_usuario, banco_transferencia, nombre_titular, numero_cuenta, banco_pagomovil, cedula_pagomovil, telefono_pagomovil) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE banco_transferencia = VALUES(banco_transferencia), nombre_titular = VALUES(nombre_titular), numero_cuenta = VALUES(numero_cuenta), banco_pagomovil = VALUES(banco_pagomovil), cedula_pagomovil = VALUES(cedula_pagomovil), telefono_pagomovil = VALUES(telefono_pagomovil)");
        $stmt_bank->bind_param("issssss", $user_id, $banco_transferencia, $nombre_titular, $numero_cuenta_enc, $banco_pagomovil, $cedula_pagomovil_enc, $telefono_pagomovil_enc);
        if (!$stmt_bank->execute()) throw new Exception("Error al guardar los datos bancarios.");
        $stmt_bank->close();
    }
    
    // 3.3: Subir la imagen de perfil (si se seleccionó una nueva).
    // (La lógica de validación, borrado de la foto anterior y guardado
    // está centralizada en includes/functions/uploads.php).
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        guardar_foto_perfil($conn, $user_id, $_FILES['foto_perfil']);
    }

    // --- CONFIRMACIÓN FINAL ---
    // Si hemos llegado hasta aquí sin errores, 'commit()' hace que todos los cambios sean permanentes.
    $conn->commit();
    set_flash('success_message', "¡Tu perfil se ha actualizado correctamente!");
} catch (Exception $e) {
    // --- PLAN DE EMERGENCIA ---
    // Si algo falló en el 'try', saltamos aquí. 'rollback()' deshace todos los cambios.
    $conn->rollback();
    set_flash('error_message', $e->getMessage());
}

// Redirigimos al usuario de vuelta a la página de perfil para que vea el mensaje de éxito o error.
header('Location: ../pages/usuario/editar-perfil.php');
exit;
?>
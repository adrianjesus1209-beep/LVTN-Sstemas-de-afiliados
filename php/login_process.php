<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../includes/bootstrap.php';
// Incluimos la conexión a la base de datos para poder verificar los datos.
require_once 'db_connection.php';

// --- PASO 1: SEGURIDAD ---
// Verificamos que se haya llegado aquí a través del formulario (método POST).
// Si no, redirigimos para evitar que alguien acceda al script directamente.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/auth/login.php");
    exit();
}

// --- PASO 2: RECOGER DATOS ---
// Recogemos el identificador (que puede ser username o email) y la contraseña.
$identifier = trim($_POST['identifier']);
$password = $_POST['password'];
$errors = []; // Preparamos una lista para posibles errores.

// --- PASO 3: VALIDACIONES BÁSICAS ---
// Comprobamos que los campos no estén vacíos.
if (empty($identifier)) $errors[] = "El usuario o correo es obligatorio";
if (empty($password)) $errors[] = "La contraseña es obligatoria";

// Si hay errores, guardamos el mensaje y lo que el usuario escribió, y lo devolvemos al login.
if (!empty($errors)) {
    set_flash('error', implode(". ", $errors) . ".");
    $_SESSION['form_data']['identifier'] = $identifier; // Para no hacerle reescribir.
    header("Location: ../pages/auth/login.php");
    exit();
}

// --- PASO 4: CONSULTAR LA BASE DE DATOS ---
// Preparamos la consulta para buscar al usuario por su nombre de usuario O su email.
// Esto permite que el usuario inicie sesión con cualquiera de los dos datos.
$stmt = $conn->prepare("SELECT id, username, password, estado_cuenta, rol FROM usuarios WHERE username = ? OR email = ?");
$stmt->bind_param("ss", $identifier, $identifier);
$stmt->execute();
$result = $stmt->get_result();

// --- PASO 5: VERIFICAR LOS RESULTADOS ---
// Comprobamos si se encontró exactamente un usuario.
if ($result->num_rows === 1) {
    // Si se encontró, obtenemos sus datos.
    $user = $result->fetch_assoc();

    // Ahora, la parte más importante: verificar la contraseña.
    // 'password_verify' compara la contraseña que el usuario escribió con la encriptada en la BD.
    if (password_verify($password, $user['password'])) {
        // ¡La contraseña es correcta! Ahora vemos qué tipo de cuenta tiene.
        
        if ($user['estado_cuenta'] === 'activo') {
            // Si la cuenta está 'activa', iniciamos sesión.
            session_regenerate_id(true); // Medida de seguridad para prevenir "session fixation".
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_rol'] = $user['rol'];

            // Redirigimos al usuario según su rol.
            if ($user['rol'] === 'admin') {
                header("Location: ../pages/admin/admin_pagos.php"); // Admins al panel de pagos.
            } else {
                header("Location: ../../index.php"); // Usuarios normales a la página de inicio.
            }
            exit();

        } else {
            // Si la cuenta no está 'activa' (ej. 'pendiente_pago'), no lo dejamos entrar.
            // Lo mandamos de nuevo a la página de validación de pago.
            $_SESSION['new_user_id_for_payment'] = $user['id'];
            set_flash('error', "Tu cuenta está pendiente de activación. Completa el pago para acceder.");
            header("Location: ../pages/auth/validar-pago.php");
            exit();
        }
    }
}

// --- PASO 6: MANEJO DE ERRORES DE LOGIN ---
// Si el código llega hasta aquí, significa que:
// 1. El usuario no existe ($result->num_rows no fue 1).
// 2. La contraseña era incorrecta (password_verify devolvió false).
// Por seguridad, mostramos un mensaje genérico sin especificar cuál de los dos fue el error.
set_flash('error', "Usuario/Correo o contraseña incorrectos.");
$_SESSION['form_data']['identifier'] = $identifier; // Le devolvemos lo que escribió.
header("Location: ../pages/auth/login.php");
exit();

// Cerramos las conexiones para liberar recursos (aunque el script termina antes con exit()).
$stmt->close();
$conn->close();
?>
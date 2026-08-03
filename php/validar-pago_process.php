<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../includes/bootstrap.php';
require_once 'db_connection.php';

// --- PASO 1: SEGURIDAD Y VALIDACIÓN INICIAL ---
// Nos aseguramos de que se llegó aquí desde el formulario (POST) y que los datos necesarios existen.
// Si no, es un acceso no autorizado, así que lo mandamos a la página de inicio.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['user_id']) || !isset($_POST['codigo_comprobante'])) {
    header("Location: ../../index.php");
    exit(); // Detenemos todo.
}

// --- PASO 2: RECOGER Y LIMPIAR LOS DATOS ---
// filter_var...FILTER_VALIDATE_INT: Asegura que el user_id sea un número entero. Es una medida de seguridad.
$user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
// trim(...): Limpia espacios en blanco al inicio y al final del código.
$codigo_comprobante = trim($_POST['codigo_comprobante']);


// --- PASO 3: VALIDACIONES DE LOS DATOS ---
// Creamos una lista para guardar los errores que encontremos.
$errors = [];

// Si el user_id no es un número válido, guardamos un error.
if ($user_id === false) $errors[] = "ID de usuario inválido.";

// Verificamos que el código no esté vacío y que tenga exactamente 8 letras o números.
if (empty($codigo_comprobante) || !preg_match('/^[a-zA-Z0-9]{8}$/', $codigo_comprobante)) {
    $errors[] = "El código de comprobante debe tener 8 caracteres alfanuméricos.";
}

// Si encontramos algún error en la lista...
if (!empty($errors)) {
    // Guardamos el mensaje de error en la sesión y lo devolvemos a la página de pago para que lo corrija.
    set_flash('error', implode(" ", $errors));
    header("Location: ../pages/auth/validar-pago.php");
    exit();
}


// =======================================================
//   LÓGICA PRINCIPAL: INSERTAR O ACTUALIZAR
// =======================================================

// 1. Buscamos si ya existe un pago pendiente para este usuario.
// Esto es para saber si es la primera vez que envía un comprobante o si está corrigiendo uno anterior.
$stmt_check = $conn->prepare("SELECT id FROM pagos WHERE id_usuario = ? AND estado = 'pendiente'");
$stmt_check->bind_param("i", $user_id);
$stmt_check->execute();
$result = $stmt_check->get_result();
$existing_payment = $result->fetch_assoc();
$stmt_check->close();

$success = false; // Una variable para saber si la operación final fue exitosa.

if ($existing_payment) {
    // 2. SI YA EXISTE UN PAGO PENDIENTE: Lo actualizamos.
    // Esto permite al usuario corregir un código de comprobante que haya puesto mal.
    $pago_id = $existing_payment['id'];
    $stmt_update = $conn->prepare("UPDATE pagos SET codigo_comprobante = ?, fecha_registro = NOW() WHERE id = ?");
    $stmt_update->bind_param("si", $codigo_comprobante, $pago_id);
    if ($stmt_update->execute()) {
        $success = true; // Marcamos que la operación fue un éxito.
        // Preparamos un mensaje de éxito para mostrarlo en la siguiente página.
        set_flash('success', "¡Comprobante actualizado! Estamos verificando tu pago. Esto puede tardar algunas horas.");
    }
    $stmt_update->close();

} else {
    // 3. SI NO EXISTE: Creamos un nuevo registro de pago.
    // Esta es la acción normal la primera vez que un usuario envía su comprobante.
    $stmt_insert = $conn->prepare("INSERT INTO pagos (id_usuario, codigo_comprobante, estado) VALUES (?, ?, 'pendiente')");
    $stmt_insert->bind_param("is", $user_id, $codigo_comprobante);
    if ($stmt_insert->execute()) {
        $success = true; // Marcamos que la operación fue un éxito.
        set_flash('success', "¡Comprobante enviado! Estamos verificando tu pago. Esto puede tardar algunas horas.");
    }
    $stmt_insert->close();
}


// --- PASO 4: REDIRECCIÓN FINAL ---
// Si la operación de la base de datos (ya sea insertar o actualizar) fue exitosa...
if ($success) {
    // Limpiamos la variable de sesión para que el usuario no pueda volver a la página de "validar-pago"
    // usando el historial del navegador. Es una buena práctica de seguridad y limpieza.
    unset($_SESSION['new_user_id_for_payment']);
    // Lo redirigimos a la página de login con el mensaje de éxito.
    header("Location: ../pages/auth/login.php");
} else {
    // Si algo falló en la base de datos, lo mandamos de vuelta con un error.
    set_flash('error', "Hubo un problema al procesar tu comprobante. Por favor, inténtalo de nuevo.");
    header("Location: ../pages/auth/validar-pago.php");
}

// Cerramos la conexión y terminamos el script.
$conn->close();
exit();
?>
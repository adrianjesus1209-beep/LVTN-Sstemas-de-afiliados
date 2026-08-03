<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../includes/bootstrap.php';
require_once 'db_connection.php';

// --- PASO 1: VERIFICACIÓN DE SEGURIDAD ---
// Nos aseguramos de que solo se pueda acceder a este archivo enviando el formulario (método POST).
// Si alguien intenta entrar escribiendo la URL directamente, lo redirigimos al registro.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/auth/registro.php");
    exit(); // Detenemos el script para que no siga ejecutándose.
}


// --- PASO 2: RECOGER Y LIMPIAR LOS DATOS DEL FORMULARIO ---
// Guardamos los datos enviados en variables.
// 'trim()' quita los espacios en blanco al principio y al final.
// 'strtolower()' convierte el email a minúsculas para evitar duplicados (ej: user@mail.com y User@mail.com).
$username = trim($_POST['username']);
$email = strtolower(trim($_POST['email']));
$password = $_POST['password'];
$password_confirm = $_POST['password_confirm'] ?? '';
$promo_code = trim($_POST['promo_code']);

// Creamos un array (una lista) vacío para ir guardando los errores que encontremos.
$errors = [];


// --- PASO 3: VALIDACIONES DE LOS DATOS ---
// Revisamos cada campo para asegurarnos de que la información es correcta.

// Validaciones básicas: que los campos no estén vacíos.
if (empty($username)) $errors[] = "El nombre de usuario es obligatorio";
if (empty($email)) $errors[] = "El correo electrónico es obligatorio";
if (empty($password)) $errors[] = "La contraseña es obligatoria";
if (empty($password_confirm)) $errors[] = "Debes confirmar la contraseña";

// Validaciones de formato y reglas.
if (!empty($username) && !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
    $errors[] = "Nombre de usuario solo puede contener letras, números y guiones bajos (3-20 caracteres)";
}
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) { // Usamos una validación de email más estándar.
    $errors[] = "El formato del correo electrónico no es válido";
}
if (!empty($password) && strlen($password) < 8) {
    $errors[] = "La contraseña debe tener al menos 8 caracteres";
}
if (!empty($password) && $password !== $password_confirm) {
    $errors[] = "Las contraseñas no coinciden";
}


// --- PASO 4: REVISAR SI EL USUARIO O EMAIL YA EXISTEN EN LA BD ---
// Solo hacemos esta consulta a la base de datos si no hemos encontrado errores hasta ahora.
if (empty($errors)) {
    // Preparamos la consulta para buscar si el usuario o email ya están registrados.
    // Usar "prepare" y "bind_param" es una medida de seguridad contra inyecciones SQL.
    $stmt = $conn->prepare("SELECT id, estado_cuenta, username, email FROM usuarios WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $existing_user = $result->fetch_assoc();
        
        // Caso especial: si el usuario ya existe pero nunca completó el pago.
        if ($existing_user['estado_cuenta'] === 'pendiente_pago') {
            $_SESSION['new_user_id_for_payment'] = $existing_user['id'];
            set_flash('error', "Ya tienes un registro pendiente. Por favor, completa la validación de tu pago aquí.");
            header("Location: ../pages/auth/validar-pago.php");
            exit(); // Lo mandamos directo a la página de pago.
        } else {
            // Si el usuario ya existe y está activo, añadimos el error correspondiente.
            if (strtolower($existing_user['username']) === strtolower($username)) {
                $errors[] = "El nombre de usuario o correo es invalido";
            }
            if (strtolower($existing_user['email']) === strtolower($email)) {
                $errors[] = "El nombre de usuario o correo es invalido";
            }
        }
    }
    $stmt->close();
}


// --- PASO 5: VALIDAR EL CÓDIGO PROMOCIONAL (SI SE INGRESÓ) ---
if (!empty($promo_code) && empty($errors)) {
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE codigo_referido_propio = ?");
    $stmt->bind_param("s", $promo_code);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $errors[] = "El código promocional ingresado no es válido";
    }
    $stmt->close();
}


// --- PASO 6: MANEJAR LOS ERRORES O CONTINUAR ---
// Si después de todas las validaciones la lista de errores ($errors) tiene algo...
if (!empty($errors)) {
    // Juntamos todos los errores en un solo mensaje.
    set_flash('error', implode(". ", $errors) . ".");
    // Guardamos los datos que el usuario ya había escrito para no borrarlos del formulario.
    $_SESSION['form_data'] = $_POST;
    // Redirigimos de vuelta a la página de registro para que corrija los errores.
    header("Location: ../pages/auth/registro.php");
    exit();
}


// --- PASO 7: CREAR EL NUEVO USUARIO (SI TODO ESTÁ BIEN) ---
// Si llegamos aquí, es que no hubo ningún error.

// ¡MUY IMPORTANTE! Encriptamos la contraseña antes de guardarla.
// Nunca se deben guardar contraseñas como texto plano.
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Generamos un código de referido único para este nuevo usuario.
$codigo_referido_propio = strtoupper(substr(bin2hex(random_bytes(8)), 0, 8));

// Preparamos la consulta para insertar los datos del nuevo usuario en la tabla 'usuarios'.
$stmt = $conn->prepare("INSERT INTO usuarios (username, email, password, codigo_referido_propio, codigo_referido_usado) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $username, $email, $hashed_password, $codigo_referido_propio, $promo_code);

// Ejecutamos la inserción y comprobamos si tuvo éxito.
if ($stmt->execute()) {
    // Si se creó correctamente, guardamos un mensaje de éxito.
    set_flash('success', "¡Registro exitoso! Ahora solo falta validar tu pago para activar tu cuenta.");
    // Guardamos el ID del nuevo usuario para usarlo en la página de pago.
    $_SESSION['new_user_id_for_payment'] = $stmt->insert_id; 
    // Lo redirigimos a la página para validar el pago.
    header("Location: ../pages/auth/validar-pago.php");
} else {
    // Si hubo un error inesperado con la base de datos...
    set_flash('error', "Hubo un problema al crear tu cuenta. Inténtalo nuevamente.");
    header("Location: ../pages/auth/registro.php");
}

// Cerramos todo para liberar recursos del servidor.
$stmt->close();
$conn->close();
exit();
?>
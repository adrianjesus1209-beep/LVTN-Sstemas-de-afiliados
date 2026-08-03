<?php
require_once '../includes/bootstrap.php';
// NOTA CLAVE: Le decimos al navegador que la respuesta de este archivo NO es HTML, sino JSON.
header('Content-Type: application/json');

require_once 'db_connection.php';
// Incluimos la función mágica para desencriptar la información sensible (como cuentas bancarias).
require_once 'encryption_helpers.php';

// --- PASO 1: SEGURIDAD Y VALIDACIÓN DE ENTRADA ---
// Si no está logueado, no es admin o no nos enviaron el ID, enviamos un error JSON y salimos.
// (Nota: usamos es_admin() en vez de redirigir porque este endpoint responde JSON.)
if (!es_admin() || !isset($_GET['asesor_id'])) {
    echo json_encode(['error' => 'Acceso no autorizado.']);
    exit();
}

// Limpiamos y validamos el ID de asesor que viene por la URL (GET).
$asesor_id = filter_var($_GET['asesor_id'], FILTER_VALIDATE_INT);
if (!$asesor_id) {
    echo json_encode(['error' => 'ID de asesor inválido.']);
    exit();
}

// La lista completa de bancos vive en config/config.php ($bancos_venezuela).

// --- PASO 2: CONSULTA A LA BASE DE DATOS ---
// Buscamos los datos bancarios en la tabla 'datos_bancarios_asesores' usando el ID del usuario.
$stmt = $conn->prepare("SELECT * FROM datos_bancarios_asesores WHERE id_usuario = ?");
$stmt->bind_param("i", $asesor_id);
$stmt->execute();
$result = $stmt->get_result();

// --- PASO 3: PROCESAR Y DEVOLVER LOS DATOS ---
if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    
    // Desencriptamos los campos sensibles antes de enviarlos.
    $response = [
        // Traducimos el código de banco a su nombre (usando el array).
        'banco_transferencia' => $bancos_venezuela[$data['banco_transferencia']] ?? 'N/A',
        'nombre_titular'      => h($data['nombre_titular']), // h() = htmlspecialchars, por si acaso
        'numero_cuenta'       => decrypt_data($data['numero_cuenta']), // Desencriptamos
        
        // Pago Móvil
        'banco_pagomovil'     => $bancos_venezuela[$data['banco_pagomovil']] ?? 'N/A',
        'cedula_pagomovil'    => decrypt_data($data['cedula_pagomovil']),   // Desencriptamos
        'telefono_pagomovil'  => decrypt_data($data['telefono_pagomovil']) // Desencriptamos
    ];
    
    // Convertimos el array PHP en una cadena JSON y la enviamos.
    echo json_encode($response);
} else {
    // Si no se encontró el registro, devolvemos un mensaje de error en formato JSON.
    echo json_encode(['error' => 'El asesor no ha registrado sus datos de pago.']);
}

$stmt->close();
$conn->close();
?>
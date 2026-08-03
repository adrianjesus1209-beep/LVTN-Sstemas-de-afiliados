<?php
require_once '../includes/bootstrap.php';
require_once 'db_connection.php';

// --- PASO 1: SEGURIDAD ---
// Barrera de seguridad triple: solo admin, debe haber iniciado sesión y debe venir de un formulario POST.
// Esto es CRÍTICO para un script que borra datos.
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/auth/login.php');
    exit();
}

// Para rechazar, solo necesitamos el ID del usuario. Vamos a borrar todo lo relacionado con él.
if (!isset($_POST['user_id'])) {
    set_flash('admin_error', "Error: Faltó el ID de usuario para el rechazo.");
    header("Location: ../pages/admin/admin_pagos.php");
    exit();
}

// Nos aseguramos de que el ID sea un número válido.
$user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
if ($user_id === false) {
    set_flash('admin_error', "Error: El ID de usuario recibido es inválido.");
    header("Location: ../pages/admin/admin_pagos.php");
    exit();
}

// --- PASO 2: ELIMINACIÓN COMPLETA (OPERACIÓN "TODO O NADA") ---
// Iniciamos una transacción. Si CUALQUIER paso de la eliminación falla,
// se deshará TODO, dejando la base de datos como si nada hubiera pasado.
$conn->begin_transaction();

try {
    // La estrategia es eliminar los datos "hijos" antes que los "padres" para evitar errores de base de datos.
    // Orden: comisiones -> pagos -> datos bancarios -> usuario.

    // 1. OBTENER todos los IDs de pago pendientes de este usuario.
    // Un usuario podría haber enviado varios comprobantes, así que nos aseguramos de borrarlos todos.
    $stmt_get_pagos = $conn->prepare("SELECT id FROM pagos WHERE id_usuario = ? AND estado = 'pendiente'");
    $stmt_get_pagos->bind_param("i", $user_id);
    $stmt_get_pagos->execute();
    $result_pagos = $stmt_get_pagos->get_result();
    
    $pago_ids = []; // Creamos una lista para guardar los IDs de los pagos encontrados.
    while($row = $result_pagos->fetch_assoc()){
        $pago_ids[] = $row['id'];
    }
    $stmt_get_pagos->close();

    // Si encontramos pagos pendientes...
    if (!empty($pago_ids)) {
        // 2. ELIMINAR CUALQUIER COMISIÓN ASOCIADA a esos pagos.
        // (Aunque es poco probable que existan, es una buena práctica de limpieza).
        $placeholders = implode(',', array_fill(0, count($pago_ids), '?')); // Crea un string como "?,?,?"
        $types = str_repeat('i', count($pago_ids)); // Crea un string como "ii"
        $stmt_comisiones = $conn->prepare("DELETE FROM comisiones WHERE id_pago IN ($placeholders)");
        $stmt_comisiones->bind_param($types, ...$pago_ids);
        $stmt_comisiones->execute();
        $stmt_comisiones->close();

        // 3. ELIMINAR TODOS los registros de pago pendientes de este usuario.
        $stmt_pagos = $conn->prepare("DELETE FROM pagos WHERE id_usuario = ? AND estado = 'pendiente'");
        $stmt_pagos->bind_param("i", $user_id);
        $stmt_pagos->execute();
        $stmt_pagos->close();
    }
    
    // 4. ELIMINAR DATOS BANCARIOS (si el sistema los guarda en algún punto).
    $stmt_banco = $conn->prepare("DELETE FROM datos_bancarios_asesores WHERE id_usuario = ?");
    $stmt_banco->bind_param("i", $user_id);
    $stmt_banco->execute();
    $stmt_banco->close();
    
    // 5. FINALMENTE, ELIMINAR AL USUARIO.
    // ¡OJO! Incluimos "AND estado_cuenta = 'pendiente_pago'". Esto es un SEGURO DE VIDA.
    // Evita que por error se elimine a un usuario que ya está activo.
    $stmt_usuarios = $conn->prepare("DELETE FROM usuarios WHERE id = ? AND estado_cuenta = 'pendiente_pago'");
    $stmt_usuarios->bind_param("i", $user_id);
    $stmt_usuarios->execute();

    // Si no se borró ninguna fila, significa que el usuario ya no existía o ya estaba activo.
    if ($stmt_usuarios->affected_rows === 0) {
        throw new Exception("No se encontró al usuario pendiente de pago para eliminar (ID: $user_id). Pudo haber sido activado o eliminado por otro admin.");
    }
    $stmt_usuarios->close();
    
    // Si llegamos aquí, todo salió bien. Hacemos los cambios permanentes.
    $conn->commit();

    set_flash('admin_success', "Solicitud declinada. El usuario y todas sus solicitudes de pago pendientes han sido eliminados.");

} catch (Exception $e) {
    // Si algo falló, deshacemos todos los cambios.
    $conn->rollback();
    set_flash('admin_error', "ERROR CRÍTICO al declinar: " . $e->getMessage());
}

// --- PASO 3: REDIRIGIR ---
// Devolvemos al admin a la página de pagos.
header("Location: ../pages/admin/admin_pagos.php");
exit();
?>
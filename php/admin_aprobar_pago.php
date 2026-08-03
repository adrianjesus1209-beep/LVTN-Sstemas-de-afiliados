<?php
require_once '../includes/bootstrap.php';
require_once 'db_connection.php'; // Conexión a la BD
require_once 'commission_logic.php'; // Lógica para calcular comisiones

// --- PASO 1: SEGURIDAD Y VALIDACIÓN INICIAL ---
// Barrera de seguridad para asegurar que solo un admin logueado pueda ejecutar esto.
requiere_admin();

// Verificamos que se llegó desde el formulario con los datos necesarios (ID del pago y del usuario).
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['pago_id'], $_POST['user_id'])) {
    set_flash('admin_error', "Error: Faltaron datos para la aprobación.");
    header("Location: ../pages/admin/admin_pagos.php");
    exit();
}

// Limpiamos los datos recibidos para asegurarnos de que son números enteros.
$pago_id = filter_var($_POST['pago_id'], FILTER_VALIDATE_INT);
$user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);

// Si los datos no son números válidos, detenemos todo.
if ($pago_id === false || $user_id === false) {
    set_flash('admin_error', "Error: Los datos recibidos son inválidos.");
    header("Location: ../pages/admin/admin_pagos.php");
    exit();
}

// --- INICIO DE LA TRANSACCIÓN: OPERACIÓN "TODO O NADA" ---
// Iniciamos una transacción. Esto es como decir: "Voy a hacer varias cosas en la base de datos.
// Si ALGUNA de ellas falla, quiero que anules TODO lo que hice".
// Esto evita que la base de datos quede en un estado inconsistente (ej. usuario activo pero pago pendiente).
$conn->begin_transaction();

try {
    // --- ACCIÓN 1: ACTIVAR LA CUENTA DEL USUARIO ---
    // Cambiamos el estado del usuario de 'pendiente_pago' a 'activo'.
    $stmt1 = $conn->prepare("UPDATE usuarios SET estado_cuenta = 'activo' WHERE id = ? AND estado_cuenta = 'pendiente_pago'");
    $stmt1->bind_param("i", $user_id);
    $stmt1->execute();
    
    // Verificamos si la consulta realmente cambió una fila. Si no cambió ninguna, algo está mal.
    if ($stmt1->affected_rows === 0) {
        // Lanzamos un error. Esto detendrá el 'try' y saltará directamente al 'catch'.
        throw new Exception("No se pudo activar al usuario (ID: $user_id). Pudo ser que ya estuviera activo.");
    }
    $stmt1->close();

    // --- ACCIÓN 2: MARCAR EL PAGO COMO 'APROBADO' ---
    // Actualizamos el registro del pago para reflejar que fue aprobado.
    $admin_id = $_SESSION['user_id']; // Guardamos el ID del admin que hizo la aprobación.
    $stmt2 = $conn->prepare("UPDATE pagos SET estado = 'aprobado', verificado_por = ?, fecha_verificacion = NOW() WHERE id = ? AND estado = 'pendiente'");
    $stmt2->bind_param("ii", $admin_id, $pago_id);
    $stmt2->execute();

    if ($stmt2->affected_rows === 0) {
        throw new Exception("No se pudo actualizar el estado del pago (ID: $pago_id). Pudo ser que ya estuviera aprobado.");
    }
    $stmt2->close();
    
    
    // --- ACCIÓN 3: BUSCAR AL ASESOR (SI EXISTE) Y GENERAR COMISIÓN ---
    
    // Primero, averiguamos si este nuevo usuario usó un código de referido.
    $stmt_find_referral = $conn->prepare("SELECT codigo_referido_usado FROM usuarios WHERE id = ?");
    $stmt_find_referral->bind_param("i", $user_id);
    $stmt_find_referral->execute();
    $referral_code = $stmt_find_referral->get_result()->fetch_assoc()['codigo_referido_usado'];
    $stmt_find_referral->close();
    
    $asesor_id = null; // Preparamos la variable para el ID del asesor.
    
    // Si el usuario SÍ usó un código...
    if (!empty($referral_code)) {
        // ...buscamos a qué asesor le pertenece ese código.
        $stmt_find_asesor = $conn->prepare("SELECT id FROM usuarios WHERE codigo_referido_propio = ?");
        $stmt_find_asesor->bind_param("s", $referral_code);
        $stmt_find_asesor->execute();
        $result_asesor = $stmt_find_asesor->get_result();
        
        if ($result_asesor->num_rows > 0) {
            $asesor_id = $result_asesor->fetch_assoc()['id']; // ¡Encontramos al asesor!
        }
        $stmt_find_asesor->close();
    }

    // --- ACCIÓN 4: CREAR EL REGISTRO DE LA COMISIÓN ---
    // Si logramos encontrar un asesor...
    if ($asesor_id !== null) {
        
        // (Aquí iría la lógica para calcular el monto exacto de la comisión)
        // Por ahora, usamos valores de ejemplo.
        $commission_details = ['amount_per_sale' => 10.00, 'percentage' => 50.00];
        $membership_price_value = 20.00;
        
        // Insertamos un nuevo registro en la tabla 'comisiones'.
        $stmt3 = $conn->prepare(
            "INSERT INTO comisiones (id_pago, id_asesor, id_nuevo_usuario, monto_total, porcentaje_comision, monto_comision, estado) 
             VALUES (?, ?, ?, ?, ?, ?, 'pendiente_pago')"
        );
        $stmt3->bind_param("iiidid", $pago_id, $asesor_id, $user_id, $membership_price_value, $commission_details['percentage'], $commission_details['amount_per_sale']);
        
        if (!$stmt3->execute()) {
            throw new Exception("Error al insertar la comisión: " . $stmt3->error);
        }
        $stmt3->close();

        // Mensaje de éxito específico para cuando se genera una comisión.
        set_flash('admin_success', "¡Éxito! Cuenta activada y comisión de $" . number_format($commission_details['amount_per_sale'], 2) . " generada para el asesor.");
    } else {
        // Mensaje de éxito para cuando el usuario no fue referido.
        set_flash('admin_success', "¡Éxito! La cuenta del usuario ha sido activada (sin referido).");
    }
    
    // --- CONFIRMACIÓN FINAL ---
    // Si llegamos hasta aquí, significa que TODAS las operaciones tuvieron éxito.
    // 'commit()' hace que todos los cambios sean permanentes en la base de datos.
    $conn->commit();

} catch (Exception $e) {
    // --- PLAN DE EMERGENCIA ---
    // Si algo falló en el 'try' (un 'throw new Exception'), el código salta aquí.
    // 'rollback()' deshace TODOS los cambios que se intentaron hacer desde 'begin_transaction'.
    $conn->rollback();
    // Guardamos un mensaje de error detallado para que el admin sepa qué pasó.
    set_flash('admin_error', "ERROR CRÍTICO: " . $e->getMessage());
}

// Finalmente, redirigimos al admin de vuelta al panel de pagos.
header("Location: ../pages/admin/admin_pagos.php");
exit();
?>
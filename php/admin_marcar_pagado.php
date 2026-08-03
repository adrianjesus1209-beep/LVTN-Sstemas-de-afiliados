<?php
require_once '../includes/bootstrap.php';
require_once 'db_connection.php';

// --- PASO 1: SEGURIDAD Y VALIDACIÓN INICIAL ---
// Barrera de seguridad muy estricta: debe ser un admin logueado, usar el método POST y enviar un 'comision_id'.
// Si algo falla, lo sacamos de aquí.
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['comision_id'])) {
    header('Location: ../pages/auth/login.php');
    exit();
}

// Limpiamos el ID de la comisión para asegurarnos de que es un número entero.
$comision_id = filter_var($_POST['comision_id'], FILTER_VALIDATE_INT);
if (!$comision_id) {
    // Si el ID no es válido, lo devolvemos a la página anterior.
    header('Location: ../pages/admin/admin_comisiones.php');
    exit();
}

// --- PASO 2: USAR UNA TRANSACCIÓN PARA AMBAS OPERACIONES ---
// Iniciamos una transacción. Esto significa que las siguientes operaciones
// (actualizar la comisión Y crear la notificación) deben tener éxito juntas. Si una falla, la otra se deshace.
$conn->begin_transaction();

try {
    // 2.1: Obtener los detalles de la comisión ANTES de actualizarla.
    // Necesitamos saber a quién notificar (id_asesor) y el monto (para el mensaje).
    $stmt_get_commission = $conn->prepare("SELECT id_asesor, monto_comision FROM comisiones WHERE id = ?");
    $stmt_get_commission->bind_param("i", $comision_id);
    $stmt_get_commission->execute();
    $commission_data = $stmt_get_commission->get_result()->fetch_assoc();
    
    // Si no encontramos la comisión, es un error. Detenemos todo.
    if (!$commission_data) {
        throw new Exception("No se encontró la comisión con ID $comision_id.");
    }
    // Guardamos los datos que necesitamos en variables.
    $id_asesor_a_notificar = $commission_data['id_asesor'];
    $monto_pagado = $commission_data['monto_comision'];
    $stmt_get_commission->close();

    // 2.2: Actualizar el estado de la comisión a 'pagada'.
    // Esta es la acción principal: marcamos el pago como completado.
    $stmt_update = $conn->prepare("UPDATE comisiones SET estado = 'pagada', fecha_pago = NOW() WHERE id = ?");
    $stmt_update->bind_param("i", $comision_id);
    $stmt_update->execute();

    // Si la consulta no afectó ninguna fila, algo salió mal.
    if ($stmt_update->affected_rows === 0) {
        throw new Exception("No se pudo actualizar el estado de la comisión. Quizás ya estaba pagada.");
    }
    $stmt_update->close();

    // =========================================================
    //    EXTRA: INSERTAR LA NOTIFICACIÓN PARA EL ASESOR
    // =========================================================
    // 2.3: Creamos una notificación para que el asesor sepa que ha recibido su pago.
    // (La lógica de creación de notificaciones está centralizada en includes/functions/notifications.php).
    $mensaje_notificacion = "¡Buenas noticias! Tu comisión de $" . number_format($monto_pagado, 2) . " ha sido pagada.";
    $tipo_notificacion = 'comision_pagada';
    $enlace_notificacion = BASE_URL . '/pages/usuario/editar-perfil.php'; // Un enlace útil para que vea su historial o estadísticas.

    crear_notificacion($conn, $id_asesor_a_notificar, $mensaje_notificacion, $tipo_notificacion, $enlace_notificacion);

    // Si llegamos hasta aquí, todas las operaciones fueron exitosas.
    // 'commit()' hace los cambios permanentes en la base de datos.
    $conn->commit();
    // NOTA: Usamos la clave 'admin_success' para que coincida con los otros archivos de admin.
    set_flash('admin_success', "La comisión ha sido marcada como pagada y se ha notificado al asesor.");

} catch (Exception $e) {
    // Si algo falló en el 'try', saltamos aquí.
    // 'rollback()' deshace todos los cambios que intentamos hacer. La base de datos queda intacta.
    $conn->rollback();
    set_flash('admin_error', "Error al procesar el pago: " . $e->getMessage());
}

// Cerramos la conexión y redirigimos al admin de vuelta a la página de comisiones.
$conn->close();
header('Location: ../pages/admin/admin_comisiones.php');
exit();

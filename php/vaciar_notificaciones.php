<?php
require_once '../includes/bootstrap.php';
// De nuevo, indicamos que la respuesta será en formato JSON.
header('Content-Type: application/json');
require_once 'db_connection.php';

// Preparamos la respuesta por defecto.
$response = ['success' => false];

// Seguridad: Solo usuarios con sesión iniciada y que envíen la petición por el método POST.
// El método POST añade una capa extra de seguridad para acciones que borran datos.
if (es_logueado() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $user_id = $_SESSION['user_id'];

    // La acción principal y destructiva:
    // "Borra TODAS las filas de la tabla de notificaciones que pertenezcan a este usuario".
    $stmt = $conn->prepare("DELETE FROM notificaciones WHERE id_usuario = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        // Si la consulta se ejecuta (incluso si borra 0 filas porque no había notificaciones),
        // consideramos que la operación fue un éxito.
        $response['success'] = true;
    }
    $stmt->close();
}

$conn->close();
// Devolvemos la respuesta en JSON al JavaScript.
echo json_encode($response);
exit();
?>
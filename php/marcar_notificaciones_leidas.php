<?php
require_once '../includes/bootstrap.php';
// Le decimos al JavaScript que le vamos a responder con un JSON, no con una página web.
header('Content-Type: application/json');
require_once 'db_connection.php'; // Para poder hablar con la base de datos.

// Preparamos la respuesta por defecto. Si algo falla, esto es lo que se enviará.
$response = ['success' => false];

// La seguridad es lo primero: nos aseguramos de que haya un usuario con sesión iniciada.
if (es_logueado()) {
    // Obtenemos el ID del usuario actual para saber de quién son las notificaciones.
    $user_id = $_SESSION['user_id'];

    // Esta es la acción principal. Le decimos a la BD:
    // "Para este usuario, cambia el estado de todas las notificaciones no leídas (leida = 0) a leídas (leida = 1)".
    // Es eficiente porque solo actualiza las que lo necesitan.
    $stmt = $conn->prepare("UPDATE notificaciones SET leida = 1 WHERE id_usuario = ? AND leida = 0");
    $stmt->bind_param("i", $user_id);
    
    // Si la consulta se ejecuta correctamente...
    if ($stmt->execute()) {
        // ...cambiamos la respuesta para indicar que todo salió bien.
        $response['success'] = true;
    }
    $stmt->close();
}

// Cerramos la conexión para liberar recursos.
$conn->close();
// Convertimos el array PHP en una cadena JSON y la devolvemos al JavaScript.
echo json_encode($response);
exit();
?>
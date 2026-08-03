<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
// Incluimos la conexión a la base de datos.
require_once '../../php/db_connection.php';

// Barrera de seguridad: solo admins logueados.
requiere_admin();

// --- CONSULTA PARA OBTENER LOS PAGOS PENDIENTES ---
// Esta es la consulta principal de la página. Prepara una lista de todos los pagos que están esperando aprobación.
$stmt = $conn->prepare(
    // Seleccionamos datos de la tabla de pagos (p), de la tabla de usuarios (u), y también del asesor.
    "SELECT p.id, p.id_usuario, p.codigo_comprobante, p.fecha_registro, u.username, u.email, u.codigo_referido_usado, 
    asesor.id AS asesor_id, asesor.username AS asesor_username 
    FROM pagos p 
    JOIN usuarios u ON p.id_usuario = u.id -- Unimos 'pagos' con 'usuarios' para obtener el nombre y email del nuevo usuario.
    LEFT JOIN usuarios AS asesor ON u.codigo_referido_usado = asesor.codigo_referido_propio -- Unimos 'usuarios' consigo misma para encontrar al asesor (si existe).
    -- 'LEFT JOIN' es clave aquí, porque si el nuevo usuario no usó un código, la fila igual aparecerá (con los datos del asesor en NULL).
    WHERE p.estado = 'pendiente' -- Filtramos para mostrar SOLO los que están pendientes.
    ORDER BY p.fecha_registro ASC" // Los más antiguos primero, para atenderlos en orden.
);
$stmt->execute();
$pagos_pendientes = $stmt->get_result(); // Guardamos todos los resultados en una variable para usarlos en el HTML.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Aprobación de Pagos</title>
    <!-- Enlaces a Font Awesome (íconos) y la hoja de estilos del panel de admin -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../css/admin_style.css">
</head>
<body>
<div class="container">
    <?php include '../../includes/_admin_menu.php'; // Incluimos el menú de navegación del admin desde un archivo reutilizable. ?>
    
    <h1>Panel de Aprobación de Pagos</h1>
    <p>Nuevos usuarios que han enviado un comprobante y esperan la activación de su cuenta.</p>

    <?php
    // --- MOSTRAR MENSAJES DE CONFIRMACIÓN ---
    // Si venimos de aprobar/rechazar un pago, aquí se mostrará el mensaje de éxito o error.
    $mensajes_flash = get_all_flashes();
    if (isset($mensajes_flash['admin_success'])) {
        echo '<div class="alert alert-success">' . h($mensajes_flash['admin_success']) . '</div>';
    }
    if (isset($mensajes_flash['admin_error'])) {
        echo '<div class="alert alert-error">' . h($mensajes_flash['admin_error']) . '</div>';
    }
    ?>

    <!-- Comprobamos si la consulta devolvió algún resultado -->
    <?php if ($pagos_pendientes->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Fecha de Envío</th>
                    <th>Nuevo Usuario</th>
                    <th>Email</th>
                    <th>Código Comprobante</th>
                    <th>Asesor (Referido por)</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <!-- Hacemos un bucle para mostrar una fila por cada pago pendiente -->
                <?php while($pago = $pagos_pendientes->fetch_assoc()): ?>
                    <tr>
                        <!-- Usamos htmlspecialchars() por seguridad, para evitar que código malicioso se ejecute en la página -->
                        <td><?php echo h($pago['fecha_registro']); ?></td>
                        <td><?php echo h($pago['username']); ?></td>
                        <td><?php echo h($pago['email']); ?></td>
                        <td><span class="code"><?php echo h($pago['codigo_comprobante']); ?></span></td>
                        <td>
                            <?php if ($pago['asesor_username']): // Si encontramos un asesor... ?>
                                <span class="asesor-info"><?php echo h($pago['asesor_username']); ?></span>
                            <?php else: // Si no... ?>
                                <span class="no-asesor">Sin asesor</span>
                            <?php endif; ?>
                        </td>
                        <td style="display: flex; gap: 10px;">
                            <!-- BOTÓN DE APROBAR -->
                            <form action="../../php/admin_aprobar_pago.php" method="POST" onsubmit="return confirm('¿Confirmas la APROBACIÓN de este pago?');">
                                <!-- Inputs ocultos que envían la información necesaria al script de aprobación -->
                                <input type="hidden" name="pago_id" value="<?php echo $pago['id']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo $pago['id_usuario']; ?>">
                                <input type="hidden" name="asesor_id" value="<?php echo $pago['asesor_id']; ?>">
                                <button type="submit" class="btn btn-approve"><i class="fas fa-check"></i> Aprobar</button>
                            </form>

                            <!-- BOTÓN DE DECLINAR -->
                            <form action="../../php/admin_rechazar_pago.php" method="POST" onsubmit="return confirm('¡ADVERTENCIA!\n\n¿Estás seguro de que quieres DECLINAR este pago?\n\nEsta acción eliminará permanentemente al usuario y su solicitud de pago. No se puede deshacer.');">
                                <input type="hidden" name="pago_id" value="<?php echo $pago['id']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo $pago['id_usuario']; ?>">
                                <button type="submit" class="btn btn-decline"><i class="fas fa-times"></i> Declinar</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <!-- Si no hay filas en la consulta, mostramos un mensaje amigable -->
        <p class="no-data-message">¡Excelente! No hay pagos pendientes de revisión.</p>
    <?php endif; ?>
</div>

<!-- SCRIPT PARA EL MODO OSCURO/CLARO (lógica centralizada en js/admin_theme.js) -->
<script src="../../js/admin_theme.js"></script>
</body>
</html>
<?php 
// Cerramos la consulta y la conexión para liberar recursos del servidor.
$stmt->close(); 
$conn->close(); 
?>
<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php';

// Barrera de seguridad: solo para admins logueados.
// (La lista de bancos vive en config/config.php y los helpers de
// encriptación los usa admin_obtener_datos_pago.php cuando se consultan datos.)
requiere_admin();

// --- CONSULTA PRINCIPAL ---
// Preparamos la consulta para obtener todas las comisiones pendientes de pago.
$stmt = $conn->prepare(
    "SELECT c.*, a.username AS asesor_username, nu.username AS nuevo_usuario_username 
     FROM comisiones c 
     LEFT JOIN usuarios a ON c.id_asesor = a.id          -- Unimos para obtener el nombre del asesor.
     LEFT JOIN usuarios nu ON c.id_nuevo_usuario = nu.id -- Unimos para obtener el nombre del nuevo usuario (la venta).
     WHERE c.estado = 'pendiente_pago'                   -- Solo traemos las que no se han pagado.
     ORDER BY c.fecha_creacion ASC"                      // Las más antiguas primero. 0

);
$stmt->execute();
$resultado_db = $stmt->get_result();
$comisiones_pendientes = []; // Creamos un array para guardar los resultados.
while ($fila = $resultado_db->fetch_assoc()) {
    $comisiones_pendientes[] = $fila; // Llenamos el array con los datos.
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Pagar Comisiones</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../css/admin_style.css">
</head>
<body>
<div class="container">
    <?php include '../../includes/_admin_menu.php'; ?>
    <h1>Panel de Gestión de Comisiones</h1>
    <p>Lista de comisiones pendientes de ser transferidas a los asesores.</p>

    <?php if (count($comisiones_pendientes) > 0): ?>
        <table>
            <!-- ... (El contenido de la tabla es el mismo y está correcto) ... -->
            <thead>
                <tr>
                    <th>Fecha Creación</th>
                    <th>Asesor</th>
                    <th>Venta de (Nuevo Usuario)</th>
                    <th>Monto a Pagar</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($comisiones_pendientes as $comision): ?>
                    <tr>
                        <td><?php echo h($comision['fecha_creacion']); ?></td>
                        <td><?php echo h($comision['asesor_username']); ?></td>
                        <td><?php echo h($comision['nuevo_usuario_username']); ?></td>
                        <td class="monto">$<?php echo number_format($comision['monto_comision'], 2); ?></td>
                        <td>
                            <button type="button" class="btn btn-view" onclick="verDatosPago(<?php echo $comision['id_asesor']; ?>)"><i class="fas fa-eye"></i> Ver Datos</button>
                            <form action="../../php/admin_marcar_pagado.php" method="POST" style="display:inline;" onsubmit="return confirm('¿Confirmas que ya realizaste la transferencia?');">
                                <input type="hidden" name="comision_id" value="<?php echo $comision['id']; ?>">
                                <button type="submit" class="btn btn-paid"><i class="fas fa-hand-holding-usd"></i> Marcar Pagado</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="no-data-message">¡Felicidades! Estás al día con los pagos de comisiones.</p>
    <?php endif; ?>
</div>

<!-- EL MODAL (VENTANA EMERGENTE) -->
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="cerrarModal()">&times;</span>
        <div id="modal-body" class="payment-details"></div>
    </div>
</div>

<script>
    // --- LÓGICA DEL MODAL CON JAVASCRIPT ---
    const modal = document.getElementById('paymentModal');
    const modalBody = document.getElementById('modal-body');

    // Esta función se llama cuando el admin hace clic en "Ver Datos".
    function verDatosPago(asesorId) {
        modal.style.display = "block";
        modalBody.innerHTML = "<h4>Cargando datos del asesor...</h4>";

        // Usamos 'fetch' para pedir los datos al servidor de forma asíncrona
                fetch(`../../php/admin_obtener_datos_pago.php?asesor_id=${asesorId}`)
            .then(response => {
                if (!response.ok) throw new Error('Error de red o del servidor.');
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = `<p style="color:red; font-weight:bold;">${data.error}</p>`;
                } else {
                    let html = '<h3><i class="fas fa-university"></i> Transferencia Bancaria</h3>';
                    if (data.numero_cuenta) {
                        html += `<p><strong>Banco:</strong> ${data.banco_transferencia}</p>`;
                        html += `<p><strong>Titular:</strong> ${data.nombre_titular}</p>`;
                        html += `<p><strong>N° Cuenta:</strong> ${data.numero_cuenta}</p>`;
                    } else {
                        html += '<p><em>El asesor no ha proporcionado datos para transferencia.</em></p>';
                    }
                    
                    html += '<hr><h3><i class="fas fa-mobile-alt"></i> Pago Móvil</h3>';
                    if (data.telefono_pagomovil) {
                        html += `<p><strong>Banco:</strong> ${data.banco_pagomovil}</p>`;
                        html += `<p><strong>Cédula:</strong> ${data.cedula_pagomovil}</p>`;
                        html += `<p><strong>Teléfono:</strong> ${data.telefono_pagomovil}</p>`;
                    } else {
                        html += '<p><em>El asesor no ha proporcionado datos para Pago Móvil.</em></p>';
                    }
                    modalBody.innerHTML = html;
                }
            })
            .catch(error => {
                modalBody.innerHTML = `<p style="color:red; font-weight:bold;">Error crítico al intentar cargar los datos.</p>`;
                console.error('Error en fetch:', error);
            });
    }

    function cerrarModal() {
        modal.style.display = "none";
    }

    // Cierra el modal si el usuario hace clic fuera de él
    window.onclick = function(event) {
        if (event.target == modal) {
            cerrarModal();
        }
    }

    // --- LÓGICA DEL TEMA OSCURO/CLARO ---
    // (centralizada en js/admin_theme.js)
    </script>
    <script src="../../js/admin_theme.js"></script>
</body>
</html>
<?php $conn->close(); ?>
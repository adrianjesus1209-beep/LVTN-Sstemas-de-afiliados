<?php
// Arranque común: sesión, configuración y funciones auxiliares.
require_once '../../includes/bootstrap.php';
require_once '../../php/db_connection.php';

// Barrera de seguridad: solo para admins logueados.
requiere_admin();

// --- LÓGICA DE BÚSQUEDA ---
// Estas variables se inicializan vacías. Solo se llenarán si el admin realiza una búsqueda.
$search_results = [];
$search_term = '';

// Verificamos si se envió el formulario de búsqueda (si la URL tiene '?search_telegram=...').
if (isset($_GET['search_telegram']) && !empty(trim($_GET['search_telegram']))) {
    // Limpiamos el término de búsqueda que escribió el admin.
    $search_term = trim($_GET['search_telegram']);

    // Lógica inteligente: si el admin olvidó poner la '@', el sistema la añade por él.
    // Esto hace la búsqueda más flexible.
    if (substr($search_term, 0, 1) !== '@') {
        $search_param = "%@" . $search_term . "%";
    } else {
        $search_param = "%" . $search_term . "%";
    }

    // Preparamos la consulta para buscar en la columna 'telegram_usuario'.
    // Usamos 'LIKE' con '%' para que encuentre coincidencias parciales.
    $stmt_search = $conn->prepare("SELECT id, username, nombre_completo, email, telegram_usuario, estado_cuenta FROM usuarios WHERE telegram_usuario LIKE ?");
    $stmt_search->bind_param("s", $search_param);
    $stmt_search->execute();
    $result = $stmt_search->get_result();
    
    // Guardamos todos los usuarios encontrados en nuestro array de resultados.
    while ($row = $result->fetch_assoc()) {
        $search_results[] = $row;
    }
    $stmt_search->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Búsqueda de Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../css/admin_style.css">
</head>
<body>
<div class="container">
    <?php include '../../includes/_admin_menu.php'; ?>
    <h1>Herramienta de Búsqueda de Usuarios</h1>
    <p>Utiliza esta herramienta para encontrar y validar usuarios registrados en el sistema.</p>

    <div class="search-section-card">
        <h2><i class="fab fa-telegram-plane"></i> Validar por Telegram</h2>
        <!-- Formulario de búsqueda que se envía a sí mismo usando el método GET -->
        <form action="admin_usuarios.php" method="GET" class="search-form">
            <!-- El 'value' se rellena con la búsqueda anterior para que el admin vea lo que buscó. -->
            <input type="search" name="search_telegram" placeholder="Escribe el usuario de Telegram" value="<?php echo h($search_term); ?>" required>
            <button type="submit" class="btn"><i class="fas fa-search"></i> Buscar</button>
            
            <!-- Botón para limpiar la búsqueda: solo aparece si ya se ha buscado algo. -->
            <?php if (!empty($search_term)): ?>
                <a href="admin_usuarios.php" class="btn btn-secondary">Limpiar</a>
            <?php endif; ?>
        </form>

        <!-- Esta sección de resultados solo se muestra si se ha realizado una búsqueda. -->
        <?php if (isset($_GET['search_telegram'])): ?>
            <div class="search-results">
                <!-- Si el array de resultados tiene algo, mostramos la tabla. -->
                <?php if (!empty($search_results)): ?>
                    <h3>Resultados para "<?php echo h($search_term); ?>"</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Telegram</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Recorremos los resultados y creamos una fila para cada usuario encontrado. -->
                            <?php foreach($search_results as $user): ?>
                                <tr>
                                    <td><?php echo h($user['username']); ?></td>
                                    <td><?php echo h($user['nombre_completo']); ?></td>
                                    <td><?php echo h($user['email']); ?></td>
                                    <td><span class="code"><?php echo h($user['telegram_usuario']); ?></span></td>
                                    <!-- La clase del estado cambia según el valor (ej. 'status-activo') para poder darle colores con CSS. -->
                                    <td><span class="status-<?php echo h($user['estado_cuenta']); ?>"><?php echo ucfirst(htmlspecialchars($user['estado_cuenta'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <!-- Si no se encontraron resultados, mostramos un mensaje amigable. -->
                <?php else: ?>
                    <p class="no-data-message">No se encontraron usuarios con ese nombre de Telegram.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- SCRIPT PARA EL MODO OSCURO/CLARO (lógica centralizada en js/admin_theme.js) -->
<script src="../../js/admin_theme.js"></script>
</body>
</html>
<?php $conn->close(); ?>
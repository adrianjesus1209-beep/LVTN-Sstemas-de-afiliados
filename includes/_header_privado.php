<?php
// NOTA: La sesión ya la inicia el arranque común (includes/bootstrap.php)
// que todas las páginas incluyen ANTES de este header.

// Incluimos la conexión a la base de datos de forma segura.
// El '@' suprime errores si el archivo ya fue incluido antes.
// __DIR__ . '/../' asegura que la ruta siempre sea correcta, sin importar desde dónde se incluya este header.
if (!isset($conn)) {
    @require_once __DIR__ . '/../php/db_connection.php';
}

/*
 * ----------------------------------------------------------------------
 *  LÓGICA PHP PARA ENLACES INTELIGENTES
 * ----------------------------------------------------------------------
 * Esto hace que la navegación sea más fluida.
 */
// Obtenemos el nombre del archivo actual (ej: 'index.php', 'contacto.php').
$paginaActual = basename($_SERVER['PHP_SELF']);
// Si ya estamos en 'index.php', el enlace a una sección es solo '#about-section'.
// Si estamos en otra página, el enlace debe ser 'index.php#about-section' para ir primero a la home.
$urlNosotros = ($paginaActual == 'index.php') ? '#about-section' : BASE_URL . '/index.php#about-section';
$urlOportunidades = ($paginaActual == 'index.php') ? '#opportunities-section' : BASE_URL . '/index.php#opportunities-section';
$urlLvFunciones = ($paginaActual == 'index.php') ? '#lv-funciones' : BASE_URL . '/index.php#lv-funciones';

/*
 * ======================================================================
 *  LÓGICA PARA HEADER PRIVADO (FOTO DE PERFIL Y NOTIFICACIONES)
 * ======================================================================
 * Preparamos todos los datos dinámicos ANTES de imprimir el HTML.
 */
$tiene_foto_personalizada = false;
$ruta_foto_header = '';
$notificaciones = [];
$contador_no_leidas = 0;

// Solo ejecutamos estas consultas si el usuario ha iniciado sesión.
if (es_logueado() && isset($conn)) {
    $user_id_header = $_SESSION['user_id'];
    
    // 1. OBTENER FOTO DE PERFIL
    $stmt_header = $conn->prepare("SELECT foto_perfil FROM usuarios WHERE id = ?");
    $stmt_header->bind_param("i", $user_id_header);
    $stmt_header->execute();
    $foto_perfil_usuario = $stmt_header->get_result()->fetch_assoc()['foto_perfil'] ?? null;
    $stmt_header->close();
    
    // Si el usuario tiene una foto y no es la de por defecto...
    if (!empty($foto_perfil_usuario) && $foto_perfil_usuario !== 'default.png') {
        $tiene_foto_personalizada = true;
        // ...construimos la ruta para usarla en la etiqueta <img>.
        $ruta_foto_header = BASE_URL . '/uploads/perfiles/' . h($foto_perfil_usuario);
    }
    
    // 2. OBTENER NOTIFICACIONES
    // (La lógica de conteo y consulta está centralizada en
    // includes/functions/notifications.php.)
    $contador_no_leidas = contar_notificaciones_no_leidas($conn, $user_id_header);
    $notificaciones = obtener_notificaciones_recientes($conn, $user_id_header, 5);
}
?>

<!-- Estos estilos se colocan aquí porque son específicos para el menú de notificaciones de este header.
     Esto mantiene el archivo CSS principal más limpio. -->
<style>
    .user-actions-container { display: flex; align-items: center; gap: 20px; }
    .notifications-dropdown { position: relative; }
    .notification-bell { font-size: 1.5em; color: #e0e0e0; cursor: pointer; position: relative; padding: 5px; transition: color 0.2s ease; }
    .notification-bell:hover { color: #ffffff; }
    .notification-badge { position: absolute; top: 0; right: 0; width: 10px; height: 10px; background-color: #d42a3e; border-radius: 50%; border: 2px solid #0e0b12; }
    .notifications-content { display: none; position: absolute; right: 0; top: calc(100% + 25px); background-color: #20202a; min-width: 320px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; z-index: 1100; overflow: hidden; }
    .notifications-content.show { display: block; animation: fadeIn 0.3s; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    .notifications-header { display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; font-weight: bold; background-color: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
    .clear-notifications-btn { background: none; border: none; color: #888; cursor: pointer; font-size: 1.1em; transition: color 0.2s; padding: 5px; line-height: 1; }
    .clear-notifications-btn:hover { color: #d42a3e; }
    .notification-item { display: block; padding: 12px 15px; color: #ccc; text-decoration: none; border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: background-color 0.2s; font-size: 0.9em; }
    .notification-item:last-child { border-bottom: none; }
    .notification-item:hover { background-color: rgba(212, 42, 62, 0.2); color: #ffffff; }
    .notification-item small { display: block; color: #888; margin-top: 5px; font-size: 0.8em; }
    .notification-item.unread { background-color: rgba(212, 42, 62, 0.1); }
</style>

<nav>
    <div class="logo"> <a href="<?php echo BASE_URL; ?>/index.php"><img src="<?php echo BASE_URL; ?>/css/img/logo.png" alt="Logo LVTN"></a> </div>

    <ul>
        <!-- Usamos las variables PHP para los enlaces inteligentes -->
        <li><a href="<?php echo $urlNosotros; ?>">NOSOTROS</a></li>
        <li class="dropdown">
            <a href="<?php echo $urlLvFunciones; ?>">LV FUNCIONES ▼</a>
            <ul class="dropdown-content">
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contenido.php">Películas</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contenido.php">Animes</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contenido.php">Cursos</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contenido.php">Libros</a></li>
            </ul>
        </li>
        <li><a href="<?php echo $urlOportunidades; ?>">OPORTUNIDADES</a></li>
        <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contacto.php">CONTACTO</a></li>
    </ul>

    <div class="user-actions-container">
        <!-- MENÚ DE NOTIFICACIONES -->
        <div class="notifications-dropdown">
            <i id="bell-icon" class="fas fa-bell notification-bell">
                <!-- El punto rojo solo aparece si hay notificaciones sin leer -->
                <?php if ($contador_no_leidas > 0): ?>
                    <span class="notification-badge"></span>
                <?php endif; ?>
            </i>
            <div id="notifications-menu" class="notifications-content">
                <div class="notifications-header">
                    <span>Notificaciones</span>
                    <button id="clear-notifications" class="clear-notifications-btn" title="Vaciar notificaciones"><i class="fas fa-trash-alt"></i></button>
                </div>
                <div id="notification-list">
                    <!-- Si el array de notificaciones no está vacío, las mostramos -->
                    <?php if (!empty($notificaciones)): ?>
                        <?php foreach ($notificaciones as $notificacion): ?>
                            <a href="<?php echo h($notificacion['enlace']); ?>" class="notification-item <?php echo $notificacion['leida'] == 0 ? 'unread' : ''; ?>">
                                <?php echo h($notificacion['mensaje']); ?>
                                <small><?php echo date("d/m/Y H:i", strtotime($notificacion['fecha_creacion'])); ?></small>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div id="no-notifications-msg" style="padding: 20px; text-align: center; color: #888;">No tienes notificaciones.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- MENÚ DE PERFIL -->
        <div class="user-profile dropdown">
            <a href="#" class="user-info">
                <!-- Muestra la foto personalizada o un ícono por defecto -->
                <?php if ($tiene_foto_personalizada): ?>
                    <img src="<?php echo $ruta_foto_header; ?>" alt="Perfil" class="header-profile-pic">
                <?php else: ?>
                    <i class="fas fa-user header-default-icon"></i>
                <?php endif; ?>
                <span><?php echo h($_SESSION['username'] ?? 'Usuario'); ?></span> ▼
            </a>
            <ul class="dropdown-content user-dropdown">
                <?php if (es_admin()): ?>
                    <li><a href="<?php echo BASE_URL; ?>/pages/admin/admin_pagos.php"><i class="fas fa-user-shield"></i> Panel Admin</a></li>
                <?php endif; ?>
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/editar-perfil.php"><i class="fas fa-edit"></i> Perfil</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/usuario/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- JavaScript para la interactividad de los menús -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Lógica para el menú de notificaciones ---
    const bellIcon = document.getElementById('bell-icon');
    const notificationsMenu = document.getElementById('notifications-menu');
    const clearNotificationsBtn = document.getElementById('clear-notifications');
    const notificationList = document.getElementById('notification-list');

    if (bellIcon) {
        bellIcon.addEventListener('click', function(event) {
            event.stopPropagation(); // Evita que el clic se propague al 'window'.
            const isShown = notificationsMenu.classList.toggle('show'); // Abre o cierra el menú.
            
            // Si el menú se acaba de abrir y hay un punto rojo...
            if (isShown && document.querySelector('.notification-badge')) {
                // ...hace una llamada "secreta" al servidor para marcar las notificaciones como leídas.
                fetch('<?php echo BASE_URL; ?>/php/marcar_notificaciones_leidas.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Si el servidor confirma, quitamos el punto rojo al instante para el usuario.
                            document.querySelector('.notification-badge').remove();
                        }
                    });
            }
        });
    }

    if (clearNotificationsBtn) {
        clearNotificationsBtn.addEventListener('click', function(event) {
            event.stopPropagation(); 
            if (confirm("¿Estás seguro de que quieres eliminar todas tus notificaciones?")) {
                // Llama al script que vacía las notificaciones en la base de datos.
                fetch('<?php echo BASE_URL; ?>/php/vaciar_notificaciones.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Actualiza la vista al instante, sin recargar la página.
                            notificationList.innerHTML = '<div style="padding: 20px; text-align: center; color: #888;">No tienes notificaciones.</div>';
                        } else {
                            alert('Hubo un error al vaciar las notificaciones.');
                        }
                    });
            }
        });
    }

    // Cierra el menú de notificaciones si se hace clic en cualquier otro lugar de la página.
    window.addEventListener('click', function(event) {
        if (notificationsMenu && !notificationsMenu.contains(event.target) && !bellIcon.contains(event.target)) {
            notificationsMenu.classList.remove('show');
        }
    });
});
</script>
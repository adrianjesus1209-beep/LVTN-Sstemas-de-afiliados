<?php
// Obtenemos el nombre del archivo actual (ej: 'admin_pagos.php')
// para poder resaltar el enlace correspondiente en el menú.
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-nav">
    <div class="admin-nav-links">
        
        <!-- Botón para volver a la página principal del sitio web -->
        <a href="<?php echo BASE_URL; ?>/index.php" style="background-color: #00bcd4; color: #fff; margin-right: 15px;">
            <i class="fas fa-home"></i> Home del Sitio
        </a>
        
        <!-- Enlaces a las diferentes secciones del panel de admin -->
        <!-- La clase 'active' se añade dinámicamente si el nombre del archivo coincide con la página actual.
             Esto permite darle un estilo diferente (ej. un fondo más claro) al botón de la página en la que estamos. -->
        <a href="admin_pagos.php" class="<?php if ($current_page == 'admin_pagos.php') echo 'active'; ?>">
            <i class="fas fa-tachometer-alt"></i> Aprobar Pagos
        </a> 
        
        <a href="admin_comisiones.php" class="<?php if ($current_page == 'admin_comisiones.php') echo 'active'; ?>">
            <i class="fas fa-hand-holding-usd"></i> Pagar Comisiones
        </a>
        <a href="admin_usuarios.php" class="<?php if ($current_page == 'admin_usuarios.php') echo 'active'; ?>">
            <i class="fas fa-search"></i> Buscar Usuarios
        </a>
    </div>

    <div class="admin-nav-user">
        <!-- Información del admin logueado y enlace a su perfil -->
        <a href="<?php echo BASE_URL; ?>/pages/usuario/editar-perfil.php" class="user-info-link" title="Ver mi perfil de usuario">
            <i class="fas fa-user-shield"></i>
            PERFIL: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
        </a>
        
        <!-- ========================================================== -->
        <!--        BOTÓN PARA CAMBIAR ENTRE TEMA CLARO Y OSCURO        -->
        <!-- ========================================================== -->
        <!-- Este botón no hace nada por sí solo. El JavaScript en las páginas
             de admin (como admin_pagos.php) es el que lo busca por su 'id' y le da la funcionalidad. -->
        <button id="theme-toggle" class="theme-btn" title="Cambiar tema">
            <i class="fas fa-moon"></i> <!-- El ícono cambiará entre luna y sol con JavaScript -->
        </button>
        <!-- ========================================================== -->
        
        <!-- Enlace para cerrar la sesión -->
        <a href="<?php echo BASE_URL; ?>/pages/usuario/logout.php" class="logout-link" title="Cerrar la sesión de forma segura">
            <i class="fas fa-sign-out-alt"></i>
            Cerrar Sesión
        </a>
    </div>
</nav>
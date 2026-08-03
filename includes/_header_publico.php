<?php
/*
 * =================================================================
 *  SECCIÓN 1: LÓGICA PHP PARA CREAR ENLACES INTELIGENTES
 * =================================================================
 * Este bloque de PHP se encarga de que los enlaces del menú
 * funcionen de la manera más fluida posible para el usuario.
 */

// 1. Obtenemos el nombre del archivo de la página actual (ej: 'index.php', 'login.php').
//    Esto nos permite saber en qué página estamos.
$paginaActual = basename($_SERVER['PHP_SELF']);

// 2. Creamos las URLs dinámicas para cada enlace del menú.
//    La lógica es simple:
//    - Si ya estamos en la página de inicio (index.php), el enlace solo necesita ser un ancla
//      para hacer scroll suave hacia la sección (ej: '#about-section').
//    - Si estamos en OTRA página (como login.php), el enlace debe ser 'index.php#about-section'
//      para que primero nos lleve a la página de inicio y luego haga scroll a la sección.
$urlNosotros = ($paginaActual == 'index.php') ? '#about-section' : BASE_URL . '/index.php#about-section';
$urlOportunidades = ($paginaActual == 'index.php') ? '#opportunities-section' : BASE_URL . '/index.php#opportunities-section';
$urlLvFunciones = ($paginaActual == 'index.php') ? '#lv-funciones' : BASE_URL . '/index.php#lv-funciones';
?>

<!-- ================================================================= -->
<!--  SECCIÓN 2: ESTRUCTURA HTML DE LA BARRA DE NAVEGACIÓN             -->
<!-- ================================================================= -->
<!-- Este archivo solo contiene la etiqueta <nav>, que es el contenido de la navegación.
Se incluye dentro de una etiqueta <header> en la página principal (ej. index.php).
Esto es una buena práctica para mantener el código modular y reutilizable. -->
<nav>
    <!-- El logo que siempre apunta a la página de inicio -->
    <div class="logo">
        <a href="<?php echo BASE_URL; ?>/index.php">
            <img src="<?php echo BASE_URL; ?>/css/img/logo.png" alt="Logo LVTN">
        </a>
    </div>

    <!-- La lista principal de enlaces de navegación -->
    <ul>
        <!-- ENLACE INTELIGENTE: Usa la URL dinámica que creamos en PHP -->
        <li><a href="<?php echo $urlNosotros; ?>">NOSOTROS</a></li>
        
        <!-- Menú desplegable -->
        <li class="dropdown">
            <!-- ENLACE INTELIGENTE: También usa la URL dinámica -->
            <a href="<?php echo $urlLvFunciones; ?>">LV FUNCIONES ▼</a>
            <ul class="dropdown-content">
                <!-- NOTA: Estos enlaces apuntan a 'login.php'. Es una estrategia para
                    proteger el contenido y animar a los visitantes a iniciar sesión
                    o registrarse antes de poder ver las películas, animes, etc. -->
                <li><a href="<?php echo BASE_URL; ?>/pages/auth/login.php">Películas</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/auth/login.php">Animes</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/auth/login.php">Cursos</a></li>
                <li><a href="<?php echo BASE_URL; ?>/pages/auth/login.php">Libros</a></li>
            </ul>
        </li>

        <!-- ENLACE INTELIGENTE: Usa la URL dinámica -->
        <li><a href="<?php echo $urlOportunidades; ?>">OPORTUNIDADES</a></li>
        <li><a href="<?php echo BASE_URL; ?>/pages/usuario/contacto.php">CONTACTO</a></li>
    </ul>

    <!-- BOTONES DE ACCIÓN PARA VISITANTES NO REGISTRADOS -->
    <!-- Esta es la característica principal del header "público":
        Muestra botones claros para iniciar sesión o registrarse. -->
    <div class="auth-buttons">
        <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-login">INICIAR SESION</a>
        <a href="<?php echo BASE_URL; ?>/pages/auth/registro.php" class="btn btn-register">REGISTRO</a>
    </div>
</nav>
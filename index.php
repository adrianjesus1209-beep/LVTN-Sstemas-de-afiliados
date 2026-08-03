<?php
/*
 * -----------------------------------------------------------------
 *  PASO 1: PREPARACIÓN ANTES DE MOSTRAR LA PÁGINA
 * -----------------------------------------------------------------
 */
require_once 'includes/bootstrap.php';
require_once 'php/db_connection.php';
$usuario_logueado = es_logueado();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LVTN</title>

    <!-- Enlaces a fuentes de letra y estilos -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Nunito:wght@400;700&display=swap" rel="stylesheet"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Hoja de estilos principal -->
    <link rel="stylesheet" href="css/style.css">

    <!-- LIBRERÍAS PARA EL CARRUSEL (SWIPER.JS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- SCRIPT DE THREE.JS (REQUERIDO) -->
    <script async src="https://unpkg.com/es-module-shims@1.6.3/dist/es-module-shims.js"></script>
    <script type="importmap">
    {
        "imports": {
        "three": "https://unpkg.com/three@0.157.0/build/three.module.js",
        "three/addons/": "https://unpkg.com/three@0.157.0/examples/jsm/"
        }
    }
    </script>

    <!-- =================================================== -->
    <!--          ESTILOS DEL LOADER Y CORRECCIONES          -->
    <!-- =================================================== -->
    <style>
        :root { --accent-primary: #ff1b4b; --loader-bg: #000000ff; --glow-primary: 0 0 25px rgba(255, 27, 75, .8); }
        body { background-color: #000; }
        body.loading { overflow: hidden; }
        #sanguine-loader-container { position: fixed; inset: 0; z-index: 9999; background: var(--loader-bg); transition: opacity 1.5s ease; }
        #sanguine-loader-container.hidden { opacity: 0; pointer-events: none; }
        #bg-canvas { position: fixed; top: 0; left: 0; outline: none; z-index: 1; }
        .overlay-ui { position: fixed; inset: 0; z-index: 2; display: grid; place-items: center; font-family: 'Orbitron', sans-serif; text-transform: uppercase; letter-spacing: 0.2em; color: var(--accent-primary); text-shadow: var(--glow-primary); }
        .loader-content { display: flex; flex-direction: column; align-items: center; gap: 2rem; text-align: center; opacity: 0; transform: translateY(20px); animation: ui-fade-in 1.5s 1s forwards; }
        @keyframes ui-fade-in { to { opacity: 1; transform: translateY(0); } }
        .loader-content .logo { max-width: 100px; opacity: 0.8; filter: drop-shadow(0 0 15px var(--accent-primary)); }
        .status-text { font-size: clamp(1rem, 5vw, 1.8rem); }
        .progress-bar-container { width: min(300px, 70vw); height: 4px; background: rgba(255, 27, 75, 0.1); }
        .progress-bar { width: 0%; height: 100%; background: var(--accent-primary); box-shadow: var(--glow-primary); transition: width 0.2s linear; }
        .info-text { font-family: 'Roboto Mono', monospace; font-size: 0.8rem; letter-spacing: 0.1em; max-width: 400px; color: rgba(240, 240, 245, 0.7); text-transform: none; }
        #page-wrapper { opacity: 0; transition: opacity 1.5s ease-in-out; }
        #page-wrapper.visible { opacity: 1; }

        /* MODIFICACIÓN: REFLEJO DEL CARRUSEL MÁS DIFUMINADO */
        .swiper-slide-shadow {
            background-image: linear-gradient(to top, rgba(0, 0, 0, 0.5) 0%, rgba(0, 0, 0, 0) 75%) !important;
        }
    </style>
</head>
<body class="loading">

    <!-- =================================================== -->
    <!--                  PANTALLA DE CARGA                  -->
    <!-- =================================================== -->
    <div id="sanguine-loader-container">
        <canvas id="bg-canvas"></canvas>
        <div class="overlay-ui">
            <div class="loader-content">
                <img src="css/img/logo.png" alt="Logo LVTN" class="logo" />
                <h1 class="status-text" id="statusText">IGNICIÓN</h1>
                <div class="progress-bar-container">
                    <div class="progress-bar" id="progressBar"></div>
                </div>
                <p class="info-text" id="infoText">Iniciando secuencia...</p>
            </div>
        </div>
    </div>

    <!-- =================================================== -->
    <!--               SCRIPT DE LA PANTALLA DE CARGA        -->
    <!-- =================================================== -->
    <script type="module">
        import * as THREE from 'three';
        class SanguineScene { constructor() { this.canvas = document.querySelector('#bg-canvas'); this.mouse = new THREE.Vector2(); this.targetRotation = new THREE.Vector2(); this.progress = 0; this.clock = new THREE.Clock(); this.primaryColor = 0xff1b4b; this.init(); this.createArtifact(); this.createParticles(); this.bindEvents(); this.animate(); } init() { this.scene = new THREE.Scene(); this.camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000); this.camera.position.z = 5; this.renderer = new THREE.WebGLRenderer({ canvas: this.canvas, antialias: true, alpha: true }); this.renderer.setSize(window.innerWidth, window.innerHeight); this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2)); } createArtifact() { const geometry = new THREE.IcosahedronGeometry(1.5, 0); const material = new THREE.MeshStandardMaterial({ color: this.primaryColor, emissive: this.primaryColor, emissiveIntensity: 1.5, metalness: 0.9, roughness: 0.1, wireframe: true, }); this.artifact = new THREE.Mesh(geometry, material); this.scene.add(this.artifact); } createParticles() { const particlesGeometry = new THREE.BufferGeometry(); const count = 5000; const positions = new Float32Array(count * 3); for(let i = 0; i < count * 3; i++) { positions[i] = (Math.random() - 0.5) * 20; } particlesGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3)); const particlesMaterial = new THREE.PointsMaterial({ size: 0.02, sizeAttenuation: true, color: this.primaryColor, transparent: true, opacity: 0.3, }); this.particles = new THREE.Points(particlesGeometry, particlesMaterial); this.scene.add(this.particles); } bindEvents() { window.addEventListener('resize', this.onWindowResize.bind(this)); window.addEventListener('mousemove', this.onMouseMove.bind(this)); } onWindowResize() { this.camera.aspect = window.innerWidth / window.innerHeight; this.camera.updateProjectionMatrix(); this.renderer.setSize(window.innerWidth, window.innerHeight); } onMouseMove(event) { this.mouse.x = (event.clientX / window.innerWidth) * 2 - 1; this.mouse.y = -(event.clientY / window.innerHeight) * 2 + 1; } updateProgress(newProgress) { this.progress = newProgress; } animate() { requestAnimationFrame(this.animate.bind(this)); const elapsedTime = this.clock.getElapsedTime(); this.targetRotation.y = this.mouse.x * 0.5; this.targetRotation.x = this.mouse.y * 0.5; this.artifact.rotation.y += (this.targetRotation.y - this.artifact.rotation.y) * 0.05; this.artifact.rotation.x += (this.targetRotation.x - this.artifact.rotation.x) * 0.05; const scale = 1 + this.progress / 300; this.artifact.scale.set(scale, scale, scale); this.artifact.rotation.z = elapsedTime * 0.2; this.artifact.material.emissiveIntensity = Math.sin(elapsedTime * 3) * 0.5 + 1.5; this.particles.rotation.y = elapsedTime * 0.02; this.renderer.render(this.scene, this.camera); } }
        class UILogic { 
            constructor(scene) { 
                this.scene = scene; 
                this.config = { 
                    loadTime: 2500,
                    statusMessages: [ { time: 15, status: 'INICIANDO', info: 'Cargando la experiencia.' }, { time: 40, status: 'CONSTRUYENDO', info: 'Ensamblando la estructura visual.' }, { time: 75, status: 'OPTIMIZANDO', info: 'Asegurando la mejor visualización.' }, { time: 90, status: 'BIENVENIDO', info: 'Explora nuestro espacio.' } ] 
                }; 
                this.elements = { loaderContainer: document.getElementById('sanguine-loader-container'), pageWrapper: document.getElementById('page-wrapper'), statusText: document.getElementById('statusText'), infoText: document.getElementById('infoText'), progressBar: document.getElementById('progressBar'), }; 
            } 
            start() { let startTime = Date.now(); const update = () => { const elapsedTime = Date.now() - startTime; let progress = (elapsedTime / this.config.loadTime) * 100; if (progress >= 100) { progress = 100; this.scene.updateProgress(progress); this.elements.progressBar.style.width = '100%'; this.complete(); return; } this.scene.updateProgress(progress); this.elements.progressBar.style.width = `${progress}%`; const currentMessage = this.config.statusMessages.filter(m => m.time <= progress).pop(); if (currentMessage && this.elements.statusText.innerText !== currentMessage.status) { this.elements.statusText.innerText = currentMessage.status; this.elements.infoText.innerText = currentMessage.info; } requestAnimationFrame(update); }; requestAnimationFrame(update); } 
            complete() { setTimeout(() => { this.elements.loaderContainer.classList.add('hidden'); document.body.classList.remove('loading'); this.elements.pageWrapper.classList.add('visible'); }, 800); } 
        }
        
        const sanguineScene = new SanguineScene(); 
        const uiLogic = new UILogic(sanguineScene); 
        
        document.addEventListener('DOMContentLoaded', () => {
            if (sessionStorage.getItem('loaderPlayed')) {
                const loaderContainer = document.getElementById('sanguine-loader-container');
                const pageWrapper = document.getElementById('page-wrapper');
                loaderContainer.style.display = 'none';
                pageWrapper.classList.add('visible');
                document.body.classList.remove('loading');
            } else {
                sessionStorage.setItem('loaderPlayed', 'true');
                uiLogic.start();
            }
        });
    </script>

    <!-- =================================================== -->
    <!--           CONTENEDOR PRINCIPAL DE LA PÁGINA         -->
    <!-- =================================================== -->
    <div id="page-wrapper">
        <div class="page-background"></div>
        <div class="page-content">

        <!-- ============================================= -->
        <!--                 BARRA DE NAVEGACIÓN               -->
        <!-- ============================================= -->
        <header>
            <?php
            if ($usuario_logueado) {
                include 'includes/_header_privado.php'; 
            } else {
                include 'includes/_header_publico.php'; 
            }
            ?>
        </header>
        <!-- ============ FIN BARRA DE NAVEGACIÓN ============ -->

        <!-- ============================================= -->
        <!--                 CONTENIDO PRINCIPAL                 -->
        <!-- ============================================= -->
        <main>
            <!-- =========== SECCIÓN DE BIENVENIDA (HERO) =========== -->
            <section id="hero-section" class="hero-section">
                <div class="hero-logo-main"><img src="css/img/logo.png" alt="Logo LVTN Principal"></div>
                <div class="hero-content-block"><div class="quote-box"><h1>"<span class="highlight-letter">L</span>ideramos con propósito, <span class="highlight-letter">V</span>isualizamos el futuro, valoramos el <span class="highlight-letter">T</span>iempo y construimos <span class="highlight-letter">N</span>egocios con excelencia. Así somos en <span class="highlight-letter">L</span>VTN."</h1></div></div>
                <div class="hero-actions">
                    <?php if ($usuario_logueado): ?>
                        <a href="#opportunities-section" class="btn btn-hero-action btn-register">VER OPORTUNIDADES</a>
                        <a href="pages/usuario/editar-perfil.php" class="btn btn-hero-action btn-login">MI PERFIL</a>
                    <?php else: ?>
                        <a href="pages/auth/login.php" class="btn btn-hero-action btn-login">INICIAR SESION</a>
                        <a href="pages/auth/registro.php" class="btn btn-hero-action btn-register">REGISTRO</a>
                    <?php endif; ?>
                </div>
            </section>
            <!-- ===== Fin Sección Hero ===== -->
            
            <!-- =========== SECCIÓN 'CÓMO FUNCIONA' =========== -->
            <section id="about-section" class="about-section">
                <div class="section-title"><h2>¿<span class="letra-roja">C</span>ÓMO FUNCIONA?</h2></div>
                <div class="tabs-container">
                    <div class="tabs-nav">
                        <button class="tab-button active" data-tab="1"><i class="fas fa-users-gear"></i> ¿Cómo se trabaja con LVTN?</button>
                        <button class="tab-button" data-tab="2"><i class="fas fa-box-open"></i> ¿Qué te ofrecemos?</button>
                        <button class="tab-button" data-tab="3"><i class="fas fa-shield-halved"></i> ¿LVTN es una estafa?</button>
                    </div>
                    <div class="tabs-content">
                        <div class="tab-pane active" data-tab="1">
                            <h3>Tu Rol en Nuestro Ecosistema</h3><p>Te unes a nuestro equipo como afiliado para promocionar la plataforma desde la comodidad de tu casa. No te preocupes por la experiencia, ya que te proporcionamos toda la capacitación y los materiales necesarios para que tengas éxito. Además de promocionar nuestro sistema, tendrás la oportunidad de generar una segunda fuente de ingresos como revendedor de los servicios de streaming más populares.</p>
                        </div>
                        <div class="tab-pane" data-tab="2">
                            <h3>Un Paquete de Beneficios Completo</h3><p>Te ofrecemos un atractivo plan de ganancias donde comienzas recibiendo el 60% de comisión por todas tus ventas. Como incentivo a tu buen desempeño, al realizar tus primeras 10 ventas, tu comisión aumentará de forma permanente a un increíble 90%. Adicionalmente, tendrás la oportunidad de generar ingresos extra revendiendo servicios de streaming y contarás con acceso a un área de entrenamiento, libros y capacitaciones para impulsar tu crecimiento personal y profesional.</p>
                        </div>
                        <div class="tab-pane" data-tab="3">
                            <h3>Transparencia y Legitimidad</h3><p>Puedes estar tranquilo, LVTN no es ningún tipo de estafa. Somos una plataforma legítima en la que siempre tendrás acceso a nuestro contenido y servicios. El programa de afiliados es una oportunidad de negocio completamente opcional que ofrecemos a quienes deseen generar ingresos promocionándonos; tú decides si quieres ser solo un usuario de nuestro contenido o también unirte a nuestro equipo de ventas.</p>
                        </div>
                    </div>
                </div>
            </section>
            <!-- ===== Fin Sección 'Cómo Funciona' ===== -->

            <!-- =========== SECCIÓN DE OPORTUNIDADES =========== -->
            <section id="opportunities-section" class="opportunities-section"><div class="section-title"><h2><span class="letra-roja">O</span>PORTUNIDADES</h2></div><div class="opportunity-cards"><div class="opportunity-card"><div class="card-date">2023.08.18</div><div class="card-title">Impulsa tu carrera como asesor</div><a href="javascript:void(0);" class="card-link" data-modal-target="#modal-asesor">ver mas</a></div><div class="opportunity-card"><div class="card-date">2024.07.25</div><div class="card-title">Conviértete en distribuidor de streaming</div><a href="javascript:void(0);" class="card-link" data-modal-target="#modal-streaming">ver mas</a></div><div class="opportunity-card"><div class="card-date">2025.01.04</div><div class="card-title">Oportunidades para administradores</div><a href="javascript:void(0);" class="card-link" data-modal-target="#modal-admin">ver mas</a></div></div></section>
            <!-- ===== Fin Sección de Oportunidades ===== -->
            
            <!-- =========== SECCIÓN DE VIDEO INTRODUCTORIO =========== -->
            <section id="video-intro-section" class="video-intro-section"><div class="video-intro-container"><div class="video-text-content"><h2>¿<span class="letra-roja">Q</span>ué Somos?</h2><p>LVTN es una plataforma integral que te ofrece educación, entretenimiento y la oportunidad de generar ingresos desde la comodidad de tu hogar. Accede a contenido de alto valor, como cursos y libros de desarrollo personal, y aprovecha nuestros servicios de streaming para monetizar tus habilidades. Todo lo que necesitas, en un solo lugar.</p></div><div class="video-embed-wrapper"><div class="responsive-video"><iframe width="560" height="315" src="https://www.youtube.com/embed/DGDNUAFS_ww" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div></div></div></section>
            <!-- ===== Fin Sección de Video ===== -->
        
            <!-- =========== SECCIÓN DE SERVICIOS DE STREAMING =========== -->
            <section id="streaming-services-section" class="streaming-section"><div class="section-title"><h2><span class="letra-roja">S</span>ERVICIOS DE STREAMING</h2></div><div class="services-grid"><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/Netflix.webp" alt="Logo Netflix"></div><p>Servicios de Netflix para toda la familia.</p></div><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/Disney.webp" alt="Logo Disney+"></div><p>Servicios de Disney para toda la familia.</p></div><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/HBO.webp" alt="Logo HBO Max"></div><p>Servicios de Hbo para toda la familia.</p></div><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/PRIME.webp" alt="Logo Prime Video"></div><p>Servicios de Prime para toda la familia.</p></div><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/SPOTIFY.webp" alt="Logo Spotify"></div><p>Servicios de Spotify para toda la familia.</p></div><div class="service-card"><div class="service-logo"><img src="<?= BASE_URL ?>/css/img/STAR.webp" alt="Logo Star+"></div><p>Servicios de Start para toda la familia.</p></div></div></section>
            <!-- ===== Fin Sección Streaming ===== -->
            
            <!-- =========== SECCIÓN DE PELÍCULAS =========== -->
            <section id="movies-section" class="poster-carousel-section">
                <div class="section-title"><h2><span class="letra-roja">P</span>ELÍCULAS DISPONIBLES</h2></div>
                <?php $peliculas_imagenes = []; for ($i = 1; $i <= 35; $i++) { $peliculas_imagenes[] = BASE_URL . "/css/img/Peliculas/pelicula ({$i}).webp"; } ?>
                <div class="swiper movies-swiper"><div class="swiper-wrapper"><?php foreach ($peliculas_imagenes as $imagen): ?><div class="swiper-slide" style="background-image:url('<?= htmlspecialchars($imagen) ?>')"></div><?php endforeach; ?></div></div>
                <div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
            </section>
            <!-- ===== Fin Sección Películas ===== -->
            
            <!-- =========== SECCIÓN DE ANIMES =========== -->
            <section id="animes-section" class="poster-carousel-section">
                <div class="section-title"><h2><span class="letra-roja">A</span>NIMES DISPONIBLES</h2></div>
                <?php $animes_imagenes = []; for ($i = 1; $i <= 35; $i++) { $animes_imagenes[] = BASE_URL . "/css/img/Animes/anime ({$i}).webp"; } ?>
                <div class="swiper animes-swiper"><div class="swiper-wrapper"><?php foreach ($animes_imagenes as $imagen): ?><div class="swiper-slide" style="background-image:url('<?= htmlspecialchars($imagen) ?>')"></div><?php endforeach; ?></div></div>
                <div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
            </section>
            <!-- ===== Fin Sección Animes ===== -->

            <!-- =========== SECCIÓN DE CURSOS =========== -->
            <section id="cursos-section" class="poster-carousel-section">
                <div class="section-title"><h2><span class="letra-roja">C</span>URSOS DISPONIBLES</h2></div>
                <?php $cursos_imagenes = []; for ($i = 1; $i <= 35; $i++) { $cursos_imagenes[] = BASE_URL . "/css/img/Cursos/curso ({$i}).webp"; } ?>
                <div class="swiper cursos-swiper"><div class="swiper-wrapper"><?php foreach ($cursos_imagenes as $imagen): ?><div class="swiper-slide" style="background-image:url('<?= htmlspecialchars($imagen) ?>')"></div><?php endforeach; ?></div></div>
                <div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
            </section>
            <!-- ===== Fin Sección Cursos ===== -->

            <!-- =========== SECCIÓN DE LIBROS =========== -->
            <section id="libros-section" class="poster-carousel-section">
                <div class="section-title"><h2><span class="letra-roja">L</span>IBROS DISPONIBLES</h2></div>
                <?php $libros_imagenes = []; for ($i = 1; $i <= 35; $i++) { $libros_imagenes[] = BASE_URL . "/css/img/Libros/libro ({$i}).webp"; } ?>
                <div class="swiper libros-swiper"><div class="swiper-wrapper"><?php foreach ($libros_imagenes as $imagen): ?><div class="swiper-slide" style="background-image:url('<?= htmlspecialchars($imagen) ?>')"></div><?php endforeach; ?></div></div>
                <div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
            </section>
            <!-- ===== Fin Sección Libros ===== -->

        </main>
        <!-- ============ FIN DEL CONTENIDO PRINCIPAL ============ -->
        
        <!-- ============================================= -->
        <!--                   PIE DE PÁGINA                   -->
        <!-- ============================================= -->
        <footer>
            <?php include 'includes/_footer.php'; ?>
        </footer>
        <!-- ================ FIN PIE DE PÁGINA ================ -->

        <!-- ============================================= -->
        <!--                 VENTANAS MODALES                  -->
        <!-- ============================================= -->
        <div id="modal-asesor" class="modal-overlay"><div class="modal-content"><div class="modal-image-placeholder"><img src="<?= BASE_URL ?>/css/img/OPORTUNIDADES-1.webp" alt="Asesoría de alto impacto"></div><h3>Domina la Asesoría de Alto Impacto</h3><p>Conviértete en un consultor estratégico de élite con nuestro programa integral. Te equiparemos con formación avanzada, una metodología probada y mentoría continua para que transformes negocios, generes resultados de alto valor y maximices tu impacto profesional. Es la oportunidad ideal para profesionales ambiciosos que buscan llevar su carrera al siguiente nivel.</p></div></div>
        <div id="modal-streaming" class="modal-overlay"><div class="modal-content"><div class="modal-image-placeholder"><img src="<?= BASE_URL ?>/css/img/OPORTUNIDADES-3.webp" alt="Distribución de Streaming"></div><h3>Capitaliza la Revolución del Streaming</h3><p>Ingresa al lucrativo mercado del entretenimiento digital con un modelo de negocio listo para operar. Te proporcionamos una plataforma de gestión intuitiva, acceso al catálogo de streaming más demandado y las estrategias de marketing necesarias para que construyas tu propia red de clientes y generes ingresos recurrentes. Es el emprendimiento digital ideal si buscas flexibilidad y alta rentabilidad.</p></div></div>
        <div id="modal-admin" class="modal-overlay"><div class="modal-content"><div class="modal-image-placeholder"><img src="<?= BASE_URL ?>/css/img/OPORTUNidades-2.webp" alt="Liderazgo de operaciones"></div><h3>Lidera Operaciones de Crecimiento Exponencial</h3><p>Asume un rol de liderazgo estratégico y conviértete en el motor que impulsa nuestro crecimiento exponencial. Buscamos a un visionario capaz de diseñar y optimizar procesos, dirigir equipos de alto rendimiento y liderar los proyectos de expansión que definirán nuestro futuro. Esta es una oportunidad única para un líder con la habilidad de ejecutar planes ambiciosos y dejar una marca en la industria.</p></div></div>
        <!-- ============ FIN VENTANAS MODALES ============= -->
        
        <!-- ============================================= -->
        <!--             BLOQUE DE JAVASCRIPT FINAL          -->
        <!-- ============================================= -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {

                // Lógica para las ventanas modales
                const modalTriggers = document.querySelectorAll('[data-modal-target]');
                const modalOverlays = document.querySelectorAll('.modal-overlay');
                modalTriggers.forEach(trigger => {
                    trigger.addEventListener('click', () => {
                        const modal = document.querySelector(trigger.dataset.modalTarget);
                        if (modal) { modal.classList.add('active'); }
                    });
                });
                modalOverlays.forEach(overlay => {
                    overlay.addEventListener('click', (e) => {
                        if (e.target === overlay) {
                           overlay.classList.remove('active');
                        }
                    });
                });

                // Lógica para las pestañas de 'Cómo Funciona'
                const tabButtons = document.querySelectorAll('.tab-button');
                const tabPanes = document.querySelectorAll('.tab-pane');
                tabButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        const targetTab = button.dataset.tab;
                        tabButtons.forEach(btn => btn.classList.remove('active'));
                        tabPanes.forEach(pane => pane.classList.remove('active'));
                        button.classList.add('active');
                        const activePane = document.querySelector(`.tab-pane[data-tab="${targetTab}"]`);
                        if (activePane) {
                            activePane.classList.add('active');
                        }
                    });
                });

                // Lógica para todos los carruseles 3D
                const commonSwiperConfig = { effect: 'coverflow', grabCursor: true, centeredSlides: true, loop: true, slidesPerView: 2, spaceBetween: 20, coverflowEffect: { rotate: 5, stretch: 20, depth: 250, modifier: 1, slideShadows: true, }, breakpoints: { 768: { slidesPerView: 3, spaceBetween: 35 }, 1024: { slidesPerView: 5, spaceBetween: 40 }, }, };
                new Swiper('.movies-swiper', { ...commonSwiperConfig, navigation: { nextEl: '#movies-section .swiper-button-next', prevEl: '#movies-section .swiper-button-prev' } });
                new Swiper('.animes-swiper', { ...commonSwiperConfig, navigation: { nextEl: '#animes-section .swiper-button-next', prevEl: '#animes-section .swiper-button-prev' } });
                new Swiper('.cursos-swiper', { ...commonSwiperConfig, navigation: { nextEl: '#cursos-section .swiper-button-next', prevEl: '#cursos-section .swiper-button-prev' } });
                new Swiper('.libros-swiper', { ...commonSwiperConfig, navigation: { nextEl: '#libros-section .swiper-button-next', prevEl: '#libros-section .swiper-button-prev' } });

            });

            
        </script>

        </div> <!-- Fin de .page-content -->
    </div> <!-- Fin de #page-wrapper -->

    <!-- ============================================= -->
    <!--     BLOQUEADOR DE INSPECCIÓN DE CÓDIGO (DISUASIVO) -->
    <!-- ============================================= -->
    <script>
        // ADVERTENCIA: Esto no es una medida de seguridad real y es fácilmente evitable.
        // Su único propósito es disuadir a usuarios no técnicos.

        // Deshabilitar el menú contextual (clic derecho)
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });

        // Deshabilitar atajos de teclado para herramientas de desarrollador
        document.addEventListener('keydown', function(e) {
            // F12
            if (e.keyCode == 123) {
                e.preventDefault();
            }
            // Ctrl+Shift+I
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'I'.charCodeAt(0)) {
                e.preventDefault();
            }
            // Ctrl+Shift+C
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'C'.charCodeAt(0)) {
                e.preventDefault();
            }
            // Ctrl+Shift+J
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'J'.charCodeAt(0)) {
                e.preventDefault();
            }
            // Ctrl+U
            if (e.ctrlKey && e.keyCode == 'U'.charCodeAt(0)) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
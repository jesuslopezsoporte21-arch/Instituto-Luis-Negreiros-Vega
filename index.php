<?php
// Incluir la conexión
include 'conexion/bd.php';

// Consulta para obtener configuración del sitio
$sql_config = "SELECT * FROM configuracion LIMIT 1";
$result_config = $conex->query($sql_config);
$config = $result_config->fetch_assoc();

// Traer solo los cursos activos
$sql_cursos = "SELECT c.*, 
               GROUP_CONCAT(CONCAT(u.nombre, ' ', u.apellido) SEPARATOR ', ') as profesores
               FROM cursos c
               LEFT JOIN profesor_curso pc ON c.id_curso = pc.id_curso
               LEFT JOIN usuarios u ON pc.id_usuario = u.id_usuario
               WHERE c.estado='Activo'
               GROUP BY c.id_curso";
$result_cursos = $conex->query($sql_cursos);

// Traer docentes activos
$sql_docentes = "SELECT u.* 
                FROM usuarios u 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre = 'Docente' AND u.estado='Activo'";
$result_docentes = $conex->query($sql_docentes);

// Procesar formulario de contacto
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['contacto'])) {
    $nombre = $conex->real_escape_string($_POST['nombre']);
    $correo = $conex->real_escape_string($_POST['correo']);
    $asunto = $conex->real_escape_string($_POST['asunto']);
    $mensaje = $conex->real_escape_string($_POST['mensaje']);
    
    $sql_insert = "INSERT INTO mensajes (nombre, correousuario, asunto, mensaje) 
                   VALUES ('$nombre', '$correo', '$asunto', '$mensaje')";
    
    if ($conex->query($sql_insert)) {
        $mensaje_exito = "¡Mensaje enviado correctamente! Te contactaremos pronto.";
    } else {
        $mensaje_error = "Error al enviar el mensaje. Por favor, intenta nuevamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="<?= $config['nombre'] ?? 'Escuela' ?> - Plataforma educativa">
    <meta name="author" content="">
    
    <title><?= $config['nombre'] ?? 'Escuela' ?></title>
    
    <!-- Bootstrap core CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    
    <!-- Owl Carousel -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css">
    
    <style>
        :root {
            --primary-color: #4e54c8;
            --secondary-color: #6beb4bff;
            --accent-color: #239614ff;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
                    --green-light: #6CC24A;
                      --green-dark: #5BA83F;
        --blue-main: #2E3192;
        --blue-dark: #1C1F75;
        --white: #ffffff;
--secondary-color: var(--green-light);
  --accent-color: var(--green-dark);
        }
        
          body {
        font-family: 'Montserrat', sans-serif;
        overflow-x: hidden;
        color: #333;
        background: #f4f6fa;
    }
        .teacher-img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    border-radius: 10px;
}

         .navbar {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(0,0,0,0.05);
        padding: 15px 0;
        transition: 0.3s ease;
    }

    .navbar-brand {
        font-weight: 800;
        color: var(--accent-color);
        font-size: 1.7rem;
        letter-spacing: .5px;
    }

    .nav-link {
        font-weight: 600;
        color: var(--dark-color) !important;
        transition: all .3s;
    }

    .nav-link:hover {
        color: var(--green-light) !important;
        transform: translateY(-2px);
    }
  /* HERO */
    .hero-section {
        background: linear-gradient(135deg, var(--dark-color), var(--green-light));
        color: white;
        padding: 150px 0 110px;
        position: relative;
        overflow: hidden;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(255,255,255,0.08);
        backdrop-filter: blur(3px);
    }

    .hero-title {
        font-size: 3.3rem;
        font-weight: 800;
        text-shadow: 0 3px 10px rgba(0,0,0,.2);
    }

    .hero-subtitle {
        font-size: 1.4rem;
        opacity: .9;
    }

        
        .btn-primary {
            background: linear-gradient(45deg, var(--accent-color), #19920eff);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(241, 196, 15, 0.4);
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(241, 196, 15, 0.6);
        }
        
        .section-title {
            position: relative;
            margin-bottom: 50px;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
        }
        
        .section-title.center::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }
        
        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .course-card .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        
        .teacher-card {
            text-align: center;
            padding: 20px;
        }
        
        .teacher-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 5px solid #fff;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .feature-box {
            padding: 30px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            height: 100%;
            text-align: center;
        }
        
        .feature-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
       /* ICONOS VERDE CLARO */
    .feature-icon {
        font-size: 2.7rem;
        margin-bottom: 20px;
        color: var(--green-light);
    }

        
        .bg-gradient {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .text-gradient {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }
        
        .contact-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1170&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
        }
        
        .footer {
            background: var(--dark-color);
            color: white;
            padding: 40px 0;
        }
        
        /* Animaciones personalizadas */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        /* Efecto de aparición al hacer scroll */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s;
        }
        
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Chatbot Floating Button */
        .chatbot-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 70px;
        height: 70px;
        background: linear-gradient(45deg, var(--green-light), var(--blue-main));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 25px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.25);
        animation: float 3s ease-in-out infinite;
        cursor: pointer;
        text-decoration: none;
        z-index: 1000;
    }
        
        .chatbot-btn:hover {
            transform: scale(1.1);
            color: white;
            box-shadow: 0 12px 30px rgba(78, 84, 200, 0.6);
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        .chatbot-tooltip {
            position: absolute;
            bottom: 80px;
            right: 0;
            background: white;
            color: var(--dark-color);
            padding: 10px 15px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            font-size: 14px;
            white-space: nowrap;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s;
            pointer-events: none;
        }
        
        .chatbot-btn:hover .chatbot-tooltip {
            opacity: 1;
            transform: translateY(0);
        }
        
        .btn-fut {
            background: linear-gradient(45deg, #27ae60, #2ecc71);
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-fut:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.6);
            color: white;
        }
 
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <em><?= $config['nombre'] ?? 'ESCUELA' ?></em>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#inicio">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#cursos">Cursos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#docentes">Docentes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#nosotros">Nosotros</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contacto">Contacto</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-primary text-white ms-2" href="login.php">Acceso</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-fut text-white ms-2" href="fut.php">Realizar FUT</a>
                    </li>
                    
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section" id="inicio">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <h1 class="hero-title animate__animated animate__fadeInDown">Transformando la educación con pasión y dedicación</h1>
                    <p class="hero-subtitle animate__animated animate__fadeInUp">Descubre nuestros programas educativos diseñados para impulsar tu futuro profesional</p>
                    <a href="#cursos" class="btn btn-primary btn-lg pulse animate__animated animate__fadeInUp">Explorar Cursos</a>
                    <a href="fut.php" class="btn btn-fut btn-lg ms-3 animate__animated animate__fadeInUp">Realizar FUT</a>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <img src="https://images.unsplash.com/photo-1522881193457-37ae97c905bf?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1170&q=80" 
                         alt="Estudiantes" class="img-fluid rounded-3 animate__animated animate__zoomIn">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4 reveal">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h4>Programas Actualizados</h4>
                        <p>Contenido educativo diseñado según las últimas tendencias y demandas del mercado laboral.</p>
                    </div>
                </div>
                <div class="col-md-4 reveal">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h4>Docentes Calificados</h4>
                        <p>Nuestro equipo de profesores cuenta con amplia experiencia académica y profesional.</p>
                    </div>
                </div>
                <div class="col-md-4 reveal">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-laptop-house"></i>
                        </div>
                        <h4>Modalidades Flexibles</h4>
                        <p>Ofrecemos opciones presenciales, virtuales e híbridas para adaptarnos a tus necesidades.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Cursos Section -->
    <section id="cursos" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title center text-center mb-5 reveal">Nuestros Cursos</h2>
            
            <div class="row g-4">
                <?php if ($result_cursos && $result_cursos->num_rows > 0): ?>
                    <?php while($curso = $result_cursos->fetch_assoc()): ?>
                        <div class="col-md-4 reveal">
                            <div class="card course-card">
                                <img src="https://images.unsplash.com/photo-1501504905252-473c47e087f8?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1170&q=80" 
                                     class="card-img-top" alt="<?= htmlspecialchars($curso['nombre']) ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($curso['nombre']) ?></h5>
                                    <p class="card-text"><?= htmlspecialchars($curso['descripcion']) ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-primary">Activo</span>
                                        <a href="#" class="btn btn-sm btn-outline-primary">Ver detalles</a>
                                    </div>
                                    <?php if (!empty($curso['profesores'])): ?>
                                        <div class="mt-3">
                                            <small class="text-muted">Impartido por: <?= htmlspecialchars($curso['profesores']) ?></small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">No hay cursos disponibles en este momento.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Docentes Section -->
    <section id="docentes" class="py-5">
        <div class="container">
            <h2 class="section-title center text-center mb-5 reveal">Nuestros Docentes</h2>
            
            <div class="row g-4">
                <?php if ($result_docentes && $result_docentes->num_rows > 0): ?>
                    <?php while($docente = $result_docentes->fetch_assoc()): ?>
                        <div class="col-md-3 reveal">
                            <div class="card teacher-card">
                                <img src="<?= !empty($docente['foto']) ? 'fotos_usuarios/' . htmlspecialchars($docente['foto']) : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?ixlib=rb-4.0.3&auto=format&fit=crop&w=687&q=80' ?>" 
     alt="<?= htmlspecialchars($docente['nombre'] . ' ' . $docente['apellido']) ?>" 
     class="teacher-img">

                                <h5><?= htmlspecialchars($docente['nombre'] . ' ' . $docente['apellido']) ?></h5>
                                <p class="text-muted">Docente</p>
                                <div class="d-flex justify-content-center">
                                    <a href="#" class="btn btn-sm btn-outline-primary me-2"><i class="fab fa-linkedin"></i></a>
                                    <a href="#" class="btn btn-sm btn-outline-primary"><i class="fas fa-envelope"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">No hay docentes disponibles.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contacto" class="contact-section py-5">
        <div class="container">
            <h2 class="section-title center text-center mb-5 text-white reveal">Contáctanos</h2>
            
            <?php if (isset($mensaje_exito)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $mensaje_exito ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensaje_error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $mensaje_error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row justify-content-center">
                <div class="col-md-8 reveal">
                    <div class="card">
                        <div class="card-body p-5">
                            <form method="POST" action="">
                                <input type="hidden" name="contacto" value="1">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <input type="text" class="form-control" name="nombre" placeholder="Nombre completo" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="email" class="form-control" name="correo" placeholder="Correo electrónico" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <input type="text" class="form-control" name="asunto" placeholder="Asunto" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <textarea class="form-control" name="mensaje" rows="5" placeholder="Mensaje" required></textarea>
                                    </div>
                                    <div class="col-md-12 text-center">
                                        <button type="submit" class="btn btn-primary btn-lg">Enviar Mensaje</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-5">
                <div class="col-md-4 text-center reveal">
                    <div class="text-white mb-4">
                        <i class="fas fa-map-marker-alt fa-2x mb-3"></i>
                        <h5>Dirección</h5>
                        <p><?= $config['direccion'] ?? 'Av. Principal #123' ?></p>
                    </div>
                </div>
                <div class="col-md-4 text-center reveal">
                    <div class="text-white mb-4">
                        <i class="fas fa-phone fa-2x mb-3"></i>
                        <h5>Teléfono</h5>
                        <p><?= $config['telefono'] ?? '+1 234 567 8900' ?></p>
                    </div>
                </div>
                <div class="col-md-4 text-center reveal">
                    <div class="text-white mb-4">
                        <i class="fas fa-envelope fa-2x mb-3"></i>
                        <h5>Email</h5>
                        <p>info<?= isset($config['nombre']) ? '@' . strtolower(str_replace(' ', '', $config['nombre'])) . '.com' : '@escuela.com' ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?= $config['nombre'] ?? 'ESCUELA' ?></h5>
                    <p>Transformando la educación para construir un mejor futuro.</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="social-icons">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <hr class="bg-light">
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="mb-0">&copy; <?= date('Y') ?> <?= $config['nombre'] ?? 'ESCUELA' ?>. Todos los derechos reservados.</p>
                </div>
            </div>
        </div>
        <!-- En la sección del navbar, después del botón FUT -->
<div style="text-align: center;">
  <a class="link-reclamos" href="libro.php">📘 Libro de Reclamaciones</a>
</div>    </footer>

    <!-- Chatbot Floating Button -->
    <a href="chatbot.php" class="chatbot-btn">
        <i class="fas fa-robot"></i>
        <div class="chatbot-tooltip">
            ¿Tienes preguntas? ¡Pregúntame!
        </div>
    </a>
<style>
.link-reclamos {
  display: inline-block;
  color: #ffc107; /* color visible (dorado, puedes cambiarlo) */
  font-weight: 600;
  text-decoration: none;
  font-size: 1.1rem;
  border-bottom: 2px solid #ffc107; /* subrayado visible siempre */
  padding: 4px 8px;
  transition: all 0.3s ease;
}

.link-reclamos:hover {
  color: #fff;
  background-color: #ffc107;
  border-radius: 5px;
  border-bottom: 2px solid transparent;
  transform: scale(1.05);
}
</style>
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
    
    <script>
        // Navbar scroll effect
        $(window).scroll(function() {
            if ($(window).scrollTop() > 50) {
                $('.navbar').addClass('shadow');
            } else {
                $('.navbar').removeClass('shadow');
            }
        });
        
        // Smooth scrolling
        $('a[href^="#"]').on('click', function(e) {
            e.preventDefault();
            var target = this.hash;
            var $target = $(target);
            $('html, body').animate({
                'scrollTop': $target.offset().top - 70
            }, 800, 'swing');
        });
        
        // Scroll reveal animation
        function reveal() {
            var reveals = document.querySelectorAll(".reveal");
            for (var i = 0; i < reveals.length; i++) {
                var windowHeight = window.innerHeight;
                var elementTop = reveals[i].getBoundingClientRect().top;
                var elementVisible = 150;
                
                if (elementTop < windowHeight - elementVisible) {
                    reveals[i].classList.add("active");
                }
            }
        }
        
        window.addEventListener("scroll", reveal);
        reveal(); // Initial call
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Auto-dismiss alerts after 5 seconds
        $(document).ready(function() {
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);
        });
    </script>
</body>
</html>

<?php
// Cerrar conexión
$conex->close();
?>
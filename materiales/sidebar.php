<?php
// Detectar el archivo actual
$pagina = basename($_SERVER['PHP_SELF']);

// Verificar si el usuario está logueado y obtener su rol
require_once("conexion/bd.php");

$rol_usuario = 'Invitado'; // Valor por defecto

if (isset($_SESSION['usuario_id'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $sql = "SELECT r.nombre as rol 
            FROM usuarios u 
            INNER JOIN roles r ON u.id_rol = r.id_rol 
            WHERE u.id_usuario = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $usuario_data = $result->fetch_assoc();
        $rol_usuario = $usuario_data['rol'];
    }
    $stmt->close();
}

// Función para verificar si mostrar un ítem del menú
function mostrarMenuItem($rol, $rolesPermitidos) {
    return in_array($rol, $rolesPermitidos);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú Principal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* === TODO TU CSS SIN CAMBIOS (PARA QUE NO SE DAÑE NADA) === */
:root {
    --verde-logo: #7ccf59;
    --verde-hover: #6ab84d;
    --blanco: #f7f9f9;
    --gris-suave: rgba(255,255,255,0.15);
    --gris-borde: rgba(255,255,255,0.08);
    --texto: #ffffff;
    --fondo-sidebar: #1b1f24;
}

body {
    margin: 0;
    font-family: "Segoe UI", sans-serif;
    background: #eef3f7;
}

.sidebar-menu {
    width: 260px;
    min-height: 100vh;
    background: var(--fondo-sidebar);
    padding: 20px 0;
    border-right: 1px solid var(--gris-borde);
    box-shadow: 4px 0 15px rgba(0,0,0,0.15);
}

.menu-title {
    padding: 10px 25px;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
    color: var(--verde-logo);
    opacity: 0.85;
}

.menu-divider {
    height: 1px;
    margin: 10px 25px;
    background: var(--gris-borde);
}

.sidebar-menu ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

.sidebar-menu ul li {
    margin: 6px 10px;
}

.sidebar-menu ul li a {
    display: flex;
    align-items: center;
    padding: 12px 18px;
    color: var(--texto);
    border-radius: 10px;
    text-decoration: none;
    font-size: 14.5px;
    position: relative;
    background: transparent;
    transition: all 0.25s ease;
}

.sidebar-menu ul li a i {
    font-size: 19px;
    margin-right: 12px;
    color: var(--verde-logo);
    width: 24px;
    text-align: center;
    transition: 0.3s ease;
}

.sidebar-menu ul li a span {
    flex: 1;
    font-weight: 500;
}

.sidebar-menu ul li a:hover {
    background: var(--gris-suave);
    transform: translateX(6px);
}

.sidebar-menu ul li a:hover i {
    color: var(--verde-hover);
    transform: scale(1.1);
}

.sidebar-menu ul li a.active {
    background: var(--verde-logo);
    box-shadow: 0 0 12px rgba(124, 207, 89, 0.45);
    color: #1b1f24;
    font-weight: 600;
}

.sidebar-menu ul li a.active i {
    color: #1b1f24;
}

.sidebar-menu ul li a::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    width: 4px;
    height: 100%;
    background: var(--verde-logo);
    opacity: 0;
    border-radius: 0 4px 4px 0;
    transition: 0.25s ease;
}

.sidebar-menu ul li a:hover::before,
.sidebar-menu ul li a.active::before {
    opacity: 1;
}

/* RESPONSIVE */
@media (max-width: 992px) {
    .sidebar-menu {
        width: 80px;
    }

    .sidebar-menu ul li a span {
        display: none;
    }

    .menu-title,
    .menu-divider {
        display: none;
    }

    .sidebar-menu ul li a {
        justify-content: center;
        padding: 14px;
    }

    .sidebar-menu ul li a i {
        margin: 0;
        font-size: 22px;
    }
}
</style>

</head>

<body>
<div class="sidebar-menu">

    <!-- PRINCIPAL -->
    <div class="menu-title">Principal</div>
    <ul>
        <li><a href="../dashboard.php" class="<?= ($pagina=='dashboard.php')?'active':'' ?>"><i class="fas fa-home"></i> <span>Inicio</span></a></li>

        <?php if (mostrarMenuItem($rol_usuario, ['Administrador'])): ?>
        <li><a href="../estudiante.php" class="<?= ($pagina=='estudiante.php')?'active':'' ?>"><i class="fas fa-user-graduate"></i> <span>Registros</span></a></li>
        <li><a href="../cursos.php" class="<?= ($pagina=='cursos.php')?'active':'' ?>"><i class="fas fa-book-reader"></i> <span>Cursos</span></a></li>
        <li><a href="../profesor_curso.php" class="<?= ($pagina=='profesor_curso.php')?'active':'' ?>"><i class="fas fa-chalkboard-teacher"></i> <span>Profesores</span></a></li>
        <?php endif; ?>
    </ul>


    <!-- ADMINISTRACIÓN -->
    <?php if (mostrarMenuItem($rol_usuario, ['Administrador'])): ?>
    <div class="menu-divider"></div>
    <div class="menu-title">Administración</div>
    <ul>
        <li><a href="../tipodocumento.php" class="<?= ($pagina=='tipodocumento.php')?'active':'' ?>"><i class="fas fa-file-alt"></i> <span>Tipo Documento</span></a></li>
        <li><a href="../genero.php" class="<?= ($pagina=='genero.php')?'active':'' ?>"><i class="fas fa-graduation-cap"></i> <span>Géneros</span></a></li>
        <li><a href="../roles.php" class="<?= ($pagina=='roles.php')?'active':'' ?>"><i class="fas fa-book"></i> <span>Roles</span></a></li>
        <li><a href="../mensajeria.php" class="<?= ($pagina=='mensajeria.php')?'active':'' ?>"><i class="fas fa-envelope-open-text"></i> <span>Mensajeria</span></a></li>
        <li><a href="../futs.php" class="<?= ($pagina=='futs.php')?'active':'' ?>"><i class="fas fa-clipboard-list"></i> <span>FUT</span></a></li>
        <li><a href="../especialidad.php" class="<?= ($pagina=='especialidad.php')?'active':'' ?>"><i class="fas fa-award"></i> <span>Especialidades</span></a></li>
    </ul>
    <?php endif; ?>


    <!-- SEGURIDAD -->
    <?php if (mostrarMenuItem($rol_usuario, ['Seguridad'])): ?>
    <div class="menu-divider"></div>
    <div class="menu-title">Seguridad</div>
    <ul>
        <li><a href="../seguridad.php" class="<?= ($pagina=='seguridad.php')?'active':'' ?>"><i class="fas fa-shield-alt"></i> <span>Seguridad</span></a></li>
    </ul>
    <?php endif; ?>


    <!-- SISTEMA DE TAREAS (DOCENTE Y ESTUDIANTE) -->
    <?php if (mostrarMenuItem($rol_usuario, ['Docente', 'Estudiante'])): ?>
    <div class="menu-divider"></div>
    <div class="menu-title">Sistema de Tareas</div>
    <ul>

        <?php if ($rol_usuario == 'Docente'): ?>
            <li><a href="../tareas.php" class="<?= ($pagina=='tareas.php')?'active':'' ?>"><i class="fas fa-tasks"></i> <span>Mis Tareas</span></a></li>
            <li><a href="../entregas.php" class="<?= ($pagina=='entregas.php')?'active':'' ?>"><i class="fas fa-file-signature"></i> <span>Entregas</span></a></li>
        <?php endif; ?>

        <?php if ($rol_usuario == 'Estudiante'): ?>
            <li><a href="../tareas.php" class="<?= ($pagina=='tareas.php')?'active':'' ?>"><i class="fas fa-book"></i> <span>Tareas</span></a></li>
            <!-- NUEVA OPCIÓN AGREGADA AQUÍ -->
            <li><a href="../notas.php" class="<?= ($pagina=='notas.php')?'active':'' ?>"><i class="fas fa-chart-line"></i> <span>Mis Notas</span></a></li>
        <?php endif; ?>

    </ul>
    <?php endif; ?>


    <!-- MIS TRÁMITES (SOLO ESTUDIANTE) -->
    <?php if (mostrarMenuItem($rol_usuario, ['Estudiante'])): ?>
    <div class="menu-divider"></div>
    <div class="menu-title">Mis Trámites</div>
    <ul>
        <li><a href="../fut.php" class="<?= ($pagina=='fut.php')?'active':'' ?>"><i class="fas fa-file-import"></i> <span>Nuevo FUT</span></a></li>
        <li><a href="../contacto.php" class="<?= ($pagina=='contacto.php')?'active':'' ?>"><i class="fas fa-headset"></i> <span>Soporte</span></a></li>
    </ul>
    <?php endif; ?>


    <!-- CONFIGURACIÓN -->
    <div class="menu-divider"></div>
    <div class="menu-title">Configuración</div>
    <ul>
        <?php if (mostrarMenuItem($rol_usuario, ['Administrador'])): ?>
        <li><a href="../configuracion.php" class="<?= ($pagina=='configuracion.php')?'active':'' ?>"><i class="fas fa-cog"></i> <span>Ajustes</span></a></li>
        <?php endif; ?>

        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a></li>
    </ul>


    <!-- ROL ACTUAL (PIE) -->
    <div class="menu-divider"></div>
    <div style="padding: 15px 20px;">
        <div style="font-size: 11px; color: var(--light); opacity: 0.7; text-align: center;">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($rol_usuario); ?>
        </div>
    </div>

</div>
</body>
</html>
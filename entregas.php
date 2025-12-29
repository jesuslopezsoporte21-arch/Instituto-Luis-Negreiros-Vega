<?php
session_start();
require_once("conexion/bd.php");
// Verificar autenticación y rol de profesor - CORREGIDO
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'Docente') {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['usuario_id']; // CORREGIDO
$id_tarea = isset($_GET['id_tarea']) ? intval($_GET['id_tarea']) : 0;

// Verificar que la tarea pertenezca al profesor
$verificar_tarea = $conex->prepare("
    SELECT t.*, c.nombre as curso_nombre, c.id_curso,
           pc.id_profe_curso, u.nombre as profesor_nombre, u.apellido as profesor_apellido
    FROM tareas t 
    JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso 
    JOIN cursos c ON pc.id_curso = c.id_curso 
    JOIN usuarios u ON pc.id_usuario = u.id_usuario
    WHERE t.id_tarea = ? AND pc.id_usuario = ?
");
$verificar_tarea->bind_param("ii", $id_tarea, $id_usuario);
$verificar_tarea->execute();
$tarea = $verificar_tarea->get_result()->fetch_assoc();

if (!$tarea) {
    header("Location: tareas.php");
    exit();
}

// Obtener total de estudiantes inscritos en el curso
$total_estudiantes = $conex->prepare("
    SELECT COUNT(*) as total 
    FROM estudiante_curso 
    WHERE id_profe_curso = ?
");
$total_estudiantes->bind_param("i", $tarea['id_profe_curso']);
$total_estudiantes->execute();
$total_estudiantes = $total_estudiantes->get_result()->fetch_assoc()['total'];

// Obtener entregas de esta tarea
$entregas = $conex->prepare("
    SELECT e.*, u.nombre, u.apellido, u.correo, u.foto,
           ec.id_estudiante_curso,
           DATEDIFF(?, e.fecha_entrega) as dias_retraso
    FROM entregas_tareas e
    JOIN estudiante_curso ec ON e.id_estudiante_curso = ec.id_estudiante_curso
    JOIN usuarios u ON ec.id_usuario = u.id_usuario
    WHERE e.id_tarea = ?
    ORDER BY e.fecha_entrega DESC
");
$entregas->bind_param("si", $tarea['fecha_limite'], $id_tarea);
$entregas->execute();
$result_entregas = $entregas->get_result();

// Procesar calificación si se envió
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["calificar"])) {
    $id_entrega = intval($_POST["id_entrega"]);
    $nota = !empty($_POST["nota"]) ? floatval($_POST["nota"]) : null;
    $comentario_profesor = $_POST["comentario_profesor"];
    
    // Verificar que la entrega pertenezca a una tarea del profesor
    $verificar_entrega = $conex->prepare("
        SELECT e.id_entrega 
        FROM entregas_tareas e
        JOIN tareas t ON e.id_tarea = t.id_tarea
        JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
        WHERE e.id_entrega = ? AND pc.id_usuario = ?
    ");
    $verificar_entrega->bind_param("ii", $id_entrega, $id_usuario);
    $verificar_entrega->execute();
    
    if ($verificar_entrega->get_result()->num_rows > 0) {
        $stmt = $conex->prepare("UPDATE entregas_tareas SET nota = ?, comentario_profesor = ?, estado = 'Calificado', fecha_calificacion = NOW() WHERE id_entrega = ?");
        $stmt->bind_param("dsi", $nota, $comentario_profesor, $id_entrega);
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Tarea calificada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
        } else {
            $_SESSION['mensaje'] = "Error al calificar la tarea";
            $_SESSION['tipo_mensaje'] = "error";
        }
        $stmt->close();
    } else {
        $_SESSION['mensaje'] = "No tienes permisos para calificar esta entrega";
        $_SESSION['tipo_mensaje'] = "error";
    }
    
    header("Location: entregas.php?id_tarea=" . $id_tarea);
    exit();
}

// Obtener configuración del sistema
$configuracion = [];
$query_config = "SELECT nombre, telefono, direccion, logo FROM configuracion LIMIT 1";
$result_config = $conex->query($query_config);

if ($result_config && $result_config->num_rows > 0) {
    $configuracion = $result_config->fetch_assoc();
} else {
    $configuracion = [
        'nombre' => 'Sistema Colegio',
        'telefono' => '(01) 123-4567',
        'direccion' => 'Av. Principal 123',
        'logo' => 'logos/logo.png'
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entregas de Tarea</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #27ae60;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --danger: #e74c3c;
            --warning: #f39c12;
            --success: #2ecc71;
            --gray: #95a5a6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', Arial, sans-serif;
        }

        body {
            background: #f5f7fa;
            color: #333;
            min-height: 100vh;
        }

        /* ====== HEADER ====== */
        .header {
            position: fixed;
            top: 0;
            left: 260px;
            right: 0;
            height: 70px;
            background: var(--primary);
            color: var(--light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
        }

        /* ====== SIDEBAR ====== */
        .sidebar {
            width: 260px;
            background: linear-gradient(to bottom, #3cb807ff);
            color: white;
            height: 100vh;
            padding: 0;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            z-index: 1001;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
        }

        .school-info {
            padding: 25px 20px;
            text-align: center;
            background: rgba(0,0,0,0.2);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .school-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary);
            margin: 0 auto 15px;
            box-shadow: 0 0 15px rgba(52, 152, 219, 0.3);
        }

        .school-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: white;
        }

        /* ====== CONTENIDO ====== */
        .main-content {
            margin-left: 280px;
            margin-top: 90px;
            padding: 25px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            padding: 25px;
            margin-bottom: 25px;
            animation: fadeIn 0.5s ease;
        }

        h1 {
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 1.8rem;
            position: relative;
            padding-bottom: 10px;
        }

        h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        h2 {
            color: var(--primary);
            margin: 20px 0 15px;
            font-weight: 600;
        }

        /* Botones */
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-primary:hover {
            background: #2ecc71;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--secondary);
            color: white;
        }

        .btn-secondary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }

        .btn-back {
            background: var(--gray);
            color: white;
            margin-bottom: 20px;
        }

        .btn-back:hover {
            background: #7f8c8d;
        }

        /* Información de la tarea */
        .tarea-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid var(--secondary);
        }

        .tarea-titulo {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .tarea-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 5px;
        }

        .meta-value {
            font-weight: 500;
            color: var(--dark);
        }

        /* Estadísticas */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-top: 4px solid var(--secondary);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Tabla de entregas */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: var(--primary);
            color: white;
            font-weight: 500;
            position: sticky;
            top: 0;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--secondary);
        }

        .user-name {
            font-weight: 500;
        }

        .user-email {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* Estados y badges */
        .estado-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }

        .estado-entregado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-calificado {
            background: #d4edda;
            color: #155724;
        }

        .estado-retraso {
            background: #f8d7da;
            color: #721c24;
        }

        .nota {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--accent);
        }

        .sin-nota {
            color: var(--gray);
            font-style: italic;
        }

        /* Modal de calificación */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background: white;
            border-radius: 12px;
            width: 500px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.3rem;
            color: var(--primary);
            font-weight: 600;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }

        .modal-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-input, .form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-input:focus, .form-textarea:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .entrega-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .info-item {
            margin-bottom: 8px;
        }

        .info-label {
            font-weight: 600;
            color: var(--primary);
        }

        .archivo-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: var(--secondary);
            color: white;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .archivo-btn:hover {
            background: #2980b9;
        }

        .comentario-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            border-left: 3px solid var(--secondary);
            margin-top: 10px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .no-entregas {
            text-align: center;
            padding: 40px;
            color: var(--gray);
            font-style: italic;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
            }
            
            .school-info {
                padding: 15px 10px;
            }
            
            .school-logo {
                width: 50px;
                height: 50px;
            }
            
            .school-name {
                display: none;
            }
            
            .header {
                left: 80px;
            }
            
            .main-content {
                margin-left: 100px;
            }
            
            .tarea-meta {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .user-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="school-info">
            <img src="<?php echo $configuracion['logo']; ?>" alt="Logo Colegio" class="school-logo">
            <h2 class="school-name"><?php echo $configuracion['nombre']; ?></h2>
        </div>
        <?php require_once("materiales/sidebar.php"); ?>
    </div>

    <!-- Header -->
    <div class="header">
        <div class="page-title">Entregas de Tarea</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <!-- Botón volver -->
        <a href="tareas.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Volver a Tareas
        </a>

        <!-- Mostrar mensajes -->
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
        <?php endif; ?>

        <div class="card">
            <!-- Información de la tarea -->
            <div class="tarea-info">
                <div class="tarea-titulo"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                <div style="color: var(--gray); margin-bottom: 15px;">
                    Curso: <strong><?php echo htmlspecialchars($tarea['curso_nombre']); ?></strong>
                </div>
                
                <div class="tarea-meta">
                    <div class="meta-item">
                        <span class="meta-label">Fecha de creación</span>
                        <span class="meta-value"><?php echo date('d/m/Y H:i', strtotime($tarea['fecha_creacion'])); ?></span>
                    </div>
                    
                    <?php if ($tarea['fecha_limite']): ?>
                    <div class="meta-item">
                        <span class="meta-label">Fecha límite</span>
                        <span class="meta-value"><?php echo date('d/m/Y H:i', strtotime($tarea['fecha_limite'])); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="meta-item">
                        <span class="meta-label">Estado</span>
                        <span class="meta-value">
                            <span class="estado-badge <?php echo $tarea['estado'] == 'Activa' ? 'estado-calificado' : 'estado-entregado'; ?>">
                                <?php echo $tarea['estado']; ?>
                            </span>
                        </span>
                    </div>
                </div>
                
                <?php if ($tarea['descripcion']): ?>
                <div style="margin-top: 15px;">
                    <div class="meta-label">Descripción:</div>
                    <div style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($tarea['descripcion'])); ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($tarea['archivo_tarea']): ?>
                <div style="margin-top: 15px;">
                    <a href="archivos_tareas/<?php echo $tarea['archivo_tarea']; ?>" class="archivo-btn" target="_blank">
                        <i class="fas fa-download"></i> Descargar Material de la Tarea
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Estadísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_estudiantes; ?></div>
                    <div class="stat-label">Total Estudiantes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $result_entregas->num_rows; ?></div>
                    <div class="stat-label">Entregas Recibidas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_estudiantes - $result_entregas->num_rows; ?></div>
                    <div class="stat-label">Pendientes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $entregas_calificadas = 0;
                        if ($result_entregas->num_rows > 0) {
                            $result_entregas->data_seek(0);
                            while ($entrega = $result_entregas->fetch_assoc()) {
                                if ($entrega['estado'] == 'Calificado') {
                                    $entregas_calificadas++;
                                }
                            }
                            $result_entregas->data_seek(0);
                        }
                        echo $entregas_calificadas;
                        ?>
                    </div>
                    <div class="stat-label">Calificadas</div>
                </div>
            </div>

            <!-- Lista de entregas -->
            <h2>Entregas de Estudiantes</h2>
            
            <?php if ($result_entregas->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Fecha de Entrega</th>
                                <th>Estado</th>
                                <th>Nota</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($entrega = $result_entregas->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <img src="fotos_usuarios/<?php echo $entrega['foto'] ?: 'default.png'; ?>" 
                                                 alt="Foto" class="user-avatar">
                                            <div>
                                                <div class="user-name">
                                                    <?php echo htmlspecialchars($entrega['nombre'] . ' ' . $entrega['apellido']); ?>
                                                </div>
                                                <div class="user-email"><?php echo htmlspecialchars($entrega['correo']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y H:i', strtotime($entrega['fecha_entrega'])); ?>
                                        <?php if ($entrega['dias_retraso'] > 0): ?>
                                            <br><span class="estado-badge estado-retraso">+<?php echo $entrega['dias_retraso']; ?> días</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="estado-badge <?php echo $entrega['estado'] == 'Calificado' ? 'estado-calificado' : 'estado-entregado'; ?>">
                                            <?php echo $entrega['estado']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($entrega['nota'] !== null): ?>
                                            <span class="nota"><?php echo $entrega['nota']; ?></span>
                                        <?php else: ?>
                                            <span class="sin-nota">Sin calificar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-secondary btn-calificar" 
                                                data-id="<?php echo $entrega['id_entrega']; ?>"
                                                data-estudiante="<?php echo htmlspecialchars($entrega['nombre'] . ' ' . $entrega['apellido']); ?>"
                                                data-archivo="<?php echo $entrega['archivo_entrega']; ?>"
                                                data-comentario="<?php echo htmlspecialchars($entrega['comentario_estudiante']); ?>"
                                                data-nota="<?php echo $entrega['nota']; ?>"
                                                data-comentario-profesor="<?php echo htmlspecialchars($entrega['comentario_profesor']); ?>">
                                            <i class="fas fa-edit"></i> Calificar
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-entregas">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; color: #ddd;"></i>
                    <p>No hay entregas para esta tarea todavía.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de Calificación -->
    <div class="modal-overlay" id="modalCalificar">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Calificar Tarea</h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <form method="post" id="formCalificar">
                <input type="hidden" name="calificar" value="1">
                <input type="hidden" name="id_entrega" id="id_entrega_calificar">
                
                <div class="modal-body">
                    <div class="entrega-info">
                        <div class="info-item">
                            <span class="info-label">Estudiante:</span>
                            <span id="estudiante_nombre"></span>
                        </div>
                        <div id="archivo_entrega_container" class="info-item" style="display: none;">
                            <span class="info-label">Archivo entregado:</span>
                            <a href="#" id="archivo_entrega_link" class="archivo-btn" target="_blank">
                                <i class="fas fa-download"></i> Descargar
                            </a>
                        </div>
                        <div id="comentario_estudiante_container" class="info-item" style="display: none;">
                            <span class="info-label">Comentario del estudiante:</span>
                            <div class="comentario-box" id="comentario_estudiante"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nota" class="form-label">Nota (0-20)</label>
                        <input type="number" id="nota" name="nota" class="form-input" 
                               min="0" max="20" step="0.1" placeholder="Ej: 16.5">
                    </div>

                    <div class="form-group">
                        <label for="comentario_profesor" class="form-label">Comentario del Profesor</label>
                        <textarea id="comentario_profesor" name="comentario_profesor" 
                                  class="form-textarea" placeholder="Agrega tus comentarios sobre la entrega..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Calificación</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalCalificar = document.getElementById('modalCalificar');
        const formCalificar = document.getElementById('formCalificar');

        // Abrir modal de calificación
        document.querySelectorAll('.btn-calificar').forEach(btn => {
            btn.addEventListener('click', function() {
                const idEntrega = this.dataset.id;
                const estudianteNombre = this.dataset.estudiante;
                const archivo = this.dataset.archivo;
                const comentarioEstudiante = this.dataset.comentario;
                const notaActual = this.dataset.nota;
                const comentarioProfesor = this.dataset.comentarioProfesor;

                // Llenar el formulario
                document.getElementById('id_entrega_calificar').value = idEntrega;
                document.getElementById('estudiante_nombre').textContent = estudianteNombre;
                
                // Mostrar archivo si existe
                if (archivo && archivo !== 'null') {
                    document.getElementById('archivo_entrega_container').style.display = 'block';
                    document.getElementById('archivo_entrega_link').href = 'archivos_entregas/' + archivo;
                } else {
                    document.getElementById('archivo_entrega_container').style.display = 'none';
                }

                // Mostrar comentario del estudiante si existe
                if (comentarioEstudiante && comentarioEstudiante !== 'null') {
                    document.getElementById('comentario_estudiante_container').style.display = 'block';
                    document.getElementById('comentario_estudiante').textContent = comentarioEstudiante;
                } else {
                    document.getElementById('comentario_estudiante_container').style.display = 'none';
                }

                // Llenar nota y comentario actual si existen
                document.getElementById('nota').value = notaActual !== 'null' ? notaActual : '';
                document.getElementById('comentario_profesor').value = comentarioProfesor !== 'null' ? comentarioProfesor : '';

                // Mostrar modal
                modalCalificar.classList.add('active');
            });
        });

        // Cerrar modal
        document.querySelectorAll('.modal-close, .btn-cancelar').forEach(btn => {
            btn.addEventListener('click', function() {
                modalCalificar.classList.remove('active');
            });
        });

        // Cerrar modal al hacer clic fuera
        modalCalificar.addEventListener('click', function(e) {
            if (e.target === this) {
                modalCalificar.classList.remove('active');
            }
        });

        // Validar formulario de calificación
        formCalificar.addEventListener('submit', function(e) {
            const nota = document.getElementById('nota').value;
            if (nota && (nota < 0 || nota > 20)) {
                e.preventDefault();
                alert('La nota debe estar entre 0 y 20');
            }
        });
    });
    </script>
</body>
</html>
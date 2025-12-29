<?php
session_start();
require_once("conexion/bd.php");


if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['usuario_id'];
$rol_nombre = $_SESSION['usuario_rol']; // Esto contiene el NOMBRE del rol

// CORREGIR: Comparar con los nombres de rol, no con números
$es_profesor = ($rol_nombre == 'Docente');
$es_estudiante = ($rol_nombre == 'Estudiante');

// Para debug - muestra qué rol tiene el usuario
echo "<!-- Debug: Rol del usuario: " . $rol_nombre . " -->";
echo "<!-- Debug: Es profesor: " . ($es_profesor ? 'Sí' : 'No') . " -->";
echo "<!-- Debug: Es estudiante: " . ($es_estudiante ? 'Sí' : 'No') . " -->";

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

// Crear carpetas si no existen
if (!file_exists('archivos_tareas')) {
    mkdir('archivos_tareas', 0777, true);
}
if (!file_exists('archivos_entregas')) {
    mkdir('archivos_entregas', 0777, true);
}

// --- PROFESOR: Crear nueva tarea ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["crear_tarea"]) && $es_profesor) {
    $id_profe_curso = intval($_POST["id_profe_curso"]);
    $titulo = $_POST["titulo"];
    $descripcion = $_POST["descripcion"];
    $fecha_limite = !empty($_POST["fecha_limite"]) ? $_POST["fecha_limite"] : null;
    
    // Verificar que el profesor tenga acceso a este curso
    $verificar_curso = $conex->prepare("SELECT pc.id_profe_curso 
                                       FROM profesor_curso pc 
                                       WHERE pc.id_profe_curso = ? AND pc.id_usuario = ?");
    $verificar_curso->bind_param("ii", $id_profe_curso, $id_usuario);
    $verificar_curso->execute();
    $result_verificar = $verificar_curso->get_result();
    
    if ($result_verificar->num_rows > 0) {
        // Procesar archivo de tarea
        $archivo_tarea = null;
        if (isset($_FILES["archivo_tarea"]) && $_FILES["archivo_tarea"]["error"] == 0) {
            $extension = pathinfo($_FILES["archivo_tarea"]["name"], PATHINFO_EXTENSION);
            $nombre_archivo = uniqid() . "_tarea." . $extension;
            move_uploaded_file($_FILES["archivo_tarea"]["tmp_name"], "archivos_tareas/" . $nombre_archivo);
            $archivo_tarea = $nombre_archivo;
        }
        
        // Insertar tarea
        if ($archivo_tarea) {
            $stmt = $conex->prepare("INSERT INTO tareas (id_profe_curso, titulo, descripcion, archivo_tarea, fecha_limite) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $id_profe_curso, $titulo, $descripcion, $archivo_tarea, $fecha_limite);
        } else {
            $stmt = $conex->prepare("INSERT INTO tareas (id_profe_curso, titulo, descripcion, fecha_limite) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $id_profe_curso, $titulo, $descripcion, $fecha_limite);
        }
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Tarea creada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
        } else {
            $_SESSION['mensaje'] = "Error al crear la tarea";
            $_SESSION['tipo_mensaje'] = "error";
        }
        $stmt->close();
    } else {
        $_SESSION['mensaje'] = "No tienes permisos para crear tareas en este curso";
        $_SESSION['tipo_mensaje'] = "error";
    }
    header("Location: tareas.php");
    exit();
}

// --- ESTUDIANTE: Entregar tarea ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["entregar_tarea"]) && $es_estudiante) {
    $id_tarea = intval($_POST["id_tarea"]);
    $comentario_estudiante = $_POST["comentario_estudiante"];
    
    // Verificar que el estudiante esté inscrito en el curso de esta tarea
    $verificar_tarea = $conex->prepare("SELECT ec.id_estudiante_curso 
                                       FROM tareas t 
                                       JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso 
                                       JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso 
                                       WHERE t.id_tarea = ? AND ec.id_usuario = ?");
    $verificar_tarea->bind_param("ii", $id_tarea, $id_usuario);
    $verificar_tarea->execute();
    $result_verificar = $verificar_tarea->get_result();
    
    if ($result_verificar->num_rows > 0) {
        $row = $result_verificar->fetch_assoc();
        $id_estudiante_curso = $row['id_estudiante_curso'];
        
        // Procesar archivo de entrega
        $archivo_entrega = null;
        if (isset($_FILES["archivo_entrega"]) && $_FILES["archivo_entrega"]["error"] == 0) {
            $extension = pathinfo($_FILES["archivo_entrega"]["name"], PATHINFO_EXTENSION);
            $nombre_archivo = uniqid() . "_entrega." . $extension;
            move_uploaded_file($_FILES["archivo_entrega"]["tmp_name"], "archivos_entregas/" . $nombre_archivo);
            $archivo_entrega = $nombre_archivo;
        }
        
        // Insertar entrega
        if ($archivo_entrega) {
            $stmt = $conex->prepare("INSERT INTO entregas_tareas (id_tarea, id_estudiante_curso, archivo_entrega, comentario_estudiante) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiss", $id_tarea, $id_estudiante_curso, $archivo_entrega, $comentario_estudiante);
        } else {
            $stmt = $conex->prepare("INSERT INTO entregas_tareas (id_tarea, id_estudiante_curso, comentario_estudiante) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $id_tarea, $id_estudiante_curso, $comentario_estudiante);
        }
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Tarea entregada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
        } else {
            $_SESSION['mensaje'] = "Error al entregar la tarea";
            $_SESSION['tipo_mensaje'] = "error";
        }
        $stmt->close();
    } else {
        $_SESSION['mensaje'] = "No estás inscrito en este curso o la tarea no existe";
        $_SESSION['tipo_mensaje'] = "error";
    }
    header("Location: tareas.php");
    exit();
}

// --- PROFESOR: Calificar tarea ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["calificar_tarea"]) && $es_profesor) {
    $id_entrega = intval($_POST["id_entrega"]);
    $nota = !empty($_POST["nota"]) ? floatval($_POST["nota"]) : null;
    $comentario_profesor = $_POST["comentario_profesor"];
    
    // Verificar que el profesor sea el dueño de esta tarea
    $verificar_entrega = $conex->prepare("SELECT e.id_entrega 
                                         FROM entregas_tareas e 
                                         JOIN tareas t ON e.id_tarea = t.id_tarea 
                                         JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso 
                                         WHERE e.id_entrega = ? AND pc.id_usuario = ?");
    $verificar_entrega->bind_param("ii", $id_entrega, $id_usuario);
    $verificar_entrega->execute();
    $result_verificar = $verificar_entrega->get_result();
    
    if ($result_verificar->num_rows > 0) {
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
    header("Location: tareas.php");
    exit();
}

// --- PROFESOR: Eliminar tarea ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["eliminar_tarea"]) && $es_profesor) {
    $id_tarea = intval($_POST["id_tarea"]);
    
    // Verificar que el profesor sea el dueño de esta tarea
    $verificar_tarea = $conex->prepare("SELECT t.id_tarea, t.archivo_tarea 
                                       FROM tareas t 
                                       JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso 
                                       WHERE t.id_tarea = ? AND pc.id_usuario = ?");
    $verificar_tarea->bind_param("ii", $id_tarea, $id_usuario);
    $verificar_tarea->execute();
    $result_verificar = $verificar_tarea->get_result();
    
    if ($result_verificar->num_rows > 0) {
        $tarea = $result_verificar->fetch_assoc();
        
        // Obtener archivos de entregas para eliminar
        $entregas = $conex->prepare("SELECT archivo_entrega FROM entregas_tareas WHERE id_tarea = ?");
        $entregas->bind_param("i", $id_tarea);
        $entregas->execute();
        $result_entregas = $entregas->get_result();
        
        // Eliminar archivos físicos de las entregas
        while ($entrega = $result_entregas->fetch_assoc()) {
            if ($entrega['archivo_entrega'] && file_exists("archivos_entregas/" . $entrega['archivo_entrega'])) {
                unlink("archivos_entregas/" . $entrega['archivo_entrega']);
            }
        }
        
        // Eliminar archivo físico de la tarea
        if ($tarea['archivo_tarea'] && file_exists("archivos_tareas/" . $tarea['archivo_tarea'])) {
            unlink("archivos_tareas/" . $tarea['archivo_tarea']);
        }
        
        // Eliminar entregas de la base de datos
        $eliminar_entregas = $conex->prepare("DELETE FROM entregas_tareas WHERE id_tarea = ?");
        $eliminar_entregas->bind_param("i", $id_tarea);
        $eliminar_entregas->execute();
        
        // Eliminar la tarea
        $stmt = $conex->prepare("DELETE FROM tareas WHERE id_tarea = ?");
        $stmt->bind_param("i", $id_tarea);
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Tarea eliminada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
        } else {
            $_SESSION['mensaje'] = "Error al eliminar la tarea";
            $_SESSION['tipo_mensaje'] = "error";
        }
        $stmt->close();
        $eliminar_entregas->close();
    } else {
        $_SESSION['mensaje'] = "No tienes permisos para eliminar esta tarea";
        $_SESSION['tipo_mensaje'] = "error";
    }
    header("Location: tareas.php");
    exit();
}

// --- ESTUDIANTE: Eliminar entrega ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["eliminar_entrega"]) && $es_estudiante) {
    $id_entrega = intval($_POST["id_entrega"]);
    
    // Verificar que el estudiante sea el dueño de esta entrega
    $verificar_entrega = $conex->prepare("SELECT e.id_entrega, e.archivo_entrega 
                                         FROM entregas_tareas e 
                                         JOIN estudiante_curso ec ON e.id_estudiante_curso = ec.id_estudiante_curso 
                                         WHERE e.id_entrega = ? AND ec.id_usuario = ?");
    $verificar_entrega->bind_param("ii", $id_entrega, $id_usuario);
    $verificar_entrega->execute();
    $result_verificar = $verificar_entrega->get_result();
    
    if ($result_verificar->num_rows > 0) {
        $entrega = $result_verificar->fetch_assoc();
        
        // Eliminar archivo físico si existe
        if ($entrega['archivo_entrega'] && file_exists("archivos_entregas/" . $entrega['archivo_entrega'])) {
            unlink("archivos_entregas/" . $entrega['archivo_entrega']);
        }
        
        // Eliminar la entrega
        $stmt = $conex->prepare("DELETE FROM entregas_tareas WHERE id_entrega = ?");
        $stmt->bind_param("i", $id_entrega);
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Entrega eliminada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
        } else {
            $_SESSION['mensaje'] = "Error al eliminar la entrega";
            $_SESSION['tipo_mensaje'] = "error";
        }
        $stmt->close();
    } else {
        $_SESSION['mensaje'] = "No tienes permisos para eliminar esta entrega";
        $_SESSION['tipo_mensaje'] = "error";
    }
    header("Location: tareas.php");
    exit();
}

// Obtener datos según el rol del usuario
if ($es_profesor) {
    // Obtener cursos del profesor
    $cursos_profesor = $conex->prepare("
        SELECT pc.id_profe_curso, c.nombre as curso_nombre, e.nombre as especialidad_nombre
        FROM profesor_curso pc
        JOIN cursos c ON pc.id_curso = c.id_curso
        LEFT JOIN especialidad e ON c.id_especialidad = e.id_especialidad
        WHERE pc.id_usuario = ?
        ORDER BY c.nombre
    ");
    $cursos_profesor->bind_param("i", $id_usuario);
    $cursos_profesor->execute();
    $result_cursos = $cursos_profesor->get_result();
    
    // Obtener tareas del profesor
    $tareas_profesor = $conex->prepare("
        SELECT t.*, c.nombre as curso_nombre, 
               COUNT(ec.id_estudiante_curso) as total_estudiantes,
               COUNT(e.id_entrega) as entregas_realizadas
        FROM tareas t
        JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
        JOIN cursos c ON pc.id_curso = c.id_curso
        LEFT JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso
        LEFT JOIN entregas_tareas e ON t.id_tarea = e.id_tarea AND e.id_estudiante_curso = ec.id_estudiante_curso
        WHERE pc.id_usuario = ?
        GROUP BY t.id_tarea
        ORDER BY t.fecha_creacion DESC
    ");
    $tareas_profesor->bind_param("i", $id_usuario);
    $tareas_profesor->execute();
    $result_tareas = $tareas_profesor->get_result();
    
} elseif ($es_estudiante) {
    // Obtener tareas disponibles para el estudiante
    $tareas_estudiante = $conex->prepare("
        SELECT t.*, c.nombre as curso_nombre, 
               u.nombre as profesor_nombre, u.apellido as profesor_apellido,
               e.id_entrega, e.nota, e.estado as estado_entrega, e.archivo_entrega,
               DATEDIFF(t.fecha_limite, NOW()) as dias_restantes
        FROM estudiante_curso ec
        JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
        JOIN tareas t ON pc.id_profe_curso = t.id_profe_curso
        JOIN cursos c ON pc.id_curso = c.id_curso
        JOIN usuarios u ON pc.id_usuario = u.id_usuario
        LEFT JOIN entregas_tareas e ON t.id_tarea = e.id_tarea AND e.id_estudiante_curso = ec.id_estudiante_curso
        WHERE ec.id_usuario = ? AND t.estado = 'Activa'
        ORDER BY t.fecha_limite ASC, t.fecha_creacion DESC
    ");
    $tareas_estudiante->bind_param("i", $id_usuario);
    $tareas_estudiante->execute();
    $result_tareas_estudiante = $tareas_estudiante->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Tareas</title>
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

        .school-motto {
            font-size: 0.8rem;
            opacity: 0.8;
            font-style: italic;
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

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* Tarjetas de tareas */
        .tarea-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            transition: all 0.3s ease;
        }

        .tarea-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .tarea-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .tarea-title {
            font-size: 1.3rem;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .tarea-curso {
            color: var(--secondary);
            font-weight: 500;
        }

        .tarea-fecha {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .tarea-descripcion {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .tarea-archivo {
            margin-bottom: 15px;
        }

        .archivo-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .archivo-btn:hover {
            background: var(--secondary);
            color: white;
        }

        .tarea-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .tarea-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .estado-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .estado-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .estado-entregado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-calificado {
            background: #d4edda;
            color: #155724;
        }

        .estado-vencida {
            background: #f8d7da;
            color: #721c24;
        }

        .nota {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--accent);
        }

        /* Modal */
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
            width: 600px;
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
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 600;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            color: var(--danger);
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

        .form-input, .form-select, .form-textarea {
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

        .form-input:focus, .form-select:focus, .form-textarea:focus {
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

        /* Estadísticas */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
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

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .no-tareas {
            text-align: center;
            padding: 40px;
            color: var(--gray);
            font-style: italic;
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

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                overflow: visible;
            }
            
            .school-info {
                padding: 15px 10px;
            }
            
            .school-logo {
                width: 50px;
                height: 50px;
            }
            
            .school-name, .school-motto {
                display: none;
            }
            
            .header {
                left: 80px;
            }
            
            .main-content {
                margin-left: 100px;
            }
            
            .tarea-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .tarea-footer {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .tarea-actions {
                width: 100%;
                justify-content: flex-start;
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
            <p class="school-motto">Sistema de Tareas</p>
        </div>
        <?php require_once("materiales/sidebar.php"); ?>
    </div>

    <!-- Header -->
    <div class="header">
        <div class="page-title">
            <?php echo $es_profesor ? 'Gestión de Tareas' : 'Mis Tareas'; ?>
        </div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <!-- Mostrar mensajes -->
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
        <?php endif; ?>

        <?php if ($es_profesor): ?>
            <!-- VISTA DEL PROFESOR -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h1>Gestión de Tareas</h1>
                    <button class="btn btn-primary" id="btnCrearTarea">
                        <i class="fas fa-plus"></i> Crear Nueva Tarea
                    </button>
                </div>

                <!-- Estadísticas -->
                <div class="stats-container">
                    <?php
                    $total_tareas = $result_tareas->num_rows;
                    $total_entregas = 0;
                    $tareas_pendientes = 0;
                    
                    if ($result_tareas->num_rows > 0) {
                        $result_tareas->data_seek(0);
                        while ($tarea = $result_tareas->fetch_assoc()) {
                            $total_entregas += $tarea['entregas_realizadas'];
                            if ($tarea['entregas_realizadas'] < $tarea['total_estudiantes']) {
                                $tareas_pendientes++;
                            }
                        }
                        $result_tareas->data_seek(0);
                    }
                    ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $total_tareas; ?></div>
                        <div class="stat-label">Total Tareas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $total_entregas; ?></div>
                        <div class="stat-label">Entregas Recibidas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $tareas_pendientes; ?></div>
                        <div class="stat-label">Tareas Pendientes</div>
                    </div>
                </div>

                <!-- Lista de tareas del profesor -->
                <h2>Mis Tareas Creadas</h2>
                <?php if ($result_tareas->num_rows > 0): ?>
                    <?php while ($tarea = $result_tareas->fetch_assoc()): ?>
                        <div class="tarea-card">
                            <div class="tarea-header">
                                <div>
                                    <div class="tarea-title"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                                    <div class="tarea-curso"><?php echo htmlspecialchars($tarea['curso_nombre']); ?></div>
                                </div>
                                <div class="tarea-fecha">
                                    Creada: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_creacion'])); ?>
                                    <?php if ($tarea['fecha_limite']): ?>
                                        <br>Límite: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_limite'])); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="tarea-descripcion">
                                <?php echo nl2br(htmlspecialchars($tarea['descripcion'])); ?>
                            </div>
                            
                            <?php if ($tarea['archivo_tarea']): ?>
                                <div class="tarea-archivo">
                                    <a href="archivos_tareas/<?php echo $tarea['archivo_tarea']; ?>" class="archivo-btn" target="_blank">
                                        <i class="fas fa-download"></i> Descargar Material
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="tarea-footer">
                                <div>
                                    <span class="estado-badge <?php echo $tarea['estado'] == 'Activa' ? 'estado-activa' : 'estado-inactiva'; ?>">
                                        <?php echo $tarea['estado']; ?>
                                    </span>
                                    <span style="margin-left: 15px;">
                                        Entregas: <?php echo $tarea['entregas_realizadas']; ?>/<?php echo $tarea['total_estudiantes']; ?>
                                    </span>
                                </div>
                                <div class="tarea-actions">
                                    <button class="btn btn-secondary btn-ver-entregas" 
                                            data-id="<?php echo $tarea['id_tarea']; ?>"
                                            data-titulo="<?php echo htmlspecialchars($tarea['titulo']); ?>">
                                        <i class="fas fa-eye"></i> Ver Entregas
                                    </button>
                                    <button class="btn btn-danger btn-eliminar-tarea" 
                                            data-id="<?php echo $tarea['id_tarea']; ?>"
                                            data-titulo="<?php echo htmlspecialchars($tarea['titulo']); ?>">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-tareas">
                        <i class="fas fa-tasks" style="font-size: 3rem; margin-bottom: 15px; color: #ddd;"></i>
                        <p>No has creado ninguna tarea todavía.</p>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($es_estudiante): ?>
            <!-- VISTA DEL ESTUDIANTE -->
            <div class="card">
                <h1>Mis Tareas</h1>
                
                <?php if ($result_tareas_estudiante->num_rows > 0): ?>
                    <?php while ($tarea = $result_tareas_estudiante->fetch_assoc()): 
                        $esta_entregada = !is_null($tarea['id_entrega']);
                        $esta_calificada = $tarea['estado_entrega'] == 'Calificado';
                        $fecha_limite_pasada = $tarea['fecha_limite'] && strtotime($tarea['fecha_limite']) < time();
                    ?>
                        <div class="tarea-card">
                            <div class="tarea-header">
                                <div>
                                    <div class="tarea-title"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                                    <div class="tarea-curso">
                                        <?php echo htmlspecialchars($tarea['curso_nombre']); ?> - 
                                        Prof. <?php echo htmlspecialchars($tarea['profesor_nombre'] . ' ' . $tarea['profesor_apellido']); ?>
                                    </div>
                                </div>
                                <div class="tarea-fecha">
                                    Asignada: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_creacion'])); ?>
                                    <?php if ($tarea['fecha_limite']): ?>
                                        <br>Límite: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_limite'])); ?>
                                        <?php if ($tarea['dias_restantes'] < 0): ?>
                                            <br><strong style="color: var(--danger);">¡Vencida!</strong>
                                        <?php elseif ($tarea['dias_restantes'] == 0): ?>
                                            <br><strong style="color: var(--warning);">Vence hoy</strong>
                                        <?php else: ?>
                                            <br><strong style="color: var(--success);"><?php echo $tarea['dias_restantes']; ?> días restantes</strong>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="tarea-descripcion">
                                <?php echo nl2br(htmlspecialchars($tarea['descripcion'])); ?>
                            </div>
                            
                            <?php if ($tarea['archivo_tarea']): ?>
                                <div class="tarea-archivo">
                                    <a href="archivos_tareas/<?php echo $tarea['archivo_tarea']; ?>" class="archivo-btn" target="_blank">
                                        <i class="fas fa-download"></i> Material de la Tarea
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="tarea-footer">
                                <div>
                                    <?php if ($esta_calificada): ?>
                                        <span class="estado-badge estado-calificado">Calificado</span>
                                        <span class="nota">Nota: <?php echo $tarea['nota']; ?></span>
                                    <?php elseif ($esta_entregada): ?>
                                        <span class="estado-badge estado-entregado">Entregado</span>
                                    <?php elseif ($fecha_limite_pasada): ?>
                                        <span class="estado-badge estado-vencida">Vencida</span>
                                    <?php else: ?>
                                        <span class="estado-badge estado-pendiente">Pendiente</span>
                                    <?php endif; ?>
                                </div>
                                <div class="tarea-actions">
                                    <?php if (!$esta_entregada && !$fecha_limite_pasada): ?>
                                        <button class="btn btn-primary btn-entregar" 
                                                data-id="<?php echo $tarea['id_tarea']; ?>"
                                                data-titulo="<?php echo htmlspecialchars($tarea['titulo']); ?>">
                                            <i class="fas fa-paper-plane"></i> Entregar Tarea
                                        </button>
                                    <?php elseif ($esta_entregada && !$esta_calificada): ?>
                                        <span style="color: var(--warning);">Esperando calificación</span>
                                        <button class="btn btn-danger btn-eliminar-entrega" 
                                                data-id="<?php echo $tarea['id_entrega']; ?>"
                                                data-titulo="<?php echo htmlspecialchars($tarea['titulo']); ?>">
                                            <i class="fas fa-trash"></i> Eliminar Entrega
                                        </button>
                                    <?php elseif ($fecha_limite_pasada && !$esta_entregada): ?>
                                        <span style="color: var(--danger);">Tiempo agotado</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($esta_entregada): ?>
                                        <button class="btn btn-secondary btn-ver-entrega" 
                                                data-id="<?php echo $tarea['id_entrega']; ?>">
                                            <i class="fas fa-eye"></i> Ver Entrega
                                        </button>
                                        <?php if (!$esta_calificada): ?>
                                            <button class="btn btn-danger btn-eliminar-entrega" 
                                                    data-id="<?php echo $tarea['id_entrega']; ?>"
                                                    data-titulo="<?php echo htmlspecialchars($tarea['titulo']); ?>">
                                                <i class="fas fa-trash"></i> Eliminar Entrega
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-tareas">
                        <i class="fas fa-tasks" style="font-size: 3rem; margin-bottom: 15px; color: #ddd;"></i>
                        <p>No tienes tareas asignadas en este momento.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Crear Tarea (Profesor) -->
    <?php if ($es_profesor): ?>
    <div class="modal-overlay" id="modalCrearTarea">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Crear Nueva Tarea</h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="crear_tarea" value="1">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="id_profe_curso" class="form-label">Curso *</label>
                        <select id="id_profe_curso" name="id_profe_curso" class="form-select" required>
                            <option value="">Seleccionar curso</option>
                            <?php 
                            $result_cursos->data_seek(0);
                            while ($curso = $result_cursos->fetch_assoc()): ?>
                                <option value="<?php echo $curso['id_profe_curso']; ?>">
                                    <?php echo htmlspecialchars($curso['curso_nombre']); ?>
                                    <?php if ($curso['especialidad_nombre']): ?>
                                        - <?php echo htmlspecialchars($curso['especialidad_nombre']); ?>
                                    <?php endif; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="titulo" class="form-label">Título de la Tarea *</label>
                        <input type="text" id="titulo" name="titulo" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion" class="form-label">Descripción *</label>
                        <textarea id="descripcion" name="descripcion" class="form-textarea" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="archivo_tarea" class="form-label">Archivo Adjunto (opcional)</label>
                        <input type="file" id="archivo_tarea" name="archivo_tarea" class="form-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <small>Formatos permitidos: PDF, Word, JPG, PNG</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_limite" class="form-label">Fecha Límite (opcional)</label>
                        <input type="datetime-local" id="fecha_limite" name="fecha_limite" class="form-input">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Tarea</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Entregar Tarea (Estudiante) -->
    <?php if ($es_estudiante): ?>
    <div class="modal-overlay" id="modalEntregarTarea">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Entregar Tarea</h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="entregar_tarea" value="1">
                <input type="hidden" id="id_tarea_entrega" name="id_tarea">
                <div class="modal-body">
                    <h4 id="titulo_tarea_entrega" style="margin-bottom: 15px;"></h4>
                    
                    <div class="form-group">
                        <label for="archivo_entrega" class="form-label">Archivo de Entrega *</label>
                        <input type="file" id="archivo_entrega" name="archivo_entrega" class="form-input" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <small>Formatos permitidos: PDF, Word, JPG, PNG</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="comentario_estudiante" class="form-label">Comentario (opcional)</label>
                        <textarea id="comentario_estudiante" name="comentario_estudiante" class="form-textarea" placeholder="Agrega cualquier comentario sobre tu entrega..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Entregar Tarea</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Formularios ocultos para eliminación -->
    <form id="formEliminarTarea" method="post" style="display: none;">
        <input type="hidden" name="eliminar_tarea" value="1">
        <input type="hidden" name="id_tarea" id="id_tarea_eliminar">
    </form>

    <form id="formEliminarEntrega" method="post" style="display: none;">
        <input type="hidden" name="eliminar_entrega" value="1">
        <input type="hidden" name="id_entrega" id="id_entrega_eliminar">
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Funcionalidad general de modales
        function abrirModal(modal) {
            modal.classList.add('active');
        }

        function cerrarModal(modal) {
            modal.classList.remove('active');
        }

        // Botones de cerrar y cancelar
        document.querySelectorAll('.modal-close, .btn-cancelar').forEach(btn => {
            btn.addEventListener('click', function() {
                const modal = this.closest('.modal-overlay');
                cerrarModal(modal);
            });
        });

        <?php if ($es_profesor): ?>
        // Modal Crear Tarea
        const modalCrearTarea = document.getElementById('modalCrearTarea');
        document.getElementById('btnCrearTarea').addEventListener('click', () => {
            abrirModal(modalCrearTarea);
        });

        // Ver entregas
        document.querySelectorAll('.btn-ver-entregas').forEach(btn => {
            btn.addEventListener('click', function() {
                const idTarea = this.dataset.id;
                const titulo = this.dataset.titulo;
                window.location.href = 'entregas.php?id_tarea=' + idTarea;
            });
        });

        // Eliminar tarea
        document.querySelectorAll('.btn-eliminar-tarea').forEach(btn => {
            btn.addEventListener('click', function() {
                const idTarea = this.dataset.id;
                const titulo = this.dataset.titulo;
                
                Swal.fire({
                    title: '¿Estás seguro?',
                    html: `¿Quieres eliminar la tarea "<strong>${titulo}</strong>"?<br><br>
                          <small style="color: #e74c3c;">Esta acción eliminará también todas las entregas asociadas y no se puede deshacer.</small>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e74c3c',
                    cancelButtonColor: '#95a5a6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('id_tarea_eliminar').value = idTarea;
                        document.getElementById('formEliminarTarea').submit();
                    }
                });
            });
        });

        <?php elseif ($es_estudiante): ?>
        // Modal Entregar Tarea
        const modalEntregarTarea = document.getElementById('modalEntregarTarea');
        document.querySelectorAll('.btn-entregar').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('id_tarea_entrega').value = this.dataset.id;
                document.getElementById('titulo_tarea_entrega').textContent = this.dataset.titulo;
                abrirModal(modalEntregarTarea);
            });
        });

        // Ver entrega
        document.querySelectorAll('.btn-ver-entrega').forEach(btn => {
            btn.addEventListener('click', function() {
                const idEntrega = this.dataset.id;
                // Aquí puedes mostrar los detalles de la entrega
                alert('Funcionalidad para ver detalles de entrega - ID: ' + idEntrega);
            });
        });

        // Eliminar entrega
        document.querySelectorAll('.btn-eliminar-entrega').forEach(btn => {
            btn.addEventListener('click', function() {
                const idEntrega = this.dataset.id;
                const titulo = this.dataset.titulo;
                
                Swal.fire({
                    title: '¿Estás seguro?',
                    html: `¿Quieres eliminar tu entrega de la tarea "<strong>${titulo}</strong>"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e74c3c',
                    cancelButtonColor: '#95a5a6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('id_entrega_eliminar').value = idEntrega;
                        document.getElementById('formEliminarEntrega').submit();
                    }
                });
            });
        });
        <?php endif; ?>

        // Cerrar modal al hacer clic fuera
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    cerrarModal(this);
                }
            });
        });
    });
    </script>
</body>
</html>
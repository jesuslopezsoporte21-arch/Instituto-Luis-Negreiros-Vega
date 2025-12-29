<?php
session_start();
require_once("conexion/bd.php");

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['usuario_id'];
$rol_nombre = $_SESSION['usuario_rol'];

// Verificar que sea estudiante
if ($rol_nombre != 'Estudiante') {
    header("Location: tareas.php");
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

// Obtener cursos del estudiante
$cursos_estudiante = $conex->prepare("
    SELECT ec.id_estudiante_curso, c.id_curso, c.nombre as curso_nombre, 
           e.nombre as especialidad_nombre, u.nombre as profesor_nombre, 
           u.apellido as profesor_apellido
    FROM estudiante_curso ec
    JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
    JOIN cursos c ON pc.id_curso = c.id_curso
    JOIN usuarios u ON pc.id_usuario = u.id_usuario
    LEFT JOIN especialidad e ON c.id_especialidad = e.id_especialidad
    WHERE ec.id_usuario = ?
    ORDER BY c.nombre
");
$cursos_estudiante->bind_param("i", $id_usuario);
$cursos_estudiante->execute();
$result_cursos = $cursos_estudiante->get_result();

// Obtener datos del estudiante
$datos_estudiante = $conex->prepare("
    SELECT nombre, apellido, foto, correo 
    FROM usuarios 
    WHERE id_usuario = ?
");
$datos_estudiante->bind_param("i", $id_usuario);
$datos_estudiante->execute();
$estudiante = $datos_estudiante->get_result()->fetch_assoc();

// Si se selecciona un curso específico, obtener las notas
$id_curso_seleccionado = isset($_GET['curso']) ? intval($_GET['curso']) : 0;
$notas_curso = [];
$promedio_curso = 0;

if ($id_curso_seleccionado > 0) {
    // Verificar que el estudiante esté inscrito en este curso
    $verificar_curso = $conex->prepare("
        SELECT ec.id_estudiante_curso 
        FROM estudiante_curso ec
        JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
        WHERE ec.id_usuario = ? AND pc.id_curso = ?
    ");
    $verificar_curso->bind_param("ii", $id_usuario, $id_curso_seleccionado);
    $verificar_curso->execute();
    
    if ($verificar_curso->get_result()->num_rows > 0) {
        // Obtener todas las tareas y entregas para este curso
        $notas_query = $conex->prepare("
            SELECT t.id_tarea, t.titulo, t.descripcion, t.fecha_limite,
                   e.id_entrega, e.nota, e.estado, e.fecha_entrega,
                   e.comentario_profesor, e.comentario_estudiante,
                   DATEDIFF(t.fecha_limite, e.fecha_entrega) as dias_anticipacion
            FROM tareas t
            JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
            JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso
            LEFT JOIN entregas_tareas e ON t.id_tarea = e.id_tarea AND e.id_estudiante_curso = ec.id_estudiante_curso
            WHERE ec.id_usuario = ? AND pc.id_curso = ?
            ORDER BY t.fecha_limite DESC
        ");
        $notas_query->bind_param("ii", $id_usuario, $id_curso_seleccionado);
        $notas_query->execute();
        $result_notas = $notas_query->get_result();
        
        // Calcular estadísticas
        $total_tareas = 0;
        $tareas_entregadas = 0;
        $tareas_calificadas = 0;
        $suma_notas = 0;
        
        while ($nota = $result_notas->fetch_assoc()) {
            $notas_curso[] = $nota;
            $total_tareas++;
            
            if ($nota['id_entrega']) {
                $tareas_entregadas++;
                
                if ($nota['estado'] == 'Calificado' && $nota['nota'] !== null) {
                    $tareas_calificadas++;
                    $suma_notas += floatval($nota['nota']);
                }
            }
        }
        
        // CORRECCIÓN: Calcular promedio de TODAS las tareas (no calificadas = 0)
        $promedio_curso = $total_tareas > 0 ? $suma_notas / $total_tareas : 0;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Notas - Sistema Colegio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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

        /* Información del estudiante */
        .student-info {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary);
        }

        .student-details h3 {
            font-size: 1.4rem;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .student-details p {
            color: var(--gray);
        }

        /* Selector de curso */
        .course-selector {
            margin-bottom: 25px;
        }

        .form-select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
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

        .promedio-card {
            background: linear-gradient(135deg, var(--accent), #2ecc71);
            color: white;
            border-top: none;
        }

        .promedio-card .stat-number,
        .promedio-card .stat-label {
            color: white;
        }

        /* Tabla de notas */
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

        /* Estados y badges */
        .estado-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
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
            font-size: 1.1rem;
            font-weight: 600;
        }

        .nota-alta {
            color: var(--success);
        }

        .nota-media {
            color: var(--warning);
        }

        .nota-baja {
            color: var(--danger);
        }

        .sin-nota {
            color: var(--gray);
            font-style: italic;
        }

        .no-entregado {
            color: var(--danger);
            font-style: italic;
        }

        .anticipacion {
            font-size: 0.8rem;
            color: var(--success);
        }

        .retraso {
            font-size: 0.8rem;
            color: var(--danger);
        }

        /* Mensaje cuando no hay curso seleccionado */
        .no-course {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }

        .no-course i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ddd;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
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
            
            .student-info {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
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
        <div class="page-title">Mis Notas</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <!-- Información del estudiante -->
            <div class="student-info">
                <img src="fotos_usuarios/<?php echo $estudiante['foto'] ?: 'default.png'; ?>" 
                     alt="Foto estudiante" class="student-avatar">
                <div class="student-details">
                    <h3><?php echo htmlspecialchars($estudiante['nombre'] . ' ' . $estudiante['apellido']); ?></h3>
                    <p><?php echo htmlspecialchars($estudiante['correo']); ?></p>
                    <p>Estudiante</p>
                </div>
            </div>

            <!-- Selector de curso -->
            <div class="course-selector">
                <label for="selectCurso" style="display: block; margin-bottom: 8px; font-weight: 500;">
                    Seleccionar Curso para Ver Notas:
                </label>
                <select id="selectCurso" class="form-select" onchange="location = this.value;">
                    <option value="notas.php">-- Selecciona un curso --</option>
                    <?php 
                    if ($result_cursos->num_rows > 0):
                        $result_cursos->data_seek(0);
                        while ($curso = $result_cursos->fetch_assoc()): 
                            $selected = ($id_curso_seleccionado == $curso['id_curso']) ? 'selected' : '';
                    ?>
                        <option value="notas.php?curso=<?php echo $curso['id_curso']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($curso['curso_nombre']); ?>
                            <?php if ($curso['especialidad_nombre']): ?>
                                - <?php echo htmlspecialchars($curso['especialidad_nombre']); ?>
                            <?php endif; ?>
                            (Prof. <?php echo htmlspecialchars($curso['profesor_nombre'] . ' ' . $curso['profesor_apellido']); ?>)
                        </option>
                    <?php 
                        endwhile;
                    endif; 
                    ?>
                </select>
            </div>

            <?php if ($id_curso_seleccionado > 0 && !empty($notas_curso)): 
                // Obtener nombre del curso seleccionado
                $nombre_curso_seleccionado = '';
                $result_cursos->data_seek(0);
                while ($curso = $result_cursos->fetch_assoc()) {
                    if ($curso['id_curso'] == $id_curso_seleccionado) {
                        $nombre_curso_seleccionado = $curso['curso_nombre'];
                        break;
                    }
                }
            ?>
                <!-- Estadísticas del curso -->
                <h2>Notas - <?php echo htmlspecialchars($nombre_curso_seleccionado); ?></h2>
                
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $total_tareas; ?></div>
                        <div class="stat-label">Total Tareas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $tareas_entregadas; ?></div>
                        <div class="stat-label">Tareas Entregadas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $tareas_calificadas; ?></div>
                        <div class="stat-label">Tareas Calificadas</div>
                    </div>
                    <div class="stat-card promedio-card">
                        <div class="stat-number"><?php echo number_format($promedio_curso, 1); ?></div>
                        <div class="stat-label">Promedio General</div>
                    </div>
                </div>

                <!-- Tabla de notas -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tarea</th>
                                <th>Fecha Límite</th>
                                <th>Estado</th>
                                <th>Fecha Entrega</th>
                                <th>Nota</th>
                                <th>Comentarios</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($notas_curso as $nota): 
                                $esta_entregada = !is_null($nota['id_entrega']);
                                $esta_calificada = $esta_entregada && $nota['estado'] == 'Calificado';
                                $fecha_limite_pasada = $nota['fecha_limite'] && strtotime($nota['fecha_limite']) < time();
                                
                                // Determinar clase de la nota
                                $clase_nota = '';
                                if ($esta_calificada && $nota['nota'] !== null) {
                                    $valor_nota = floatval($nota['nota']);
                                    if ($valor_nota >= 14) {
                                        $clase_nota = 'nota-alta';
                                    } elseif ($valor_nota >= 11) {
                                        $clase_nota = 'nota-media';
                                    } else {
                                        $clase_nota = 'nota-baja';
                                    }
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($nota['titulo']); ?></strong>
                                        <?php if ($nota['descripcion']): ?>
                                            <br><small style="color: var(--gray);"><?php echo substr(htmlspecialchars($nota['descripcion']), 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($nota['fecha_limite']): ?>
                                            <?php echo date('d/m/Y H:i', strtotime($nota['fecha_limite'])); ?>
                                        <?php else: ?>
                                            <span class="sin-nota">Sin fecha límite</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($esta_calificada): ?>
                                            <span class="estado-badge estado-calificado">Calificado</span>
                                        <?php elseif ($esta_entregada): ?>
                                            <span class="estado-badge estado-entregado">Entregado</span>
                                        <?php elseif ($fecha_limite_pasada): ?>
                                            <span class="estado-badge estado-vencida">No entregado</span>
                                        <?php else: ?>
                                            <span class="estado-badge estado-pendiente">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($esta_entregada): ?>
                                            <?php echo date('d/m/Y H:i', strtotime($nota['fecha_entrega'])); ?>
                                            <?php if ($nota['dias_anticipacion'] > 0): ?>
                                                <br><span class="anticipacion">(+<?php echo $nota['dias_anticipacion']; ?> días)</span>
                                            <?php elseif ($nota['dias_anticipacion'] < 0): ?>
                                                <br><span class="retraso">(<?php echo abs($nota['dias_anticipacion']); ?> días tarde)</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="no-entregado">No entregado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($esta_calificada && $nota['nota'] !== null): ?>
                                            <span class="nota <?php echo $clase_nota; ?>"><?php echo $nota['nota']; ?></span>
                                        <?php elseif ($esta_entregada): ?>
                                            <span class="sin-nota">En revisión</span>
                                        <?php else: ?>
                                            <span class="no-entregado">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($esta_entregada && $nota['comentario_estudiante']): ?>
                                            <strong>Tú:</strong> <?php echo substr(htmlspecialchars($nota['comentario_estudiante']), 0, 30); ?>...
                                        <?php endif; ?>
                                        <?php if ($esta_calificada && $nota['comentario_profesor']): ?>
                                            <br><strong>Profesor:</strong> <?php echo substr(htmlspecialchars($nota['comentario_profesor']), 0, 30); ?>...
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($id_curso_seleccionado > 0): ?>
                <!-- Mensaje cuando no hay tareas en el curso seleccionado -->
                <div class="no-course">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>No hay tareas en este curso</h3>
                    <p>No se han asignado tareas en el curso seleccionado.</p>
                </div>
            <?php else: ?>
                <!-- Mensaje cuando no se ha seleccionado un curso -->
                <div class="no-course">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Selecciona un curso</h3>
                    <p>Por favor, selecciona un curso del menú desplegable para ver tus notas.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
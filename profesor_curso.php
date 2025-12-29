<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// Obtener configuración del sistema desde la base de datos
$configuracion = [];
$query_config = "SELECT nombre, telefono, direccion, logo FROM configuracion LIMIT 1";
$result_config = $conex->query($query_config);

if ($result_config && $result_config->num_rows > 0) {
    $configuracion = $result_config->fetch_assoc();
} else {
    // Configuración por defecto si no hay registros
    $configuracion = [
        'nombre' => 'Sistema Colegio',
        'telefono' => '(01) 123-4567',
        'direccion' => 'Av. Principal 123',
        'logo' => 'logos/logo.png'
    ];
}

// --- Generar PDF de estudiantes por curso ---
if (isset($_GET['generar_pdf']) && isset($_GET['id_profe_curso'])) {
    $id_profe_curso = intval($_GET['id_profe_curso']);
    
    // Consultar información del profesor_curso
    $sql_profe_curso = "SELECT pc.id_profe_curso, u.nombre as profesor_nombre, u.apellido as profesor_apellido, 
                                c.nombre as curso_nombre, e.nombre as especialidad
                        FROM profesor_curso pc
                        INNER JOIN usuarios u ON pc.id_usuario = u.id_usuario
                        INNER JOIN cursos c ON pc.id_curso = c.id_curso
                        LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad
                        WHERE pc.id_profe_curso = ?";
    $stmt_profe_curso = $conex->prepare($sql_profe_curso);
    $stmt_profe_curso->bind_param("i", $id_profe_curso);
    $stmt_profe_curso->execute();
    $result_profe_curso = $stmt_profe_curso->get_result();
    
    if ($result_profe_curso->num_rows === 0) {
        die('Curso no encontrado');
    }
    
    $profe_curso = $result_profe_curso->fetch_assoc();
    $stmt_profe_curso->close();
    
    // Consultar estudiantes del curso
    $sql_estudiantes = "SELECT ec.id_estudiante_curso, ec.fecha_inscripcion,
                                u.id_usuario, u.nombre, u.apellido, u.numerodocumento,
                                td.nombre as tipo_documento, g.nombre as genero,
                                u.telefono, u.correo
                        FROM estudiante_curso ec
                        INNER JOIN usuarios u ON ec.id_usuario = u.id_usuario
                        INNER JOIN tipodocumento td ON u.id_tipo = td.id_tipo
                        INNER JOIN genero g ON u.id_genero = g.id_genero
                        WHERE ec.id_profe_curso = ?
                        ORDER BY u.apellido, u.nombre";
    $stmt_estudiantes = $conex->prepare($sql_estudiantes);
    $stmt_estudiantes->bind_param("i", $id_profe_curso);
    $stmt_estudiantes->execute();
    $result_estudiantes = $stmt_estudiantes->get_result();
    $estudiantes = [];
    
    if ($result_estudiantes->num_rows > 0) {
        while ($estudiante = $result_estudiantes->fetch_assoc()) {
            $estudiantes[] = $estudiante;
        }
    }
    $stmt_estudiantes->close();
    
    // Incluir TCPDF
    require_once('tcpdf/TCPDF-main/tcpdf.php');
    
    // Crear nuevo documento PDF
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    // Información del documento
    $pdf->SetCreator('Sistema Colegio');
    $pdf->SetAuthor($configuracion['nombre']);
    $pdf->SetTitle('Estudiantes - ' . $profe_curso['curso_nombre']);
    $pdf->SetSubject('Lista de Estudiantes');
    
    // Configurar márgenes
    $pdf->SetMargins(15, 20, 15);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(15);
    $pdf->SetAutoPageBreak(TRUE, 25);
    
    // Agregar página
    $pdf->AddPage();
    
    // Estilos CSS para el PDF
    $estilo = '
        <style>
            .header { 
                text-align: center; 
                margin-bottom: 15px; 
                border-bottom: 3px solid #2c3e50;
                padding-bottom: 12px;
            }
            .institucion { 
                font-size: 18px; 
                font-weight: bold; 
                color: #2c3e50;
                margin-bottom: 5px;
            }
            .titulo { 
                font-size: 20px; 
                font-weight: bold; 
                color: #e74c3c; 
                margin: 8px 0;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .subtitulo { 
                font-size: 14px; 
                font-weight: bold; 
                background: linear-gradient(135deg, #3498db, #2980b9);
                color: white;
                padding: 10px 12px; 
                margin: 20px 0 12px 0;
                border-radius: 5px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .info-curso {
                background-color: #f8f9fa;
                padding: 15px;
                border: 1px solid #ddd;
                margin: 12px 0;
                border-radius: 8px;
                border-left: 5px solid #3498db;
                font-size: 12px;
                line-height: 1.5;
            }
            .tabla-estudiantes {
                width: 100%;
                border-collapse: collapse;
                margin: 12px 0;
                font-size: 10px;
            }
            .tabla-estudiantes th {
                background-color: #2c3e50;
                color: white;
                padding: 8px 5px;
                border: 1px solid #1a2530;
                font-weight: bold;
                text-align: center;
            }
            .tabla-estudiantes td {
                padding: 6px 4px;
                border: 1px solid #bdc3c7;
                vertical-align: middle;
            }
            .tabla-estudiantes tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            .numero-fila {
                text-align: center;
                font-weight: bold;
                background-color: #ecf0f1;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                font-size: 9px;
                color: #95a5a6;
                border-top: 1px solid #ecf0f1;
                padding-top: 8px;
            }
            .total-estudiantes {
                background-color: #27ae60;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-weight: bold;
                font-size: 12px;
                margin: 10px 0;
            }
        </style>
    ';
    
    // Contenido HTML del PDF
    $html = $estilo;
    
    // Encabezado
    $html .= '
        <div class="header">
            <div class="institucion">' . htmlspecialchars($configuracion['nombre']) . '</div>
            <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 8px;">' . htmlspecialchars($configuracion['direccion']) . ' | Tel: ' . htmlspecialchars($configuracion['telefono']) . '</div>
            <div class="titulo">LISTA DE ESTUDIANTES</div>
        </div>
    ';
    
    // Información del curso
    $html .= '
        <div class="info-curso">
            <strong>Curso:</strong> ' . htmlspecialchars($profe_curso['curso_nombre']) . '<br>
            <strong>Profesor:</strong> ' . htmlspecialchars($profe_curso['profesor_nombre'] . ' ' . $profe_curso['profesor_apellido']) . '<br>
            ' . ($profe_curso['especialidad'] ? '<strong>Especialidad:</strong> ' . htmlspecialchars($profe_curso['especialidad']) . '<br>' : '') . '
            <strong>Fecha de generación:</strong> ' . date('d/m/Y H:i:s') . '
        </div>
    ';
    
    // Total de estudiantes
    $html .= '
        <div class="total-estudiantes">
            Total de Estudiantes: ' . count($estudiantes) . '
        </div>
    ';
    
    // Tabla de estudiantes
    if (count($estudiantes) > 0) {
        $html .= '
            <table class="tabla-estudiantes">
                <thead>
                    <tr>
                        <th width="5%">N°</th>
                        <th width="20%">Apellidos y Nombres</th>
                        <th width="12%">Documento</th>
                        <th width="10%">Tipo Doc.</th>
                        <th width="10%">Género</th>
                        <th width="15%">Teléfono</th>
                        <th width="18%">Correo</th>
                        <th width="10%">Fecha Inscripción</th>
                    </tr>
                </thead>
                <tbody>
        ';
        
        $contador = 1;
        foreach ($estudiantes as $estudiante) {
            $html .= '
                <tr>
                    <td class="numero-fila">' . $contador . '</td>
                    <td>' . htmlspecialchars($estudiante['apellido'] . ', ' . $estudiante['nombre']) . '</td>
                    <td>' . htmlspecialchars($estudiante['numerodocumento']) . '</td>
                    <td>' . htmlspecialchars($estudiante['tipo_documento']) . '</td>
                    <td>' . htmlspecialchars($estudiante['genero']) . '</td>
                    <td>' . htmlspecialchars($estudiante['telefono']) . '</td>
                    <td>' . htmlspecialchars($estudiante['correo']) . '</td>
                    <td>' . date('d/m/Y', strtotime($estudiante['fecha_inscripcion'])) . '</td>
                </tr>
            ';
            $contador++;
        }
        
        $html .= '
                </tbody>
            </table>
        ';
    } else {
        $html .= '
            <div style="text-align: center; padding: 30px; background-color: #f8f9fa; border-radius: 8px; margin: 20px 0;">
                <i class="fas fa-user-slash" style="font-size: 24px; color: #95a5a6; margin-bottom: 10px;"></i><br>
                No hay estudiantes asignados a este curso
            </div>
        ';
    }
    
    // Pie de página
    $html .= '
        <div class="footer">
            Documento generado automáticamente por el Sistema de Gestión - ' . $configuracion['nombre'] . '
        </div>
    ';
    
    // Escribir el contenido HTML
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Forzar la descarga del PDF
    $pdf->Output('Estudiantes_' . str_replace(' ', '_', $profe_curso['curso_nombre']) . '_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// --- Eliminar estudiante del curso ---
if (isset($_GET['eliminar_estudiante'])) {
    $id_estudiante_curso = intval($_GET['eliminar_estudiante']);
    
    $stmt = $conex->prepare("DELETE FROM estudiante_curso WHERE id_estudiante_curso = ?");
    $stmt->bind_param("i", $id_estudiante_curso);
    if ($stmt->execute()) {
        header("Location: profesor_curso.php?respuesta=estudiante_eliminado");
    } else {
        header("Location: profesor_curso.php?respuesta=error_eliminar_estudiante");
    }
    $stmt->close();
    exit;
}

// --- Insertar registro de profesor_curso ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["id_usuario"]) && !isset($_POST["estudiante_id"])) {
    $id_usuario = intval($_POST["id_usuario"]);
    $id_curso = intval($_POST["id_curso"]);
    
    // Verificar si ya existe la asignación
    $check_stmt = $conex->prepare("SELECT * FROM profesor_curso WHERE id_usuario = ? AND id_curso = ?");
    $check_stmt->bind_param("ii", $id_usuario, $id_curso);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: profesor_curso.php?respuesta=duplicated");
    } else {
        $stmt = $conex->prepare("INSERT INTO profesor_curso(id_usuario, id_curso) VALUES (?, ?)");
        $stmt->bind_param("ii", $id_usuario, $id_curso);
        if ($stmt->execute()) {
            header("Location: profesor_curso.php?respuesta=success");
        } else {
            header("Location: profesor_curso.php?respuesta=error");
        }
        $stmt->close();
    }
    $check_stmt->close();
    exit;
}

// --- Asignar estudiante existente a curso ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["estudiante_id"])) {
    $id_estudiante = intval($_POST["estudiante_id"]);
    $id_profe_curso = intval($_POST["id_profe_curso"]);
    
    // Verificar si el estudiante ya está asignado a este curso
    $check_stmt = $conex->prepare("SELECT * FROM estudiante_curso WHERE id_usuario = ? AND id_profe_curso = ?");
    $check_stmt->bind_param("ii", $id_estudiante, $id_profe_curso);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: profesor_curso.php?respuesta=estudiante_duplicado");
    } else {
        $stmt = $conex->prepare("INSERT INTO estudiante_curso(id_usuario, id_profe_curso) VALUES (?, ?)");
        $stmt->bind_param("ii", $id_estudiante, $id_profe_curso);
        if ($stmt->execute()) {
            header("Location: profesor_curso.php?respuesta=estudiante_asignado");
        } else {
            header("Location: profesor_curso.php?respuesta=estudiante_error");
        }
        $stmt->close();
    }
    $check_stmt->close();
    exit;
}

// --- Obtener cursos por especialidad (para AJAX) ---
if (isset($_GET['get_cursos']) && isset($_GET['id_usuario'])) {
    $id_usuario = intval($_GET['id_usuario']);
    
    // Obtener la especialidad del profesor
    $sql_especialidad = "SELECT u.id_especialidad FROM usuarios u WHERE u.id_usuario = ?";
    $stmt_especialidad = $conex->prepare($sql_especialidad);
    $stmt_especialidad->bind_param("i", $id_usuario);
    $stmt_especialidad->execute();
    $result_especialidad = $stmt_especialidad->get_result();
    
    $cursos = [];
    
    if ($result_especialidad->num_rows > 0) {
        $fila_especialidad = $result_especialidad->fetch_assoc();
        $id_especialidad = $fila_especialidad['id_especialidad'];
        
        // Obtener cursos de la misma especialidad
        if ($id_especialidad) {
            $sql_cursos = "SELECT id_curso, nombre FROM cursos 
                          WHERE id_especialidad = ? AND estado = 'Activo' 
                          ORDER BY nombre";
            $stmt_cursos = $conex->prepare($sql_cursos);
            $stmt_cursos->bind_param("i", $id_especialidad);
            $stmt_cursos->execute();
            $result_cursos = $stmt_cursos->get_result();
            
            while ($curso = $result_cursos->fetch_assoc()) {
                $cursos[] = $curso;
            }
            $stmt_cursos->close();
        } else {
            // Si el profesor no tiene especialidad, obtener todos los cursos
            $sql_cursos = "SELECT id_curso, nombre FROM cursos 
                          WHERE estado = 'Activo' 
                          ORDER BY nombre";
            $result_cursos = $conex->query($sql_cursos);
            
            while ($curso = $result_cursos->fetch_assoc()) {
                $cursos[] = $curso;
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($cursos);
    exit;
}

// --- Buscar estudiantes (para AJAX) ---
if (isset($_GET['buscar_estudiantes']) && isset($_GET['termino'])) {
    $termino = $conex->real_escape_string($_GET['termino']);
    
    $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.numerodocumento, 
                   td.nombre as tipo_documento, g.nombre as genero
            FROM usuarios u 
            INNER JOIN tipodocumento td ON u.id_tipo = td.id_tipo
            INNER JOIN genero g ON u.id_genero = g.id_genero
            WHERE u.id_rol = 3 AND u.estado = 'Activo' 
            AND (u.nombre LIKE '%$termino%' 
                 OR u.apellido LIKE '%$termino%' 
                 OR u.numerodocumento LIKE '%$termino%'
                 OR CONCAT(u.nombre, ' ', u.apellido) LIKE '%$termino%')
            ORDER BY u.apellido, u.nombre
            LIMIT 20";
    
    $result = $conex->query($sql);
    $estudiantes = [];
    
    if ($result && $result->num_rows > 0) {
        while ($estudiante = $result->fetch_assoc()) {
            $estudiantes[] = $estudiante;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($estudiantes);
    exit;
}

// --- Obtener estudiantes por curso (para AJAX) ---
if (isset($_GET['get_estudiantes_curso']) && isset($_GET['id_profe_curso'])) {
    $id_profe_curso = intval($_GET['id_profe_curso']);
    
    $sql = "SELECT ec.id_estudiante_curso, u.id_usuario, u.nombre, u.apellido, 
                   u.numerodocumento, td.nombre as tipo_documento,
                   ec.fecha_inscripcion
            FROM estudiante_curso ec
            INNER JOIN usuarios u ON ec.id_usuario = u.id_usuario
            INNER JOIN tipodocumento td ON u.id_tipo = td.id_tipo
            WHERE ec.id_profe_curso = ?
            ORDER BY u.apellido, u.nombre";
    
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $id_profe_curso);
    $stmt->execute();
    $result = $stmt->get_result();
    $estudiantes = [];
    
    if ($result && $result->num_rows > 0) {
        while ($estudiante = $result->fetch_assoc()) {
            $estudiantes[] = $estudiante;
        }
    }
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($estudiantes);
    exit;
}

// --- Eliminar registro profesor_curso ---
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $stmt = $conex->prepare("DELETE FROM profesor_curso WHERE id_profe_curso = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: profesor_curso.php?respuesta=deleted");
    } else {
        header("Location: profesor_curso.php?respuesta=error");
    }
    $stmt->close();
    exit;
}

// --- Consultar registros ---
$sql = "SELECT pc.id_profe_curso, u.id_usuario, u.nombre, u.apellido, 
               c.id_curso, c.nombre as nombre_curso, e.nombre as especialidad,
               (SELECT COUNT(*) FROM estudiante_curso ec WHERE ec.id_profe_curso = pc.id_profe_curso) as total_estudiantes
        FROM profesor_curso pc
        INNER JOIN usuarios u ON pc.id_usuario = u.id_usuario
        INNER JOIN cursos c ON pc.id_curso = c.id_curso
        LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad
        WHERE u.id_rol = 2 AND u.estado = 'Activo' AND c.estado = 'Activo'
        ORDER BY c.nombre, u.apellido, u.nombre";
$resultado = $conex->query($sql);

// Obtener lista de profesores (usuarios con rol Docente y estado Activo)
$sql_profesores = "SELECT u.id_usuario, u.nombre, u.apellido, e.nombre as especialidad 
                  FROM usuarios u 
                  LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad
                  WHERE u.id_rol = 2 AND u.estado = 'Activo' 
                  ORDER BY u.apellido, u.nombre";
$profesores = $conex->query($sql_profesores);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Profesores por Curso</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Estilos anteriores se mantienen igual... */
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

        .table-container {
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            animation: fadeIn 0.6s ease;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 16px 20px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        th {
            background: var(--primary);
            color: white;
            font-weight: 500;
            position: sticky;
            top: 0;
        }

        tr:nth-child(even) {
            background: #f9fafb;
        }

        tr {
            transition: all 0.3s ease;
        }

        tr:hover {
            background: #f1f7fd;
            transform: scale(1.01);
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }

        .btn-eliminar {
            text-decoration: none;
            font-size: 18px;
            transition: all 0.3s ease;
            display: inline-block;
            width: 36px;
            height: 36px;
            line-height: 36px;
            border-radius: 50%;
            text-align: center;
            margin: 0 4px;
            color: var(--danger);
        }

        .btn-eliminar:hover {
            background: rgba(231, 76, 60, 0.1);
            transform: scale(1.1);
        }

        .no-records {
            padding: 30px;
            text-align: center;
            color: var(--gray);
            font-style: italic;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .btn-agregar {
            display: inline-flex;
            align-items: center;
            background: var(--accent);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(39, 174, 96, 0.3);
            cursor: pointer;
            border: none;
        }

        .btn-agregar i {
            margin-right: 8px;
        }

        .btn-agregar:hover {
            background: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(39, 174, 96, 0.4);
        }
        
        /* Botones adicionales */
        .btn-pdf {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            margin: 0 2px;
        }

        .btn-pdf:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn-pdf i {
            margin-right: 5px;
        }

        .btn-ver-estudiantes {
            background: #3498db;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            margin: 0 2px;
        }

        .btn-ver-estudiantes:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-ver-estudiantes i {
            margin-right: 5px;
        }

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
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }
        
        .estudiantes-badge {
            background-color: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin-left: 5px;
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

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-primary:hover {
            background: #2ecc71;
        }

        .btn-secondary {
            background: var(--gray);
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        /* Estilos para el buscador de estudiantes */
        .search-container {
            position: relative;
            margin-bottom: 20px;
        }

        .search-input {
            width: 100%;
            padding: 12px 45px 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .estudiantes-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #eee;
            border-radius: 8px;
        }

        .estudiante-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .estudiante-item:hover {
            background: #f8f9fa;
        }

        .estudiante-item:last-child {
            border-bottom: none;
        }

        .estudiante-item.selected {
            background: #e3f2fd;
            border-left: 4px solid var(--secondary);
        }

        .estudiante-nombre {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .estudiante-info {
            font-size: 0.9rem;
            color: var(--gray);
        }

        .no-results {
            padding: 20px;
            text-align: center;
            color: var(--gray);
            font-style: italic;
        }

        .info-curso {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--accent);
        }

        .info-curso h4 {
            margin-bottom: 5px;
            color: var(--primary);
            font-weight: 600;
        }

        .info-curso small {
            color: var(--gray);
            font-size: 0.85rem;
        }

        /* Estilos para la lista de estudiantes en modal */
        .lista-estudiantes-container {
            max-height: 400px;
            overflow-y: auto;
            margin-top: 15px;
        }

        .estudiante-item-lista {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .estudiante-item-lista:hover {
            background: #f8f9fa;
        }

        .estudiante-info-lista {
            flex: 1;
        }

        .estudiante-nombre-lista {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 3px;
        }

        .estudiante-documento-lista {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .estudiante-fecha-lista {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 3px;
        }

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
            
            .sidebar ul li a span {
                display: none;
            }
            
            .header {
                left: 80px;
            }
            
            .main-content {
                margin-left: 100px;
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
            <p class="school-motto">Sistema de Gestión</p>
        </div>
        <?php require_once("materiales/sidebar.php"); ?>
    </div>

    <!-- Header -->
    <div class="header">
        <div class="page-title">Gestión de Profesores por Curso</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Asignación de Profesores a Cursos</h1>
            <button type="button" class="btn-agregar" id="btnAbrirModal">
                <i class="fas fa-plus-circle"></i> Nueva Asignación
            </button>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Profesor</th>
                            <th>Especialidad</th>
                            <th>Curso</th>
                            <th>Estudiantes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && $resultado->num_rows > 0): ?>
                            <?php while ($fila = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $fila["id_profe_curso"]; ?></td>
                                    <td><?= $fila["nombre"] . " " . $fila["apellido"]; ?></td>
                                    <td><?= $fila["especialidad"] ? $fila["especialidad"] : 'Sin especialidad'; ?></td>
                                    <td><?= $fila["nombre_curso"]; ?></td>
                                    <td>
                                        <span class="estudiantes-badge">
                                            <?= $fila["total_estudiantes"]; ?> estudiantes
                                        </span>
                                    </td>
                                    <td>
                                        <a href="#" class="btn-estudiante" 
                                           data-id="<?= $fila["id_profe_curso"]; ?>"
                                           data-profesor="<?= $fila["nombre"] . " " . $fila["apellido"]; ?>"
                                           data-curso="<?= $fila["nombre_curso"]; ?>">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                        <a href="#" class="btn-ver-estudiantes" 
                                           data-id="<?= $fila["id_profe_curso"]; ?>"
                                           data-profesor="<?= $fila["nombre"] . " " . $fila["apellido"]; ?>"
                                           data-curso="<?= $fila["nombre_curso"]; ?>">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <a href="profesor_curso.php?generar_pdf=1&id_profe_curso=<?= $fila["id_profe_curso"]; ?>" 
                                           class="btn-pdf" target="_blank">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        <a href="#" class="btn-eliminar" data-id="<?= $fila["id_profe_curso"]; ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="no-records">NO HAY REGISTROS</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Agregar Profesor a Curso -->
    <div class="modal-overlay" id="modalAgregarOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Asignar Profesor a Curso</h3>
                <button type="button" class="modal-close" id="btnCerrarModal">&times;</button>
            </div>
            <form method="post" id="formAgregar">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="id_usuario" class="form-label">Profesor</label>
                        <select id="id_usuario" name="id_usuario" class="form-select" required>
                            <option value="">Seleccionar profesor</option>
                            <?php if ($profesores && $profesores->num_rows > 0): ?>
                                <?php while ($profesor = $profesores->fetch_assoc()): ?>
                                    <option value="<?= $profesor['id_usuario']; ?>" data-especialidad="<?= $profesor['especialidad'] ? htmlspecialchars($profesor['especialidad']) : ''; ?>">
                                        <?= $profesor['apellido'] . ", " . $profesor['nombre']; ?>
                                        <?php if ($profesor['especialidad']): ?>
                                            (<?= $profesor['especialidad']; ?>)
                                        <?php endif; ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_curso" class="form-label">Curso</label>
                        <select id="id_curso" name="id_curso" class="form-select" required disabled>
                            <option value="">Primero seleccione un profesor</option>
                        </select>
                        <small id="curso_help" class="form-text text-muted">
                            Los cursos se filtrarán según la especialidad del profesor seleccionado
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardar" disabled>Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Agregar Estudiante al Curso -->
    <div class="modal-overlay" id="modalEstudianteOverlay">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">Agregar Estudiante al Curso</h3>
                <button type="button" class="modal-close" id="btnCerrarEstudiante">&times;</button>
            </div>
            <form method="post" id="formEstudiante">
                <div class="modal-body">
                    <input type="hidden" name="id_profe_curso" id="id_profe_curso">
                    <input type="hidden" name="estudiante_id" id="estudiante_id">
                    
                    <div class="info-curso">
                        <h4 id="info_profesor_curso"></h4>
                        <small>Seleccione un estudiante existente para asignarlo a este curso</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Buscar Estudiante</label>
                        <div class="search-container">
                            <input type="text" id="buscarEstudiante" class="search-input" 
                                   placeholder="Buscar por nombre, apellido o número de documento...">
                            <i class="fas fa-search search-icon"></i>
                        </div>
                    </div>
                    
                    <div class="estudiantes-list" id="listaEstudiantes">
                        <div class="no-results">
                            <i class="fas fa-search fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                            <p>Ingrese un término de búsqueda para ver los estudiantes</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelarEstudiante">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnAsignarEstudiante" disabled>
                        <i class="fas fa-user-plus"></i> Asignar Estudiante
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ver Estudiantes del Curso -->
    <div class="modal-overlay" id="modalVerEstudiantesOverlay">
        <div class="modal" style="max-width: 700px;">
            <div class="modal-header">
                <h3 class="modal-title">Estudiantes del Curso</h3>
                <button type="button" class="modal-close" id="btnCerrarVerEstudiantes">&times;</button>
            </div>
            <div class="modal-body">
                <div class="info-curso">
                    <h4 id="info_ver_estudiantes"></h4>
                    <small>Lista de estudiantes asignados a este curso</small>
                </div>
                
                <div class="lista-estudiantes-container" id="listaEstudiantesCurso">
                    <div class="no-results">
                        <i class="fas fa-spinner fa-spin fa-2x" style="margin-bottom: 10px;"></i>
                        <p>Cargando estudiantes...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCerrarVerEstudiantesFooter">Cerrar</button>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "success"): ?>
        Swal.fire({ icon: "success", title: "Registrado", text: "Asignación creada correctamente" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "error"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Ocurrió un error" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "deleted"): ?>
        Swal.fire({ icon: "success", title: "Eliminado", text: "Asignación eliminada correctamente" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "duplicated"): ?>
        Swal.fire({ icon: "warning", title: "Duplicado", text: "Esta asignación ya existe" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "estudiante_asignado"): ?>
        Swal.fire({ icon: "success", title: "Estudiante Asignado", text: "Estudiante asignado al curso correctamente" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "estudiante_error"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Error al asignar el estudiante al curso" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "estudiante_duplicado"): ?>
        Swal.fire({ icon: "warning", title: "Duplicado", text: "Este estudiante ya está asignado a este curso" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "estudiante_eliminado"): ?>
        Swal.fire({ icon: "success", title: "Eliminado", text: "Estudiante eliminado del curso correctamente" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php elseif ($respuesta == "error_eliminar_estudiante"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Error al eliminar el estudiante del curso" })
        .then(() => { window.location.href = "profesor_curso.php"; });
    <?php endif; ?>

    // Elementos del DOM
    const idUsuarioSelect = document.getElementById('id_usuario');
    const idCursoSelect = document.getElementById('id_curso');
    const btnGuardar = document.getElementById('btnGuardar');
    const cursoHelp = document.getElementById('curso_help');
    const buscarEstudianteInput = document.getElementById('buscarEstudiante');
    const listaEstudiantes = document.getElementById('listaEstudiantes');
    const estudianteIdInput = document.getElementById('estudiante_id');
    const btnAsignarEstudiante = document.getElementById('btnAsignarEstudiante');

    // Función para cargar cursos según la especialidad del profesor
    function cargarCursosPorEspecialidad(idUsuario) {
        if (!idUsuario) {
            idCursoSelect.innerHTML = '<option value="">Primero seleccione un profesor</option>';
            idCursoSelect.disabled = true;
            btnGuardar.disabled = true;
            return;
        }

        // Mostrar loading
        idCursoSelect.innerHTML = '<option value="">Cargando cursos...</option>';
        idCursoSelect.disabled = true;
        btnGuardar.disabled = true;

        // Obtener cursos via AJAX
        fetch(`profesor_curso.php?get_cursos=1&id_usuario=${idUsuario}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                return response.json();
            })
            .then(cursos => {
                if (cursos.length > 0) {
                    idCursoSelect.innerHTML = '<option value="">Seleccionar curso</option>';
                    cursos.forEach(curso => {
                        const option = document.createElement('option');
                        option.value = curso.id_curso;
                        option.textContent = curso.nombre;
                        idCursoSelect.appendChild(option);
                    });
                    idCursoSelect.disabled = false;
                    
                    // Actualizar texto de ayuda
                    const profesorSeleccionado = idUsuarioSelect.options[idUsuarioSelect.selectedIndex];
                    const especialidad = profesorSeleccionado.getAttribute('data-especialidad');
                    if (especialidad) {
                        cursoHelp.textContent = `Cursos disponibles para la especialidad: ${especialidad}`;
                    } else {
                        cursoHelp.textContent = 'Cursos disponibles (profesor sin especialidad asignada)';
                    }
                } else {
                    idCursoSelect.innerHTML = '<option value="">No hay cursos disponibles para esta especialidad</option>';
                    idCursoSelect.disabled = true;
                    const profesorSeleccionado = idUsuarioSelect.options[idUsuarioSelect.selectedIndex];
                    const especialidad = profesorSeleccionado.getAttribute('data-especialidad');
                    if (especialidad) {
                        cursoHelp.textContent = `No se encontraron cursos para la especialidad: ${especialidad}`;
                    } else {
                        cursoHelp.textContent = 'No se encontraron cursos disponibles';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                idCursoSelect.innerHTML = '<option value="">Error al cargar cursos</option>';
                idCursoSelect.disabled = true;
                cursoHelp.textContent = 'Error al cargar los cursos. Intente nuevamente.';
            });
    }

    // Función para buscar estudiantes
    function buscarEstudiantes(termino) {
        if (termino.length < 2) {
            listaEstudiantes.innerHTML = `
                <div class="no-results">
                    <i class="fas fa-search fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                    <p>Ingrese al menos 2 caracteres para buscar</p>
                </div>
            `;
            return;
        }

        listaEstudiantes.innerHTML = `
            <div class="no-results">
                <i class="fas fa-spinner fa-spin fa-2x" style="margin-bottom: 10px;"></i>
                <p>Buscando estudiantes...</p>
            </div>
        `;

        fetch(`profesor_curso.php?buscar_estudiantes=1&termino=${encodeURIComponent(termino)}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                return response.json();
            })
            .then(estudiantes => {
                if (estudiantes.length > 0) {
                    let html = '';
                    estudiantes.forEach(estudiante => {
                        html += `
                            <div class="estudiante-item" data-id="${estudiante.id_usuario}">
                                <div class="estudiante-nombre">
                                    ${estudiante.apellido}, ${estudiante.nombre}
                                </div>
                                <div class="estudiante-info">
                                    ${estudiante.tipo_documento}: ${estudiante.numerodocumento} | ${estudiante.genero}
                                </div>
                            </div>
                        `;
                    });
                    listaEstudiantes.innerHTML = html;

                    // Agregar event listeners a los items
                    document.querySelectorAll('.estudiante-item').forEach(item => {
                        item.addEventListener('click', function() {
                            // Remover selección anterior
                            document.querySelectorAll('.estudiante-item').forEach(i => {
                                i.classList.remove('selected');
                            });
                            
                            // Seleccionar actual
                            this.classList.add('selected');
                            estudianteIdInput.value = this.dataset.id;
                            btnAsignarEstudiante.disabled = false;
                        });
                    });
                } else {
                    listaEstudiantes.innerHTML = `
                        <div class="no-results">
                            <i class="fas fa-user-slash fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                            <p>No se encontraron estudiantes que coincidan con "${termino}"</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                listaEstudiantes.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-exclamation-triangle fa-2x" style="margin-bottom: 10px; color: #e74c3c;"></i>
                        <p>Error al buscar estudiantes. Intente nuevamente.</p>
                    </div>
                `;
            });
    }

    // Función para cargar estudiantes del curso
    function cargarEstudiantesCurso(idProfeCurso) {
        const listaEstudiantesCurso = document.getElementById('listaEstudiantesCurso');
        
        listaEstudiantesCurso.innerHTML = `
            <div class="no-results">
                <i class="fas fa-spinner fa-spin fa-2x" style="margin-bottom: 10px;"></i>
                <p>Cargando estudiantes...</p>
            </div>
        `;

        fetch(`profesor_curso.php?get_estudiantes_curso=1&id_profe_curso=${idProfeCurso}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                return response.json();
            })
            .then(estudiantes => {
                if (estudiantes.length > 0) {
                    let html = '';
                    estudiantes.forEach(estudiante => {
                        html += `
                            <div class="estudiante-item-lista">
                                <div class="estudiante-info-lista">
                                    <div class="estudiante-nombre-lista">
                                        ${estudiante.apellido}, ${estudiante.nombre}
                                    </div>
                                    <div class="estudiante-documento-lista">
                                        ${estudiante.tipo_documento}: ${estudiante.numerodocumento}
                                    </div>
                                    <div class="estudiante-fecha-lista">
                                        Fecha de inscripción: ${new Date(estudiante.fecha_inscripcion).toLocaleDateString()}
                                    </div>
                                </div>
                                <div>
                                    <a href="profesor_curso.php?eliminar_estudiante=${estudiante.id_estudiante_curso}" 
                                       class="btn-eliminar" 
                                       onclick="return confirm('¿Está seguro de eliminar a este estudiante del curso?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>
                        `;
                    });
                    listaEstudiantesCurso.innerHTML = html;
                } else {
                    listaEstudiantesCurso.innerHTML = `
                        <div class="no-results">
                            <i class="fas fa-user-slash fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                            <p>No hay estudiantes asignados a este curso</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                listaEstudiantesCurso.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-exclamation-triangle fa-2x" style="margin-bottom: 10px; color: #e74c3c;"></i>
                        <p>Error al cargar los estudiantes. Intente nuevamente.</p>
                    </div>
                `;
            });
    }

    // Evento cuando cambia la selección del profesor
    idUsuarioSelect.addEventListener('change', function() {
        const idUsuario = this.value;
        cargarCursosPorEspecialidad(idUsuario);
        btnGuardar.disabled = true;
    });

    // Habilitar botón guardar cuando se seleccione un curso
    idCursoSelect.addEventListener('change', function() {
        btnGuardar.disabled = !this.value;
    });

    // Buscar estudiantes cuando se escribe en el buscador
    let searchTimeout;
    buscarEstudianteInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const termino = this.value.trim();
        
        searchTimeout = setTimeout(() => {
            buscarEstudiantes(termino);
        }, 500);
    });

    // Eliminar asignación profesor-curso
    document.querySelectorAll('.btn-eliminar').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            let id = this.dataset.id;
            Swal.fire({
                title: "¿Eliminar?",
                text: "No podrás deshacer esta acción",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#e74c3c",
                cancelButtonColor: "#95a5a6",
                confirmButtonText: "Sí, eliminar"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "?eliminar=" + id;
                }
            });
        });
    });

    // Modal Agregar Profesor a Curso
    const modalAgregar = document.getElementById('modalAgregarOverlay');
    document.getElementById('btnAbrirModal').onclick = () => {
        modalAgregar.classList.add('active');
        idUsuarioSelect.value = '';
        idCursoSelect.innerHTML = '<option value="">Primero seleccione un profesor</option>';
        idCursoSelect.disabled = true;
        btnGuardar.disabled = true;
        cursoHelp.textContent = 'Los cursos se filtrarán según la especialidad del profesor seleccionado';
    };
    
    document.getElementById('btnCerrarModal').onclick = () => modalAgregar.classList.remove('active');
    document.getElementById('btnCancelar').onclick = () => modalAgregar.classList.remove('active');

    // Modal Agregar Estudiante
    const modalEstudiante = document.getElementById('modalEstudianteOverlay');
    document.getElementById('btnCerrarEstudiante').onclick = () => {
        modalEstudiante.classList.remove('active');
        // Resetear formulario
        buscarEstudianteInput.value = '';
        estudianteIdInput.value = '';
        btnAsignarEstudiante.disabled = true;
        listaEstudiantes.innerHTML = `
            <div class="no-results">
                <i class="fas fa-search fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                <p>Ingrese un término de búsqueda para ver los estudiantes</p>
            </div>
        `;
    };
    
    document.getElementById('btnCancelarEstudiante').onclick = () => {
        modalEstudiante.classList.remove('active');
        // Resetear formulario
        buscarEstudianteInput.value = '';
        estudianteIdInput.value = '';
        btnAsignarEstudiante.disabled = true;
        listaEstudiantes.innerHTML = `
            <div class="no-results">
                <i class="fas fa-search fa-2x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                <p>Ingrese un término de búsqueda para ver los estudiantes</p>
            </div>
        `;
    };

    // Botón Agregar Estudiante
    document.querySelectorAll('.btn-estudiante').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const idProfeCurso = this.dataset.id;
            const profesor = this.dataset.profesor;
            const curso = this.dataset.curso;
            
            // Llenar los datos en el modal
            document.getElementById('id_profe_curso').value = idProfeCurso;
            document.getElementById('info_profesor_curso').textContent = `Profesor: ${profesor} - Curso: ${curso}`;
            
            // Abrir modal
            modalEstudiante.classList.add('active');
        });
    });

    // Modal Ver Estudiantes
    const modalVerEstudiantes = document.getElementById('modalVerEstudiantesOverlay');
    document.getElementById('btnCerrarVerEstudiantes').onclick = () => modalVerEstudiantes.classList.remove('active');
    document.getElementById('btnCerrarVerEstudiantesFooter').onclick = () => modalVerEstudiantes.classList.remove('active');

    // Botón Ver Estudiantes
    document.querySelectorAll('.btn-ver-estudiantes').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const idProfeCurso = this.dataset.id;
            const profesor = this.dataset.profesor;
            const curso = this.dataset.curso;
            
            // Llenar los datos en el modal
            document.getElementById('info_ver_estudiantes').textContent = `Profesor: ${profesor} - Curso: ${curso}`;
            
            // Cargar estudiantes del curso
            cargarEstudiantesCurso(idProfeCurso);
            
            // Abrir modal
            modalVerEstudiantes.classList.add('active');
        });
    });
});
</script>
</body>
</html>
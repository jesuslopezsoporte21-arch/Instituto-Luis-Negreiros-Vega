<?php
session_start();
require_once("conexion/bd.php");

// Verificar si el usuario está logueado y es docente
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Obtener información del usuario actual
$usuario_id = $_SESSION['usuario_id'];
$sql = "SELECT u.*, r.nombre as rol 
        FROM usuarios u 
        INNER JOIN roles r ON u.id_rol = r.id_rol 
        WHERE u.id_usuario = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

// Verificar que sea docente
if ($usuario['rol'] != 'Docente') {
    header("Location: index.php");
    exit;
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

// Obtener cursos del profesor
$cursos_profesor = [];
$sql_cursos = "SELECT DISTINCT c.id_curso, c.nombre, c.descripcion 
               FROM cursos c
               INNER JOIN profesor_curso pc ON c.id_curso = pc.id_curso
               WHERE pc.id_usuario = ?
               AND c.estado = 'Activo'
               ORDER BY c.nombre";
$stmt_cursos = $conex->prepare($sql_cursos);
$stmt_cursos->bind_param("i", $usuario_id);
$stmt_cursos->execute();
$result_cursos = $stmt_cursos->get_result();

if ($result_cursos) {
    while ($curso = $result_cursos->fetch_assoc()) {
        $cursos_profesor[] = $curso;
    }
}

// Obtener estudiantes según el curso seleccionado
$estudiantes = [];
$curso_seleccionado = null;

if (isset($_GET['curso_id']) && !empty($_GET['curso_id'])) {
    $curso_id = intval($_GET['curso_id']);
    $curso_seleccionado = $curso_id;
    
    // Obtener información del curso seleccionado
    $sql_curso_info = "SELECT * FROM cursos WHERE id_curso = ?";
    $stmt_curso_info = $conex->prepare($sql_curso_info);
    $stmt_curso_info->bind_param("i", $curso_id);
    $stmt_curso_info->execute();
    $curso_info = $stmt_curso_info->get_result()->fetch_assoc();
    
    // Obtener estudiantes del curso
    $sql_estudiantes = "SELECT u.id_usuario, u.nombre, u.apellido, u.telefono, u.numerodocumento, 
                        u.correo, u.foto, u.estado, u.direccion,
                        g.nombre as genero,
                        ec.fecha_inscripcion,
                        pc.id_profe_curso
                        FROM usuarios u
                        INNER JOIN estudiante_curso ec ON u.id_usuario = ec.id_usuario
                        INNER JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
                        INNER JOIN genero g ON u.id_genero = g.id_genero
                        WHERE pc.id_curso = ? 
                        AND pc.id_usuario = ?
                        AND u.estado = 'Activo'
                        ORDER BY u.apellido, u.nombre";
    $stmt_estudiantes = $conex->prepare($sql_estudiantes);
    $stmt_estudiantes->bind_param("ii", $curso_id, $usuario_id);
    $stmt_estudiantes->execute();
    $result_estudiantes = $stmt_estudiantes->get_result();
    
    if ($result_estudiantes) {
        while ($estudiante = $result_estudiantes->fetch_assoc()) {
            $estudiantes[] = $estudiante;
        }
    }
}

// Generar PDF si se solicita
if (isset($_GET['generar_pdf']) && isset($_GET['curso_id'])) {
    require_once 'tcpdf/TCPDF-main/tcpdf.php';
    
    $curso_id_pdf = intval($_GET['curso_id']);
    
    // Obtener información del curso
    $sql_curso_pdf = "SELECT * FROM cursos WHERE id_curso = ?";
    $stmt_curso_pdf = $conex->prepare($sql_curso_pdf);
    $stmt_curso_pdf->bind_param("i", $curso_id_pdf);
    $stmt_curso_pdf->execute();
    $curso_pdf = $stmt_curso_pdf->get_result()->fetch_assoc();
    
    // Obtener estudiantes para el PDF
    $sql_estudiantes_pdf = "SELECT u.id_usuario, u.nombre, u.apellido, u.telefono, u.numerodocumento, 
                           u.correo, u.estado, u.direccion,
                           g.nombre as genero,
                           ec.fecha_inscripcion
                           FROM usuarios u
                           INNER JOIN estudiante_curso ec ON u.id_usuario = ec.id_usuario
                           INNER JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
                           INNER JOIN genero g ON u.id_genero = g.id_genero
                           WHERE pc.id_curso = ? 
                           AND pc.id_usuario = ?
                           AND u.estado = 'Activo'
                           ORDER BY u.apellido, u.nombre";
    $stmt_estudiantes_pdf = $conex->prepare($sql_estudiantes_pdf);
    $stmt_estudiantes_pdf->bind_param("ii", $curso_id_pdf, $usuario_id);
    $stmt_estudiantes_pdf->execute();
    $result_estudiantes_pdf = $stmt_estudiantes_pdf->get_result();
    
    $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Sistema Colegio');
    $pdf->SetTitle('Lista de Estudiantes - ' . $curso_pdf['nombre']);
    $pdf->SetMargins(15, 25, 15);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 25);
    $pdf->AddPage();
    
    $logo = (file_exists($configuracion['logo'])) ? $configuracion['logo'] : '';
    $titulo = 'LISTA DE ESTUDIANTES - ' . strtoupper($curso_pdf['nombre']);
    $fecha = date('d/m/Y H:i:s');
    $profesor = $usuario['nombre'] . ' ' . $usuario['apellido'];
    
    $html = '
    <style>
        table { border-collapse: collapse; width: 100%; margin: 0 auto; }
        th { background-color: #2c3e50; color: white; font-weight: bold; padding: 8px; border: 1px solid #ddd; }
        td { padding: 6px; border: 1px solid #ddd; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { text-align: right; margin-top: 20px; font-size: 10px; color: #666; }
        .info { margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px; }
    </style>
    
    <div class="header">
        <h1>'.$titulo.'</h1>
        <div class="info">
            <p><strong>Profesor:</strong> '.$profesor.'</p>
            <p><strong>Fecha de generación:</strong> '.$fecha.'</p>
            <p><strong>Total de estudiantes:</strong> '.$result_estudiantes_pdf->num_rows.'</p>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nombres</th>
                <th>Apellidos</th>
                <th>Documento</th>
                <th>Teléfono</th>
                <th>Correo</th>
                <th>Género</th>
                <th>Fecha Inscripción</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>';
    
    $contador = 1;
    while ($fila = $result_estudiantes_pdf->fetch_assoc()) {
        $html .= '
            <tr>
                <td>'.$contador.'</td>
                <td>'.$fila["nombre"].'</td>
                <td>'.$fila["apellido"].'</td>
                <td>'.$fila["numerodocumento"].'</td>
                <td>'.$fila["telefono"].'</td>
                <td>'.$fila["correo"].'</td>
                <td>'.$fila["genero"].'</td>
                <td>'.date('d/m/Y', strtotime($fila["fecha_inscripcion"])).'</td>
                <td>'.$fila["estado"].'</td>
            </tr>';
        $contador++;
    }
    
    $html .= '
        </tbody>
    </table>
    
    <div class="footer">
        <p>Sistema de Gestión Académica - '.$configuracion['nombre'].'</p>
    </div>';
    
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('estudiantes_'.$curso_pdf['nombre'].'_'.date('Ymd_His').'.pdf', 'D');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Estudiantes</title>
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

        /* ====== TABLA ====== */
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

        /* Botones acciones */
        .btn-eliminar, .btn-editar, .btn-estado, .btn-ver {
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
        }

        .btn-eliminar {
            color: var(--danger);
        }

        .btn-eliminar:hover {
            background: rgba(231, 76, 60, 0.1);
            transform: scale(1.1);
        }

        .btn-editar {
            color: var(--secondary);
        }

        .btn-editar:hover {
            background: rgba(52, 152, 219, 0.1);
            transform: scale(1.1);
        }

        .btn-estado {
            color: var(--warning);
        }

        .btn-estado:hover {
            background: rgba(243, 156, 18, 0.1);
            transform: scale(1.1);
        }
        
        .btn-ver {
            color: var(--success);
        }

        .btn-ver:hover {
            background: rgba(46, 204, 113, 0.1);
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
        
        /* Select de cursos */
        .curso-selector {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .curso-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .curso-group {
            display: flex;
            flex-direction: column;
        }

        .curso-label {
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

        .btn-filtro {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-filtro:hover {
            background: #2980b9;
        }

        .btn-reporte {
            background: var(--warning);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-reporte:hover {
            background: #e67e22;
        }

        .info-curso {
            background: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--secondary);
        }

        .info-curso h3 {
            color: var(--primary);
            margin-bottom: 10px;
        }

        .info-curso p {
            margin-bottom: 5px;
            color: var(--dark);
        }

        /* Botón descargar */
        .btn-descargar {
            background: var(--success);
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            margin-top: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-descargar:hover {
            background: #2ecc71;
            transform: translateY(-2px);
        }

        .user-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--secondary);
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
            
            .sidebar ul li a span {
                display: none;
            }
            
            .header {
                left: 80px;
            }
            
            .main-content {
                margin-left: 100px;
            }
            
            .curso-form {
                grid-template-columns: 1fr;
            }
        }
        
        .table-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-container table {
            min-width: 1200px;
            border-collapse: collapse;
            width: 100%;
        }

        .table-container th,
        .table-container td {
            padding: 8px 12px;
            text-align: center;
            white-space: nowrap;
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
        <div class="page-title">Mis Estudiantes</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Gestión de Mis Estudiantes</h1>
            
            <!-- Selector de curso -->
            <div class="curso-selector">
                <form method="GET" class="curso-form">
                    <div class="curso-group">
                        <label class="curso-label">Seleccionar Curso:</label>
                        <select name="curso_id" class="form-select" required>
                            <option value="">-- Seleccione un curso --</option>
                            <?php foreach ($cursos_profesor as $curso): ?>
                                <option value="<?= $curso['id_curso']; ?>" 
                                    <?= ($curso_seleccionado == $curso['id_curso']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($curso['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="curso-group">
                        <button type="submit" class="btn-filtro">
                            <i class="fas fa-search"></i> Buscar Estudiantes
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (isset($curso_info) && $curso_seleccionado): ?>
                <!-- Información del curso seleccionado -->
                <div class="info-curso">
                    <h3><?= htmlspecialchars($curso_info['nombre']); ?></h3>
                    <p><strong>Descripción:</strong> <?= htmlspecialchars($curso_info['descripcion']); ?></p>
                    <p><strong>Total de estudiantes:</strong> <?= count($estudiantes); ?></p>
                    
                    <!-- Botón para descargar PDF -->
                    <a href="?generar_pdf=1&curso_id=<?= $curso_seleccionado; ?>" class="btn-reporte" target="_blank">
                        <i class="fas fa-file-pdf"></i> Descargar Lista en PDF
                    </a>
                </div>
                
                <!-- Tabla de estudiantes -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Foto</th>
                                <th>Nombres</th>
                                <th>Apellidos</th>
                                <th>Documento</th>
                                <th>Teléfono</th>
                                <th>Correo</th>
                                <th>Género</th>
                                <th>Fecha Inscripción</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($estudiantes) > 0): ?>
                                <?php $contador = 1; ?>
                                <?php foreach ($estudiantes as $estudiante): ?>
                                    <tr>
                                        <td><?= $contador++; ?></td>
                                        <td>
                                            <img src="fotos_usuarios/<?= $estudiante['foto']; ?>" alt="Foto" class="user-photo">
                                        </td>
                                        <td><?= htmlspecialchars($estudiante['nombre']); ?></td>
                                        <td><?= htmlspecialchars($estudiante['apellido']); ?></td>
                                        <td><?= htmlspecialchars($estudiante['numerodocumento']); ?></td>
                                        <td><?= htmlspecialchars($estudiante['telefono']); ?></td>
                                        <td><?= htmlspecialchars($estudiante['correo']); ?></td>
                                        <td><?= htmlspecialchars($estudiante['genero']); ?></td>
                                        <td><?= date('d/m/Y', strtotime($estudiante['fecha_inscripcion'])); ?></td>
                                        <td>
                                            <span class="badge <?= $estudiante['estado'] == 'Activo' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?= $estudiante['estado']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="#" class="btn-ver" data-id="<?= $estudiante['id_usuario']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                           
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11" class="no-records">NO HAY ESTUDIANTES INSCRITOS EN ESTE CURSO</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif (isset($_GET['curso_id']) && empty($estudiantes)): ?>
                <div class="no-records">
                    <i class="fas fa-users-slash" style="font-size: 3rem; margin-bottom: 15px;"></i>
                    <h3>No hay estudiantes inscritos en este curso</h3>
                    <p>Los estudiantes aparecerán aquí una vez que se inscriban en el curso.</p>
                </div>
            <?php else: ?>
                <div class="no-records">
                    <i class="fas fa-book-open" style="font-size: 3rem; margin-bottom: 15px;"></i>
                    <h3>Seleccione un curso</h3>
                    <p>Por favor, seleccione un curso de la lista para ver los estudiantes inscritos.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ver Estudiante -->
    <div class="modal-overlay" id="modalVerOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Información del Estudiante</h3>
                <button type="button" class="modal-close" id="btnCerrarVer">&times;</button>
            </div>
            <div class="modal-body">
                <div class="user-card" id="userCardContent">
                    <!-- Contenido generado por JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCerrarVerFooter">Cerrar</button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal Ver
        const modalVer = document.getElementById('modalVerOverlay');
        document.getElementById('btnCerrarVer').onclick = () => modalVer.classList.remove('active');
        document.getElementById('btnCerrarVerFooter').onclick = () => modalVer.classList.remove('active');

        // Botón Ver Estudiante
        document.querySelectorAll('.btn-ver').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                
                // Obtener datos del estudiante mediante AJAX
                fetch(`obtener/obtener_usuario.php?id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        // Construir el contenido de la tarjeta
                        const userCardContent = `
                            <img src="fotos_usuarios/${data.foto}" alt="Foto del estudiante" class="user-card-photo">
                            <h2 class="user-card-name">${data.nombre} ${data.apellido}</h2>
                            
                            <div class="user-card-details">
                                <div class="user-card-detail">
                                    <span class="user-card-label">Tipo de Documento:</span>
                                    <span class="user-card-value">${data.tipo_documento}</span>
                                </div>
                                <div class="user-card-detail">
                                    <span class="user-card-label">Número de Documento:</span>
                                    <span class="user-card-value">${data.numerodocumento}</span>
                                </div>
                                <div class="user-card-detail">
                                    <span class="user-card-label">Correo Institucional:</span>
                                    <span class="user-card-value">${data.correo}</span>
                                </div>
                                <div class="user-card-detail">
                                    <span class="user-card-label">Teléfono:</span>
                                    <span class="user-card-value">${data.telefono}</span>
                                </div>
                                <div class="user-card-detail">
                                    <span class="user-card-label">Género:</span>
                                    <span class="user-card-value">${data.genero}</span>
                                </div>
                                <div class="user-card-detail">
                                    <span class="user-card-label">Estado:</span>
                                    <span class="user-card-value">${data.estado}</span>
                                </div>
                                <div class="user-card-detail user-card-full">
                                    <span class="user-card-label">Dirección:</span>
                                    <span class="user-card-value">${data.direccion || 'No especificada'}</span>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('userCardContent').innerHTML = userCardContent;
                        modalVer.classList.add('active');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({ 
                            icon: "error", 
                            title: "Error", 
                            text: "No se pudo cargar la información del estudiante" 
                        });
                    });
            });
        });

        // Estilos adicionales para la tarjeta de usuario (copiados del código anterior)
        const style = document.createElement('style');
        style.textContent = `
            .user-card {
                text-align: center;
                padding: 20px;
            }
            
            .user-card-photo {
                width: 150px;
                height: 150px;
                border-radius: 50%;
                object-fit: cover;
                border: 4px solid var(--secondary);
                margin: 0 auto 20px;
            }
            
            .user-card-name {
                font-size: 1.8rem;
                color: var(--primary);
                margin-bottom: 10px;
            }
            
            .user-card-details {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
                margin-top: 20px;
            }
            
            .user-card-detail {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                text-align: left;
            }
            
            .user-card-label {
                font-weight: 600;
                color: var(--primary);
                margin-bottom: 5px;
                display: block;
            }
            
            .user-card-value {
                color: var(--dark);
            }
            
            .user-card-full {
                grid-column: 1 / span 2;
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
        `;
        document.head.appendChild(style);
    });
    </script>
</body>
</html>
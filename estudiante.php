<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// Crear carpeta para fotos si no existe
if (!file_exists('fotos_usuarios')) {
    mkdir('fotos_usuarios', 0777, true);
}

// --- Insertar registro ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["nombre"]) && !isset($_POST["edit_id"])) {
    $nombre = $_POST["nombre"];
    $apellido = $_POST["apellido"];
    $id_genero = intval($_POST["id_genero"]);
    $telefono = $_POST["telefono"];
    $id_tipo = intval($_POST["id_tipo"]);
    $numerodocumento = $_POST["numerodocumento"];
    $direccion = $_POST["direccion"];
    $correo = $numerodocumento . "@iestpcolegio.edu.pe";
    $contrasena = password_hash($_POST["contrasena"], PASSWORD_DEFAULT);
    $id_rol = intval($_POST["id_rol"]);
    $estado = isset($_POST["estado"]) ? $_POST["estado"] : 'Activo';
    
    // Manejar especialidad - solo para docentes (rol 2)
    $id_especialidad = null;
    if ($id_rol == 2 && isset($_POST["id_especialidad"]) && !empty($_POST["id_especialidad"])) {
        $id_especialidad = intval($_POST["id_especialidad"]);
    }
    
    // Validaciones de documento
    $tipo_doc_stmt = $conex->prepare("SELECT nombre FROM tipodocumento WHERE id_tipo = ?");
    $tipo_doc_stmt->bind_param("i", $id_tipo);
    $tipo_doc_stmt->execute();
    $tipo_doc_result = $tipo_doc_stmt->get_result();
    $tipo_doc_row = $tipo_doc_result->fetch_assoc();
    $nombre_tipo_doc = strtolower($tipo_doc_row['nombre']);
    
    if (strpos($nombre_tipo_doc, 'dni') !== false && strlen($numerodocumento) != 8) {
        header("Location: estudiante.php?respuesta=error_dni");
        exit;
    }
    
    if (strpos($nombre_tipo_doc, 'dni') === false && strlen($numerodocumento) != 11) {
        header("Location: estudiante.php?respuesta=error_otro_documento");
        exit;
    }
    
    if (strlen($telefono) != 9) {
        header("Location: estudiante.php?respuesta=error_telefono");
        exit;
    }
    
    // Verificar si ya existe el documento
    $check_stmt = $conex->prepare("SELECT id_usuario FROM usuarios WHERE id_tipo = ? AND numerodocumento = ?");
    $check_stmt->bind_param("is", $id_tipo, $numerodocumento);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        header("Location: estudiante.php?respuesta=error_documento_existente");
        exit;
    }
    
    // Procesar foto
    $foto = "default.png";
    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] == 0) {
        $extension = pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION);
        $foto = uniqid() . "." . $extension;
        move_uploaded_file($_FILES["foto"]["tmp_name"], "fotos_usuarios/" . $foto);
    }
    
    // Insertar con o sin especialidad
    if ($id_especialidad) {
        $stmt = $conex->prepare("INSERT INTO usuarios(nombre, apellido, id_genero, telefono, id_tipo, numerodocumento, direccion, correo, contraseña, id_rol, id_especialidad, estado, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisissssiiss", $nombre, $apellido, $id_genero, $telefono, $id_tipo, $numerodocumento, $direccion, $correo, $contrasena, $id_rol, $id_especialidad, $estado, $foto);
    } else {
        $stmt = $conex->prepare("INSERT INTO usuarios(nombre, apellido, id_genero, telefono, id_tipo, numerodocumento, direccion, correo, contraseña, id_rol, estado, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisissssiss", $nombre, $apellido, $id_genero, $telefono, $id_tipo, $numerodocumento, $direccion, $correo, $contrasena, $id_rol, $estado, $foto);
    }
    
    if ($stmt->execute()) {
        header("Location: estudiante.php?respuesta=success");
    } else {
        header("Location: estudiante.php?respuesta=error");
    }
    $stmt->close();
    exit;
}

// --- Editar registro ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["edit_id"])) {
    $id = intval($_POST["edit_id"]);
    $nombre = $_POST["edit_nombre"];
    $apellido = $_POST["edit_apellido"];
    $id_genero = intval($_POST["edit_id_genero"]);
    $telefono = $_POST["edit_telefono"];
    $id_tipo = intval($_POST["edit_id_tipo"]);
    $numerodocumento = $_POST["edit_numerodocumento"];
    $direccion = $_POST["edit_direccion"];
    $id_rol = intval($_POST["edit_id_rol"]);
    $estado = isset($_POST["edit_estado"]) ? $_POST["edit_estado"] : 'Activo';
    
    // Manejar especialidad - solo para docentes (rol 2)
    // Si el rol NO es docente (2), forzar id_especialidad a NULL
    $id_especialidad = null;
    if ($id_rol == 2 && isset($_POST["edit_id_especialidad"]) && !empty($_POST["edit_id_especialidad"])) {
        $id_especialidad = intval($_POST["edit_id_especialidad"]);
    }
    // Si el rol no es docente, asegurarnos de que id_especialidad sea NULL
    else if ($id_rol != 2) {
        $id_especialidad = null;
    }
    
    // Validaciones
    if (strlen($telefono) != 9) {
        header("Location: estudiante.php?respuesta=error_telefono");
        exit;
    }
    
    // Obtener la foto actual
    $current_foto_stmt = $conex->prepare("SELECT foto FROM usuarios WHERE id_usuario = ?");
    $current_foto_stmt->bind_param("i", $id);
    $current_foto_stmt->execute();
    $current_foto_result = $current_foto_stmt->get_result();
    $current_foto_row = $current_foto_result->fetch_assoc();
    $current_foto = $current_foto_row['foto'];
    
    // Procesar nueva foto
    $foto = $current_foto;
    if (isset($_FILES["edit_foto"]) && $_FILES["edit_foto"]["error"] == 0) {
        if ($current_foto != "default.png" && file_exists("fotos_usuarios/" . $current_foto)) {
            unlink("fotos_usuarios/" . $current_foto);
        }
        
        $extension = pathinfo($_FILES["edit_foto"]["name"], PATHINFO_EXTENSION);
        $foto = uniqid() . "." . $extension;
        move_uploaded_file($_FILES["edit_foto"]["tmp_name"], "fotos_usuarios/" . $foto);
    }
    
    // Actualizar con o sin contraseña y especialidad
    if (!empty($_POST["edit_contrasena"])) {
        $contrasena = password_hash($_POST["edit_contrasena"], PASSWORD_DEFAULT);
        
        if ($id_especialidad !== null) {
            $stmt = $conex->prepare("UPDATE usuarios SET nombre=?, apellido=?, id_genero=?, telefono=?, direccion=?, contraseña=?, id_rol=?, id_especialidad=?, estado=?, foto=? WHERE id_usuario=?");
            $stmt->bind_param("ssissssiisi", $nombre, $apellido, $id_genero, $telefono, $direccion, $contrasena, $id_rol, $id_especialidad, $estado, $foto, $id);
        } else {
            $stmt = $conex->prepare("UPDATE usuarios SET nombre=?, apellido=?, id_genero=?, telefono=?, direccion=?, contraseña=?, id_rol=?, id_especialidad=NULL, estado=?, foto=? WHERE id_usuario=?");
            $stmt->bind_param("ssissssissi", $nombre, $apellido, $id_genero, $telefono, $direccion, $contrasena, $id_rol, $estado, $foto, $id);
        }
    } else {
        if ($id_especialidad !== null) {
            $stmt = $conex->prepare("UPDATE usuarios SET nombre=?, apellido=?, id_genero=?, telefono=?, direccion=?, id_rol=?, id_especialidad=?, estado=?, foto=? WHERE id_usuario=?");
            $stmt->bind_param("ssissiissi", $nombre, $apellido, $id_genero, $telefono, $direccion, $id_rol, $id_especialidad, $estado, $foto, $id);
        } else {
            $stmt = $conex->prepare("UPDATE usuarios SET nombre=?, apellido=?, id_genero=?, telefono=?, direccion=?, id_rol=?, id_especialidad=NULL, estado=?, foto=? WHERE id_usuario=?");
            $stmt->bind_param("ssississi", $nombre, $apellido, $id_genero, $telefono, $direccion, $id_rol, $estado, $foto, $id);
        }
    }
    
    if ($stmt->execute()) {
        header("Location: estudiante.php?respuesta=updated");
    } else {
        error_log("Error en edición: " . $stmt->error);
        header("Location: estudiante.php?respuesta=error&detalle=" . urlencode($stmt->error));
    }
    $stmt->close();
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

// --- Eliminar registro ---
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    $foto_stmt = $conex->prepare("SELECT foto FROM usuarios WHERE id_usuario = ?");
    $foto_stmt->bind_param("i", $id);
    $foto_stmt->execute();
    $foto_result = $foto_stmt->get_result();
    $foto_row = $foto_result->fetch_assoc();
    
    if ($foto_row['foto'] != "default.png" && file_exists("fotos_usuarios/" . $foto_row['foto'])) {
        unlink("fotos_usuarios/" . $foto_row['foto']);
    }
    
    $conex->query("DELETE FROM usuarios WHERE id_usuario=$id");
    header("Location: estudiante.php?respuesta=deleted");
    exit;
}

// --- Cambiar estado ---
if (isset($_GET['cambiar_estado'])) {
    $id = intval($_GET['cambiar_estado']);
    
    $estado_stmt = $conex->prepare("SELECT estado FROM usuarios WHERE id_usuario = ?");
    $estado_stmt->bind_param("i", $id);
    $estado_stmt->execute();
    $estado_result = $estado_stmt->get_result();
    $estado_row = $estado_result->fetch_assoc();
    
    $nuevo_estado = ($estado_row['estado'] == 'Activo') ? 'Inactivo' : 'Activo';
    
    $update_stmt = $conex->prepare("UPDATE usuarios SET estado = ? WHERE id_usuario = ?");
    $update_stmt->bind_param("si", $nuevo_estado, $id);
    $update_stmt->execute();
    
    header("Location: estudiante.php?respuesta=estado_cambiado");
    exit;
}

// --- Configuración de paginación ---
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// --- Filtros y búsqueda ---
$where_conditions = [];
$params = [];
$types = '';

if (isset($_GET['filtro_estado']) && $_GET['filtro_estado'] !== '') {
    $where_conditions[] = "u.estado = ?";
    $params[] = $_GET['filtro_estado'];
    $types .= 's';
}

if (isset($_GET['filtro_rol']) && $_GET['filtro_rol'] !== '') {
    $where_conditions[] = "u.id_rol = ?";
    $params[] = (int)$_GET['filtro_rol'];
    $types .= 'i';
}

if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $busqueda = "%" . $_GET['busqueda'] . "%";
    $where_conditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR u.numerodocumento LIKE ? OR u.correo LIKE ?)";
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $types .= 'ssss';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Consulta para el total de registros
$sql_count = "SELECT COUNT(*) as total 
              FROM usuarios u 
              INNER JOIN genero g ON u.id_genero = g.id_genero 
              INNER JOIN roles r ON u.id_rol = r.id_rol 
              INNER JOIN tipodocumento t ON u.id_tipo = t.id_tipo 
              LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad 
              $where_sql";

$stmt_count = $conex->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_registros = $result_count->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta principal con paginación - Mostrar "No aplica" para roles que no son docente
$sql = "SELECT u.*, g.nombre as genero, r.nombre as rol, t.nombre as tipo_documento, 
               e.nombre as especialidad, e.id_especialidad,
               CASE 
                   WHEN u.id_rol != 2 THEN 'No aplica' 
                   ELSE e.nombre 
               END as especialidad_display
        FROM usuarios u 
        INNER JOIN genero g ON u.id_genero = g.id_genero 
        INNER JOIN roles r ON u.id_rol = r.id_rol 
        INNER JOIN tipodocumento t ON u.id_tipo = t.id_tipo 
        LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad 
        $where_sql
        ORDER BY u.id_usuario DESC 
        LIMIT ?, ?";

$params[] = $offset;
$params[] = $registros_por_pagina;
$types .= 'ii';

$stmt = $conex->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();

// Obtener datos para los selects
$generos = $conex->query("SELECT * FROM genero ORDER BY nombre");
$roles = $conex->query("SELECT * FROM roles ORDER BY nombre");
$tipos_documento = $conex->query("SELECT * FROM tipodocumento ORDER BY nombre");
$especialidades = $conex->query("SELECT * FROM especialidad WHERE estado = 'Activo' ORDER BY nombre");

// Generar PDF si se solicita
if (isset($_GET['generar_pdf'])) {
    require_once 'tcpdf/TCPDF-main/tcpdf.php';
    
    $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Sistema Colegio');
    $pdf->SetTitle('Reporte de Usuarios');
    $pdf->SetMargins(15, 25, 15);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 25);
    $pdf->AddPage();
    
    $logo = (file_exists($configuracion['logo'])) ? $configuracion['logo'] : '';
    $titulo = 'REPORTE DE USUARIOS - ' . strtoupper($configuracion['nombre']);
    $fecha = date('d/m/Y H:i:s');
    
    $html = '
    <style>
        table { border-collapse: collapse; width: 100%; margin: 0 auto; }
        th { background-color: #2c3e50; color: white; font-weight: bold; padding: 8px; border: 1px solid #ddd; }
        td { padding: 6px; border: 1px solid #ddd; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { text-align: right; margin-top: 20px; font-size: 10px; color: #666; }
    </style>
    
    <div class="header">
        <h1>'.$titulo.'</h1>
        <p>Fecha de generación: '.$fecha.'</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Apellido</th>
                <th>Género</th>
                <th>Teléfono</th>
                <th>Tipo Doc.</th>
                <th>N° Doc.</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Especialidad</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>';
    
    $sql_pdf = "SELECT u.*, g.nombre as genero, r.nombre as rol, t.nombre as tipo_documento, 
                       CASE 
                           WHEN u.id_rol != 2 THEN 'No aplica' 
                           ELSE e.nombre 
                       END as especialidad
                FROM usuarios u 
                INNER JOIN genero g ON u.id_genero = g.id_genero 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                INNER JOIN tipodocumento t ON u.id_tipo = t.id_tipo 
                LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad 
                $where_sql
                ORDER BY u.id_usuario DESC";
    
    $stmt_pdf = $conex->prepare($sql_pdf);
    if (!empty($where_conditions)) {
        $params_pdf = array_slice($params, 0, count($params) - 2);
        $types_pdf = substr($types, 0, -2);
        $stmt_pdf->bind_param($types_pdf, ...$params_pdf);
    }
    $stmt_pdf->execute();
    $resultado_pdf = $stmt_pdf->get_result();
    
    while ($fila = $resultado_pdf->fetch_assoc()) {
        $html .= '
            <tr>
                <td>'.$fila["id_usuario"].'</td>
                <td>'.$fila["nombre"].'</td>
                <td>'.$fila["apellido"].'</td>
                <td>'.$fila["genero"].'</td>
                <td>'.$fila["telefono"].'</td>
                <td>'.$fila["tipo_documento"].'</td>
                <td>'.$fila["numerodocumento"].'</td>
                <td>'.$fila["correo"].'</td>
                <td>'.$fila["rol"].'</td>
                <td>'.$fila["especialidad"].'</td>
                <td>'.$fila["estado"].'</td>
            </tr>';
    }
    
    $html .= '
        </tbody>
    </table>
    
    <div class="footer">
        <p>Total de registros: '.$total_registros.'</p>
    </div>';
    
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('reporte_usuarios_'.date('Ymd_His').'.pdf', 'D');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    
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
        
        /* Botón agregar */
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
.especialidad-container {
            display: none;
        }
        .especialidad-container.visible {
            display: block;
        }
        .btn-agregar i {
            margin-right: 8px;
        }

        .btn-agregar:hover {
            background: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(39, 174, 96, 0.4);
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

        .form-input, .form-select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-input:focus, .form-select:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-col {
            flex: 1;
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

        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary);
            margin: 0 auto 15px;
            display: block;
        }

        .photo-preview {
            text-align: center;
            margin-bottom: 15px;
        }

        /* Switch de estado */
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--accent);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .switch-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Estilos para el modal de vista */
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
        
        /* Iconos para mostrar/ocultar contraseña */
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--gray);
        }
        
        .toggle-password:hover {
            color: var(--secondary);
        }
        
        /* Botón descargar */
        .btn-descargar {
            background: var(--secondary);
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
            background: #2980b9;
            transform: translateY(-2px);
        }

        /* Filtros y búsqueda */
        .filtros-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filtro-group {
            display: flex;
            flex-direction: column;
        }

        .filtro-label {
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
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
        }

        .btn-reporte:hover {
            background: #e67e22;
        }

        /* Paginación */
        .paginacion {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 8px;
        }

        .pagina-item {
            display: inline-block;
        }

        .pagina-link {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            color: var(--secondary);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagina-link:hover {
            background: var(--secondary);
            color: white;
        }

        .pagina-link.active {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }

        .pagina-link.disabled {
            color: #ccc;
            pointer-events: none;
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
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .user-card-details {
                grid-template-columns: 1fr;
            }
            
            .user-card-full {
                grid-column: 1;
            }
            
            .filtros-form {
                grid-template-columns: 1fr;
            }
        }
        
        .table-container {
            width: 100%;
            overflow-x: auto;   /* Activa el scroll horizontal */
            -webkit-overflow-scrolling: touch; /* Desplazamiento suave en móviles */
        }

        .table-container table {
            min-width: 1200px;  /* Ajusta este valor según la cantidad de columnas */
            border-collapse: collapse;
            width: 100%;
        }

        .table-container th,
        .table-container td {
            padding: 8px 12px;
            text-align: center;
            white-space: nowrap; /* Evita que el texto se parta en varias líneas */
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
        <div class="page-title">Gestión de Usuarios</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Gestión de Usuarios</h1>
            
            <!-- Filtros y búsqueda -->
            <div class="filtros-container">
                <form method="GET" class="filtros-form">
                    <div class="filtro-group">
                        <label class="filtro-label">Búsqueda:</label>
                        <input type="text" name="busqueda" class="form-input" placeholder="Buscar..." value="<?php echo isset($_GET['busqueda']) ? htmlspecialchars($_GET['busqueda']) : ''; ?>">
                    </div>
                    
                    <div class="filtro-group">
                        <label class="filtro-label">Filtrar por estado:</label>
                        <select name="filtro_estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="Activo" <?php echo (isset($_GET['filtro_estado']) && $_GET['filtro_estado'] == 'Activo') ? 'selected' : ''; ?>>Activo</option>
                            <option value="Inactivo" <?php echo (isset($_GET['filtro_estado']) && $_GET['filtro_estado'] == 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <label class="filtro-label">Filtrar por rol:</label>
                        <select name="filtro_rol" class="form-select">
                            <option value="">Todos</option>
                            <?php 
                            $roles_filtro = $conex->query("SELECT * FROM roles ORDER BY nombre");
                            while($rol_filtro = $roles_filtro->fetch_assoc()): ?>
                                <option value="<?= $rol_filtro['id_rol']; ?>" <?php echo (isset($_GET['filtro_rol']) && $_GET['filtro_rol'] == $rol_filtro['id_rol']) ? 'selected' : ''; ?>>
                                    <?= $rol_filtro['nombre']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <button type="submit" class="btn-filtro">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                    </div>
                    
                    <div class="filtro-group">
                        <a href="estudiante.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                    
                    <div class="filtro-group">
                        <a href="?generar_pdf=1<?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>" class="btn-reporte" target="_blank">
                            <i class="fas fa-file-pdf"></i> Generar PDF
                        </a>
                    </div>
                </form>
            </div>
            
            <button type="button" class="btn-agregar" id="btnAbrirModal">
                <i class="fas fa-plus-circle"></i> Agregar Nuevo
            </button>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Nombre</th>
                            <th>Apellido</th>
                            <th>Género</th>
                            <th>Teléfono</th>
                            <th>Tipo Doc.</th>
                            <th>N° Doc.</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Especialidad</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && $resultado->num_rows > 0): ?>
                            <?php while ($fila = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $fila["id_usuario"]; ?></td>
                                    <td>
                                        <img src="fotos_usuarios/<?= $fila["foto"]; ?>" alt="Foto" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                    </td>
                                    <td><?= $fila["nombre"]; ?></td>
                                    <td><?= $fila["apellido"]; ?></td>
                                    <td><?= $fila["genero"]; ?></td>
                                    <td><?= $fila["telefono"]; ?></td>
                                    <td><?= $fila["tipo_documento"]; ?></td>
                                    <td><?= $fila["numerodocumento"]; ?></td>
                                    <td><?= $fila["correo"]; ?></td>
                                    <td><?= $fila["rol"]; ?></td>
                                    <td><?= $fila["especialidad_display"] ? $fila["especialidad_display"] : 'No aplica'; ?></td>
                                    <td>
                                        <span class="badge <?= $fila["estado"] == 'Activo' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?= $fila["estado"]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="#" class="btn-ver" data-id="<?= $fila["id_usuario"]; ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="#" class="btn-eliminar" data-id="<?= $fila["id_usuario"]; ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                        <a href="#" class="btn-editar" 
                                           data-id="<?= $fila["id_usuario"]; ?>" 
                                           data-nombre="<?= $fila["nombre"]; ?>"
                                           data-apellido="<?= $fila["apellido"]; ?>"
                                           data-id_genero="<?= $fila["id_genero"]; ?>"
                                           data-telefono="<?= $fila["telefono"]; ?>"
                                           data-id_tipo="<?= $fila["id_tipo"]; ?>"
                                           data-numerodocumento="<?= $fila["numerodocumento"]; ?>"
                                           data-direccion="<?= $fila["direccion"]; ?>"
                                           data-correo="<?= $fila["correo"]; ?>"
                                           data-id_rol="<?= $fila["id_rol"]; ?>"
                                           data-id_especialidad="<?= $fila["id_especialidad"]; ?>"
                                           data-estado="<?= $fila["estado"]; ?>"
                                           data-foto="<?= $fila["foto"]; ?>">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" class="btn-estado" data-id="<?= $fila["id_usuario"]; ?>" data-estado="<?= $fila["estado"]; ?>">
                                            <i class="fas fa-power-off"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="13" class="no-records">NO HAY REGISTROS</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <div class="paginacion">
                <div class="pagina-item">
                    <a class="pagina-link <?php echo ($pagina_actual == 1) ? 'disabled' : ''; ?>" 
                       href="?pagina=1<?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>">
                        <i class="fas fa-angle-double-left"></i>
                    </a>
                </div>
                
                <div class="pagina-item">
                    <a class="pagina-link <?php echo ($pagina_actual == 1) ? 'disabled' : ''; ?>" 
                       href="?pagina=<?php echo $pagina_actual - 1; ?><?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>">
                        <i class="fas fa-angle-left"></i>
                    </a>
                </div>
                
                <?php
                $inicio = max(1, $pagina_actual - 2);
                $fin = min($total_paginas, $pagina_actual + 2);
                
                for ($i = $inicio; $i <= $fin; $i++): ?>
                    <div class="pagina-item">
                        <a class="pagina-link <?php echo ($i == $pagina_actual) ? 'active' : ''; ?>" 
                           href="?pagina=<?php echo $i; ?><?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </div>
                <?php endfor; ?>
                
                <div class="pagina-item">
                    <a class="pagina-link <?php echo ($pagina_actual == $total_paginas) ? 'disabled' : ''; ?>" 
                       href="?pagina=<?php echo $pagina_actual + 1; ?><?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>">
                        <i class="fas fa-angle-right"></i>
                    </a>
                </div>
                
                <div class="pagina-item">
                    <a class="pagina-link <?php echo ($pagina_actual == $total_paginas) ? 'disabled' : ''; ?>" 
                       href="?pagina=<?php echo $total_paginas; ?><?php echo isset($_GET['busqueda']) ? '&busqueda='.urlencode($_GET['busqueda']) : ''; ?><?php echo isset($_GET['filtro_estado']) ? '&filtro_estado='.$_GET['filtro_estado'] : ''; ?><?php echo isset($_GET['filtro_rol']) ? '&filtro_rol='.$_GET['filtro_rol'] : ''; ?>">
                        <i class="fas fa-angle-double-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Agregar -->
    <div class="modal-overlay" id="modalAgregarOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Agregar Usuario</h3>
                <button type="button" class="modal-close" id="btnCerrarModal">&times;</button>
            </div>
            <form method="post" id="formAgregar" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="nombre" class="form-label">Nombre *</label>
                                <input type="text" id="nombre" name="nombre" class="form-input" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="apellido" class="form-label">Apellido *</label>
                                <input type="text" id="apellido" name="apellido" class="form-input" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="id_genero" class="form-label">Género *</label>
                                <select id="id_genero" name="id_genero" class="form-select" required>
                                    <option value="">Seleccionar</option>
                                    <?php 
                                    $generos->data_seek(0);
                                    while($genero = $generos->fetch_assoc()): ?>
                                        <option value="<?= $genero['id_genero']; ?>"><?= $genero['nombre']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="telefono" class="form-label">Teléfono *</label>
                                <input type="text" id="telefono" name="telefono" class="form-input" maxlength="9" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="id_tipo" class="form-label">Tipo de Documento *</label>
                                <select id="id_tipo" name="id_tipo" class="form-select" required>
                                    <option value="">Seleccionar</option>
                                    <?php 
                                    $tipos_documento->data_seek(0);
                                    while($tipo = $tipos_documento->fetch_assoc()): ?>
                                        <option value="<?= $tipo['id_tipo']; ?>"><?= $tipo['nombre']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="numerodocumento" class="form-label">Número de Documento *</label>
                                <input type="text" id="numerodocumento" name="numerodocumento" class="form-input" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="direccion" class="form-label">Dirección</label>
                        <input type="text" id="direccion" name="direccion" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="correo" class="form-label">Correo Institucional</label>
                        <input type="email" id="correo" class="form-input" readonly>
                        <small>Se generará automáticamente con el número de documento</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group password-container">
                                <label for="contrasena" class="form-label">Contraseña *</label>
                                <input type="password" id="contrasena" name="contrasena" class="form-input" required>
                                <i class="fas fa-eye toggle-password" id="toggleContrasena"></i>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group password-container">
                                <label for="confirmar_contrasena" class="form-label">Confirmar Contraseña *</label>
                                <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" class="form-input" required>
                                <i class="fas fa-eye toggle-password" id="toggleConfirmarContrasena"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="id_rol" class="form-label">Rol *</label>
                                <select id="id_rol" name="id_rol" class="form-select" required>
                                    <option value="">Seleccionar</option>
                                    <?php 
                                    $roles->data_seek(0);
                                    while($rol = $roles->fetch_assoc()): ?>
                                        <option value="<?= $rol['id_rol']; ?>"><?= $rol['nombre']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="estado" class="form-label">Estado *</label>
                                <select id="estado" name="estado" class="form-select" required>
                                    <option value="Activo" selected>Activo</option>
                                    <option value="Inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Especialidad - Solo visible para docentes (rol 2) -->
                    <div class="form-group especialidad-container" id="especialidadContainer">
                        <label for="id_especialidad" class="form-label">Especialidad *</label>
                        <select id="id_especialidad" name="id_especialidad" class="form-select">
                            <option value="">Seleccionar especialidad</option>
                            <?php 
                            $especialidades->data_seek(0);
                            while($especialidad = $especialidades->fetch_assoc()): ?>
                                <option value="<?= $especialidad['id_especialidad']; ?>"><?= $especialidad['nombre']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto" class="form-label">Foto</label>
                        <input type="file" id="foto" name="foto" class="form-input" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar -->
    <div class="modal-overlay" id="modalEditarOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Editar Usuario</h3>
                <button type="button" class="modal-close" id="btnCerrarEditar">&times;</button>
            </div>
            <form method="post" id="formEditar" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <input type="hidden" name="edit_id_tipo" id="edit_id_tipo">
                    <input type="hidden" name="edit_numerodocumento" id="edit_numerodocumento">
                    
                    <div class="photo-preview">
                        <img src="" id="preview_foto" class="user-photo">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_nombre" class="form-label">Nombre *</label>
                                <input type="text" id="edit_nombre" name="edit_nombre" class="form-input" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_apellido" class="form-label">Apellido *</label>
                                <input type="text" id="edit_apellido" name="edit_apellido" class="form-input" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_id_genero" class="form-label">Género *</label>
                                <select id="edit_id_genero" name="edit_id_genero" class="form-select" required>
                                    <option value="">Seleccionar</option>
                                    <?php 
                                    $generos->data_seek(0);
                                    while($genero = $generos->fetch_assoc()): ?>
                                        <option value="<?= $genero['id_genero']; ?>"><?= $genero['nombre']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_telefono" class="form-label">Teléfono *</label>
                                <input type="text" id="edit_telefono" name="edit_telefono" class="form-input" maxlength="9" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Tipo de Documento</label>
                                <input type="text" id="edit_tipo_documento_display" class="form-input" readonly>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Número de Documento</label>
                                <input type="text" id="edit_numerodocumento_display" class="form-input" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_direccion" class="form-label">Dirección</label>
                        <input type="text" id="edit_direccion" name="edit_direccion" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Correo Institucional</label>
                        <input type="email" id="edit_correo_display" class="form-input" readonly>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group password-container">
                                <label for="edit_contrasena" class="form-label">Contraseña (dejar vacío para no cambiar)</label>
                                <input type="password" id="edit_contrasena" name="edit_contrasena" class="form-input">
                                <i class="fas fa-eye toggle-password" id="toggleEditContrasena"></i>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group password-container">
                                <label for="edit_confirmar_contrasena" class="form-label">Confirmar Contraseña</label>
                                <input type="password" id="edit_confirmar_contrasena" name="edit_confirmar_contrasena" class="form-input">
                                <i class="fas fa-eye toggle-password" id="toggleEditConfirmarContrasena"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_id_rol" class="form-label">Rol *</label>
                                <select id="edit_id_rol" name="edit_id_rol" class="form-select" required>
                                    <option value="">Seleccionar</option>
                                    <?php 
                                    $roles->data_seek(0);
                                    while($rol = $roles->fetch_assoc()): ?>
                                        <option value="<?= $rol['id_rol']; ?>"><?= $rol['nombre']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="edit_estado" class="form-label">Estado *</label>
                                <select id="edit_estado" name="edit_estado" class="form-select" required>
                                    <option value="Activo">Activo</option>
                                    <option value="Inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Especialidad para edición - Solo visible para docentes (rol 2) -->
                    <div class="form-group especialidad-container" id="editEspecialidadContainer">
                        <label for="edit_id_especialidad" class="form-label">Especialidad *</label>
                        <select id="edit_id_especialidad" name="edit_id_especialidad" class="form-select">
                            <option value="">Seleccionar especialidad</option>
                            <?php 
                            $especialidades->data_seek(0);
                            while($especialidad = $especialidades->fetch_assoc()): ?>
                                <option value="<?= $especialidad['id_especialidad']; ?>"><?= $especialidad['nombre']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_foto" class="form-label">Foto (dejar vacío para no cambiar)</label>
                        <input type="file" id="edit_foto" name="edit_foto" class="form-input" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelarEditar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Editar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ver Usuario -->
    <div class="modal-overlay" id="modalVerOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Información del Usuario</h3>
                <button type="button" class="modal-close" id="btnCerrarVer">&times;</button>
            </div>
            <div class="modal-body">
                <div class="user-card" id="userCardContent">
                    <!-- Contenido generado por JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCerrarVerFooter">Cerrar</button>
                <button type="button" class="btn btn-primary" id="btnDescargarInfo">Descargar Información</button>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "success"): ?>
        Swal.fire({ icon: "success", title: "Registrado", text: "Usuario agregado correctamente" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "error"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Ocurrió un error" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "error_dni"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "El DNI debe tener 8 dígitos" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "error_otro_documento"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "El documento debe tener 11 dígitos" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "error_telefono"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "El teléfono debe tener 9 dígitos" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "error_documento_existente"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Ya existe un usuario con este tipo y número de documento" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "deleted"): ?>
        Swal.fire({ icon: "success", title: "Eliminado", text: "Usuario eliminado correctamente" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "updated"): ?>
        Swal.fire({ icon: "success", title: "Actualizado", text: "Usuario actualizado correctamente" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php elseif ($respuesta == "estado_cambiado"): ?>
        Swal.fire({ icon: "success", title: "Estado cambiado", text: "El estado del usuario ha sido actualizado" })
        .then(() => { window.location.href = "estudiante.php"; });
    <?php endif; ?>

    // Controlar visibilidad de especialidad según el rol seleccionado
  function toggleEspecialidad(rolSelect, especialidadContainer) {
    const isDocente = rolSelect.value === '2'; // ID 2 para Docente
    
    if (isDocente) {
        especialidadContainer.classList.add('visible');
        especialidadContainer.querySelector('select').setAttribute('required', 'required');
    } else {
        especialidadContainer.classList.remove('visible');
        especialidadContainer.querySelector('select').removeAttribute('required');
        // Limpiar el valor cuando no es docente
        especialidadContainer.querySelector('select').value = '';
    }
}

    // Configurar toggles para especialidad
    const idRolSelect = document.getElementById('id_rol');
    const especialidadContainer = document.getElementById('especialidadContainer');
    const editIdRolSelect = document.getElementById('edit_id_rol');
    const editEspecialidadContainer = document.getElementById('editEspecialidadContainer');

    if (idRolSelect && especialidadContainer) {
        idRolSelect.addEventListener('change', function() {
            toggleEspecialidad(this, especialidadContainer);
        });
        // Ejecutar al cargar la página
        toggleEspecialidad(idRolSelect, especialidadContainer);
    }

    if (editIdRolSelect && editEspecialidadContainer) {
        editIdRolSelect.addEventListener('change', function() {
            toggleEspecialidad(this, editEspecialidadContainer);
        });
    }

    // Funcionalidad para mostrar/ocultar contraseñas
    function setupPasswordToggle(passwordId, toggleId) {
        const passwordInput = document.getElementById(passwordId);
        const toggleIcon = document.getElementById(toggleId);
        
        if (passwordInput && toggleIcon) {
            toggleIcon.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    toggleIcon.classList.remove('fa-eye');
                    toggleIcon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    toggleIcon.classList.remove('fa-eye-slash');
                    toggleIcon.classList.add('fa-eye');
                }
            });
        }
    }
    
    // Configurar toggles para contraseñas
    setupPasswordToggle('contrasena', 'toggleContrasena');
    setupPasswordToggle('confirmar_contrasena', 'toggleConfirmarContrasena');
    setupPasswordToggle('edit_contrasena', 'toggleEditContrasena');
    setupPasswordToggle('edit_confirmar_contrasena', 'toggleEditConfirmarContrasena');

    // Validaciones de formulario
    const idTipoInput = document.getElementById('id_tipo');
    const numeroDocumentoInput = document.getElementById('numerodocumento');
    const telefonoInput = document.getElementById('telefono');
    const correoInput = document.getElementById('correo');
    const contrasenaInput = document.getElementById('contrasena');
    const confirmarContrasenaInput = document.getElementById('confirmar_contrasena');
    
    const editTelefonoInput = document.getElementById('edit_telefono');
    const editContrasenaInput = document.getElementById('edit_contrasena');
    const editConfirmarContrasenaInput = document.getElementById('edit_confirmar_contrasena');
    
    // Validar solo números
    function validarSoloNumeros(input, maxLength) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > maxLength) {
                this.value = this.value.slice(0, maxLength);
            }
        });
    }
    
    // Validar longitud según tipo de documento
    function validarLongitudDocumento(tipoInput, numeroInput) {
        tipoInput.addEventListener('change', function() {
            const tipoTexto = this.options[this.selectedIndex].text.toLowerCase();
            if (tipoTexto.includes('dni')) {
                numeroInput.maxLength = 8;
                numeroInput.placeholder = "8 dígitos";
            } else {
                numeroInput.maxLength = 11;
                numeroInput.placeholder = "11 dígitos";
            }
        });
    }
    
    // Generar correo automáticamente
    function generarCorreoAutomatico() {
        numeroDocumentoInput.addEventListener('input', function() {
            if (this.value.length > 0) {
                correoInput.value = this.value + '@iestpcolegio.edu.pe';
            } else {
                correoInput.value = '';
            }
        });
    }
    
    // Validar que las contraseñas coincidan
    function validarContrasenas(contrasena, confirmacion) {
        confirmacion.addEventListener('input', function() {
            if (contrasena.value !== this.value) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });
    }
    
    // Aplicar validaciones
    validarSoloNumeros(numeroDocumentoInput, 11);
    validarSoloNumeros(telefonoInput, 9);
    validarSoloNumeros(editTelefonoInput, 9);
    
    validarLongitudDocumento(idTipoInput, numeroDocumentoInput);
    generarCorreoAutomatico();
    validarContrasenas(contrasenaInput, confirmarContrasenaInput);
    validarContrasenas(editContrasenaInput, editConfirmarContrasenaInput);
    
    // Eliminar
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
    
    // Cambiar estado
    document.querySelectorAll('.btn-estado').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            let id = this.dataset.id;
            let estadoActual = this.dataset.estado;
            let nuevoEstado = estadoActual === 'Activo' ? 'Inactivo' : 'Activo';
            
            Swal.fire({
                title: "¿Cambiar estado?",
                text: `El usuario pasará a estado: ${nuevoEstado}`,
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#3498db",
                cancelButtonColor: "#95a5a6",
                confirmButtonText: "Sí, cambiar"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "?cambiar_estado=" + id;
                }
            });
        });
    });

    // Modal Agregar
    const modalAgregar = document.getElementById('modalAgregarOverlay');
    document.getElementById('btnAbrirModal').onclick = () => modalAgregar.classList.add('active');
    document.getElementById('btnCerrarModal').onclick = () => modalAgregar.classList.remove('active');
    document.getElementById('btnCancelar').onclick = () => modalAgregar.classList.remove('active');

    // Modal Editar
    const modalEditar = document.getElementById('modalEditarOverlay');
    document.getElementById('btnCerrarEditar').onclick = () => modalEditar.classList.remove('active');
    document.getElementById('btnCancelarEditar').onclick = () => modalEditar.classList.remove('active');

    // Modal Ver
    const modalVer = document.getElementById('modalVerOverlay');
    document.getElementById('btnCerrarVer').onclick = () => modalVer.classList.remove('active');
    document.getElementById('btnCerrarVerFooter').onclick = () => modalVer.classList.remove('active');

  // En la sección de edición, asegúrate de limpiar la especialidad si no es docente
document.querySelectorAll('.btn-editar').forEach(button => {
    button.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('edit_id').value = this.dataset.id;
        document.getElementById('edit_nombre').value = this.dataset.nombre;
        document.getElementById('edit_apellido').value = this.dataset.apellido;
        document.getElementById('edit_id_genero').value = this.dataset.id_genero;
        document.getElementById('edit_telefono').value = this.dataset.telefono;
        document.getElementById('edit_id_tipo').value = this.dataset.id_tipo;
        document.getElementById('edit_numerodocumento').value = this.dataset.numerodocumento;
        document.getElementById('edit_direccion').value = this.dataset.direccion;
        document.getElementById('edit_id_rol').value = this.dataset.id_rol;
        document.getElementById('edit_estado').value = this.dataset.estado;
        
        // Manejar especialidad - si no es docente, limpiar el valor
        if (this.dataset.id_rol == '2' && this.dataset.id_especialidad) {
            document.getElementById('edit_id_especialidad').value = this.dataset.id_especialidad;
        } else {
            document.getElementById('edit_id_especialidad').value = '';
        }
        
        // Mostrar información de solo lectura
        document.getElementById('edit_tipo_documento_display').value = this.closest('tr').cells[6].textContent;
        document.getElementById('edit_numerodocumento_display').value = this.dataset.numerodocumento;
        document.getElementById('edit_correo_display').value = this.dataset.correo;
        
        // Mostrar foto actual
        document.getElementById('preview_foto').src = "fotos_usuarios/" + this.dataset.foto;
        
        // Controlar visibilidad de especialidad en edición
        toggleEspecialidad(editIdRolSelect, editEspecialidadContainer);
        
        modalEditar.classList.add('active');
    });
});

    // Botón Ver Usuario
    document.querySelectorAll('.btn-ver').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.dataset.id;
            
            // Obtener datos adicionales mediante AJAX
            fetch(`obtener/obtener_usuario.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    // Construir el contenido de la tarjeta
                    const userCardContent = `
                        <img src="fotos_usuarios/${data.foto}" alt="Foto del usuario" class="user-card-photo">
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
                                <span class="user-card-label">Rol:</span>
                                <span class="user-card-value">${data.rol}</span>
                            </div>
                            ${data.especialidad ? `
                            <div class="user-card-detail">
                                <span class="user-card-label">Especialidad:</span>
                                <span class="user-card-value">${data.especialidad}</span>
                            </div>
                            ` : ''}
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
                    Swal.fire({ icon: "error", title: "Error", text: "No se pudo cargar la información del usuario" });
                });
        });
    });
    
    // Previsualización de foto al seleccionar
    const fotoInput = document.getElementById('edit_foto');
    const previewFoto = document.getElementById('preview_foto');
    
    fotoInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewFoto.src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Función para descargar información como imagen
    document.getElementById('btnDescargarInfo').addEventListener('click', function() {
        const userCard = document.getElementById('userCardContent');
        
        html2canvas(userCard).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const link = document.createElement('a');
            link.href = imgData;
            link.download = 'informacion_usuario.png';
            link.click();
        });
    });
});
</script>
</body>
</html>
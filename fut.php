<?php
session_start();

// ----------------- CONEXION -----------------
require_once('conexion/bd.php');
// --------------------------------------------

// Zona horaria Lima
date_default_timezone_set('America/Lima');

// Mensaje a mostrar tras envío
$mensaje = "";
$tipo_mensaje = ""; // success / error / info

// Crear carpetas de subida si no existen
$base_upload_dir = __DIR__ . '/uploads';
$dirs = [
    'copiadni' => $base_upload_dir . '/copiadni',
    'recibos'  => $base_upload_dir . '/recibos',
    'firmas'   => $base_upload_dir . '/firmas'  // Nueva carpeta para firmas
];
foreach ($dirs as $d) {
    if (!is_dir($d)) mkdir($d, 0755, true);
}

// Allowed extensions and max size (25 MB)
$allowed_ext = ['png','jpg','jpeg','pdf'];
$max_bytes = 25 * 1024 * 1024;

// Obtener tipodocumento y genero para selects
$tipos = [];
$res = $conex->query("SELECT id_tipo, nombre FROM tipodocumento ORDER BY nombre");
if ($res) {
    while ($r = $res->fetch_assoc()) $tipos[] = $r;
}
$generos = [];
$res = $conex->query("SELECT id_genero, nombre FROM genero ORDER BY nombre");
if ($res) {
    while ($r = $res->fetch_assoc()) $generos[] = $r;
}

// Si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Recolectar campos (sanitizar al insertar con prepared statements)
    $apellidos_nombres = isset($_POST['apellidos_nombres']) ? trim($_POST['apellidos_nombres']) : '';
    $id_tipo = isset($_POST['id_tipo']) ? intval($_POST['id_tipo']) : null;
    $nro_documento = isset($_POST['nro_documento']) ? trim($_POST['nro_documento']) : '';
    $id_genero = isset($_POST['id_genero']) ? intval($_POST['id_genero']) : null;
    $telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : '';
    $correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';

    $departamento = isset($_POST['departamento']) ? trim($_POST['departamento']) : '';
    $provincia = isset($_POST['provincia']) ? trim($_POST['provincia']) : '';
    $distrito = isset($_POST['distrito']) ? trim($_POST['distrito']) : '';
    $direccion = isset($_POST['direccion']) ? trim($_POST['direccion']) : '';

    $especialidad = isset($_POST['especialidad']) ? trim($_POST['especialidad']) : '';
    $ciclo = isset($_POST['ciclo']) ? trim($_POST['ciclo']) : '';
    $turno = isset($_POST['turno']) ? trim($_POST['turno']) : '';
    $codigo_matricula = isset($_POST['codigo_matricula']) ? trim($_POST['codigo_matricula']) : '';

    $fundamento = isset($_POST['fundamento']) ? trim($_POST['fundamento']) : '';

    // Preparar rutas a guardar
    $ruta_copia_dni = null;
    $ruta_recibo = null;
    $ruta_firma = null; // Cambiado de array a single file para firma

    // Función auxiliar validar y mover archivo
    function manejarArchivo($file, $dir, $allowed_ext, $max_bytes) {
        if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) return ['error' => 'Error en subida (code '.$file['error'].')'];

        if ($file['size'] > $max_bytes) return ['error' => 'Archivo excede el tamaño máximo permitido (25MB).'];

        $orig = $file['name'];
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) return ['error' => 'Extensión no permitida: ' . $ext];

        // Nombre único
        $nombre_seguro = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $dir . '/' . $nombre_seguro;

        if (!move_uploaded_file($file['tmp_name'], $dest)) return ['error' => 'No se pudo mover el archivo.'];

        // Retornar ruta relativa (para guardar en BD) -> usamos uploads/...
        $rel = 'uploads/' . basename($dir) . '/' . $nombre_seguro;
        return ['path' => $rel];
    }

    // Validaciones de campos numéricos
    if (!empty($nro_documento)) {
        // Obtener el tipo de documento seleccionado para validar longitud
        $tipo_doc_seleccionado = null;
        foreach ($tipos as $t) {
            if ($t['id_tipo'] == $id_tipo) {
                $tipo_doc_seleccionado = $t['nombre'];
                break;
            }
        }
        
        // Validar que solo sean dígitos
        if (!preg_match('/^\d+$/', $nro_documento)) {
            $mensaje = "El número de documento debe contener solo dígitos numéricos.";
            $tipo_mensaje = 'error';
        }
        // Validar longitud según tipo de documento
        elseif ($tipo_doc_seleccionado == 'DNI' && strlen($nro_documento) != 8) {
            $mensaje = "El DNI debe tener exactamente 8 dígitos.";
            $tipo_mensaje = 'error';
        }
        elseif (strlen($nro_documento) > 11) {
            $mensaje = "El número de documento no puede tener más de 11 dígitos.";
            $tipo_mensaje = 'error';
        }
    }

    // Validar teléfono (solo dígitos, máximo 9)
    if (!empty($telefono) && !preg_match('/^\d+$/', $telefono)) {
        $mensaje = "El teléfono debe contener solo dígitos numéricos.";
        $tipo_mensaje = 'error';
    } elseif (!empty($telefono) && strlen($telefono) > 9) {
        $mensaje = "El teléfono no puede tener más de 9 dígitos.";
        $tipo_mensaje = 'error';
    }

    // Si hubo error de validación, no continuamos
    if ($tipo_mensaje !== 'error') {
        // Manejar copia DNI (solo 1 archivo esperado)
        if (isset($_FILES['copia_dni'])) {
            $r = manejarArchivo($_FILES['copia_dni'], $dirs['copiadni'], $allowed_ext, $max_bytes);
            if (isset($r['error'])) {
                $mensaje = $r['error'];
                $tipo_mensaje = 'error';
            } else {
                $ruta_copia_dni = $r['path'];
            }
        }

        // Manejar recibo (1 archivo)
        if (isset($_FILES['recibo'])) {
            $r = manejarArchivo($_FILES['recibo'], $dirs['recibos'], $allowed_ext, $max_bytes);
            if (isset($r['error'])) {
                $mensaje = $r['error'];
                $tipo_mensaje = 'error';
            } else {
                $ruta_recibo = $r['path'];
            }
        }

        // Manejar FIRMA (1 archivo) - Cambiado de "otros" a "firma"
        if (isset($_FILES['firma'])) {
            $r = manejarArchivo($_FILES['firma'], $dirs['firmas'], $allowed_ext, $max_bytes);
            if (isset($r['error'])) {
                $mensaje = $r['error'];
                $tipo_mensaje = 'error';
            } else {
                $ruta_firma = $r['path'];
            }
        }

        // Si hubo error de archivo, no continuamos
        if ($tipo_mensaje !== 'error') {
            // Insertar en BD usando prepared statement
            $sql = "INSERT INTO fut (
                        apellidos_nombres, id_tipo, nro_documento, id_genero, telefono, correo,
                        departamento, provincia, distrito, direccion,
                        especialidad, ciclo, turno, codigo_matricula,
                        fundamento,
                        adjunta_copia_dni_path, adjunta_recibo_path, adjunta_firma_path,
                        fecha_registro, estado
                    ) VALUES (?, ?, ?, ?, ?, ?,
                              ?, ?, ?, ?,
                              ?, ?, ?, ?,
                              ?, ?, ?, ?, ?, ?)";

            $stmt = $conex->prepare($sql);
            if (!$stmt) {
                $mensaje = "Error en la consulta preparada: " . $conex->error;
                $tipo_mensaje = 'error';
            } else {
                $fecha_registro = date('Y-m-d H:i:s');
                $estado = 'Pendiente'; // Cambiado a 'Pendiente' según tu tabla

                // CORRECCIÓN: Cambiar el tipo de parámetros de "sisssssssssssssssiss" a "sissssssssssssssssss"
                // Explicación: 
                // s = string (19 veces)
                // i = integer (2 veces)
                $stmt->bind_param(
                    "sissssssssssssssssss",  // CORREGIDO: 19 strings y 2 integers
                    $apellidos_nombres,      // s
                    $id_tipo,                // i
                    $nro_documento,          // s
                    $id_genero,              // i
                    $telefono,               // s
                    $correo,                 // s
                    $departamento,           // s
                    $provincia,              // s
                    $distrito,               // s
                    $direccion,              // s
                    $especialidad,           // s
                    $ciclo,                  // s
                    $turno,                  // s
                    $codigo_matricula,       // s
                    $fundamento,             // s
                    $ruta_copia_dni,         // s
                    $ruta_recibo,            // s
                    $ruta_firma,             // s - ESTE ERA EL PROBLEMA
                    $fecha_registro,         // s
                    $estado                  // s
                );

                if ($stmt->execute()) {
                    // Determinar día de la semana
                    $dia_sem = intval(date('N')); // 1 (Lun) .. 7 (Dom)
                    if ($dia_sem >= 1 && $dia_sem <= 5) {
                        $mensaje = "FUT enviado correctamente. El FUT será revisado.";
                        $tipo_mensaje = 'success';
                    } else {
                        $mensaje = "FUT enviado correctamente. El FUT se estará revisando el día lunes por Secretaría Académica.";
                        $tipo_mensaje = 'info';
                    }
                    
                    // Configurar recarga automática después de 3 segundos
                    $recargar = true;
                } else {
                    $mensaje = "Error al guardar en la base de datos: " . $stmt->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Formulario Único de Trámite (FUT)</title>
<style>
    :root {
        --primary: #15a021ff;
        --primary-dark: #269111ff;
        --success: #10b981;
        --error: #ef4444;
        --info: #3b82f6;
        --warning: #f59e0b;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-300: #d1d5db;
        --gray-400: #9ca3af;
        --gray-500: #f1f1f1ff;
        --gray-600: #0b4e14ff;
        --gray-700: #374151;
        --gray-800: #1f2937;
        --gray-900: #111827;
        --black: #111213ff;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body { 
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; 
        background: linear-gradient(135deg, #468f4cff 0%, #78c582ff 100%);
        color: var(--gray-800);
        line-height: 1.6;
        min-height: 100vh;
        padding: 20px;
    }
    .btn-regresar {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 25px;
    background: #4CAF50; /* Verde equilibrado */
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.3s ease;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.btn-regresar:hover {
    background: #45A049;
    transform: translateY(-2px);
}

    .container {
        max-width: 1000px;
        margin: 0 auto;
    }
    
    .card { 
        background: #fff; 
        border-radius: 16px;
        padding: 32px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        margin-bottom: 20px;
    }
    
    .header {
        text-align: center;
        margin-bottom: 32px;
        padding-bottom: 24px;
        border-bottom: 2px solid var(--gray-100);
    }
    
    .header h1 {
        font-size: 28px;
        font-weight: 700;
        color: var(--gray-900);
        margin-bottom: 8px;
        background: linear-gradient(135deg, var(--black));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .header p {
        color: var(--gray-600);
        font-size: 16px;
    }
    
    .grid { 
        display: grid; 
        grid-template-columns: repeat(2, 1fr); 
        gap: 20px;
    }
    
    label { 
        display: block; 
        font-size: 14px; 
        margin-bottom: 8px; 
        font-weight: 600;
        color: var(--gray-700);
    }
    
    input[type=text], input[type=email], select, textarea { 
        width: 100%; 
        padding: 12px 16px; 
        border: 2px solid var(--gray-200);
        border-radius: 10px; 
        font-size: 15px; 
        transition: all 0.3s ease;
        background: var(--gray-50);
    }
    
    input[type=text]:focus, input[type=email]:focus, select:focus, textarea:focus {
        outline: none;
        border-color: var(--primary);
        background: white;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }
    
    textarea { 
        min-height: 100px; 
        resize: vertical; 
        font-family: inherit;
    }
    
    .full { 
        grid-column: 1 / -1; 
    }
    
    .btn { 
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: #fff; 
        padding: 14px 28px; 
        border: none; 
        border-radius: 10px; 
        cursor: pointer; 
        font-weight: 600;
        font-size: 16px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.4);
    }
    
    .btn:active {
        transform: translateY(0);
    }
    
    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--gray-900);
        margin: 24px 0 16px;
        padding-bottom: 8px;
        border-bottom: 2px solid var(--gray-100);
    }
    
    .note { 
        font-size: 14px; 
        color: var(--gray-600); 
        margin-bottom: 16px;
        background: var(--gray-50);
        padding: 12px 16px;
        border-radius: 8px;
        border-left: 4px solid var(--primary);
    }
    
    .small { 
        font-size: 12px; 
        color: var(--gray-500); 
        margin-top: 4px;
    }
    
    .msg { 
        padding: 16px 20px; 
        border-radius: 12px; 
        margin-bottom: 24px; 
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideIn 0.5s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .success{ 
        background: #f0fdf4; 
        color: #166534; 
        border: 1px solid #bbf7d0;
    }
    
    .error{ 
        background: #fef2f2; 
        color: #991b1b; 
        border: 1px solid #fecaca;
    }
    
    .info{ 
        background: #eff6ff; 
        color: #1e40af; 
        border: 1px solid #bfdbfe;
    }
    
    .file-input-container {
        position: relative;
    }
    
    .file-input-container input[type="file"] {
        padding: 10px;
        background: var(--gray-50);
        border: 2px dashed var(--gray-300);
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .file-input-container input[type="file"]:hover {
        border-color: var(--primary);
        background: #f8faff;
    }
    
    .footer-note {
        text-align: center;
        color: var(--gray-500);
        font-size: 13px;
        margin-top: 24px;
        padding-top: 16px;
        border-top: 1px solid var(--gray-200);
    }
    
    .required::after {
        content: " *";
        color: var(--error);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
        
        .card {
            padding: 24px;
        }
        
        .header h1 {
            font-size: 24px;
        }
    }
    
    .icon {
        width: 20px;
        height: 20px;
    }
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>
<div class="container">
    <div class="card">
        <div class="header">
            <h1>Formulario Único de Trámite (FUT)</h1>
            <p>Complete los datos y adjunte los documentos requeridos para su trámite</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="msg <?php echo ($tipo_mensaje==='success')?'success':(($tipo_mensaje==='error')?'error':'info'); ?>">
                <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                    <?php if ($tipo_mensaje === 'success'): ?>
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    <?php elseif ($tipo_mensaje === 'error'): ?>
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    <?php else: ?>
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    <?php endif; ?>
                </svg>
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
            
            <?php if (isset($recargar) && $recargar): ?>
                <script>
                    setTimeout(function() {
                        window.location.href = window.location.href.split('?')[0];
                    }, 3000);
                </script>
            <?php endif; ?>
        <?php endif; ?>

        <div class="note">
            <strong>Información importante:</strong> Tamaño máximo por archivo: 25 MB. Extensiones permitidas: PNG, JPG, JPEG, PDF. Todos los campos marcados con * son obligatorios.
        </div>

        <form method="post" enctype="multipart/form-data" novalidate>
            <div class="grid">
                <div class="full">
                    <h3 class="section-title">Información Personal</h3>
                </div>
                
                <div>
                    <label class="required">Apellidos y Nombres</label>
                    <input type="text" name="apellidos_nombres" required value="<?php echo isset($_POST['apellidos_nombres'])?htmlspecialchars($_POST['apellidos_nombres']):''; ?>">
                </div>
                
                <div>
                    <label class="required">Tipo de Documento</label>
                    <select name="id_tipo" required id="id_tipo">
                        <option value="">-- Seleccione --</option>
                        <?php foreach($tipos as $t): ?>
                            <option value="<?php echo $t['id_tipo']; ?>" <?php echo (isset($_POST['id_tipo']) && $_POST['id_tipo']==$t['id_tipo'])?'selected':''; ?>><?php echo htmlspecialchars($t['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="required">N.º Documento</label>
                    <input type="text" name="nro_documento" required id="nro_documento" pattern="\d*" maxlength="11" value="<?php echo isset($_POST['nro_documento'])?htmlspecialchars($_POST['nro_documento']):''; ?>">
                    <p class="small" id="doc_hint">Ingrese solo números</p>
                </div>
                
                <div>
                    <label class="required">Género</label>
                    <select name="id_genero" required>
                        <option value="">-- Seleccione --</option>
                        <?php foreach($generos as $g): ?>
                            <option value="<?php echo $g['id_genero']; ?>" <?php echo (isset($_POST['id_genero']) && $_POST['id_genero']==$g['id_genero'])?'selected':''; ?>><?php echo htmlspecialchars($g['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Teléfono</label>
                    <input type="text" name="telefono" pattern="\d*" maxlength="9" value="<?php echo isset($_POST['telefono'])?htmlspecialchars($_POST['telefono']):''; ?>">
                    <p class="small">Ingrese solo números (máx. 9 dígitos)</p>
                </div>
                
                <div>
                    <label>Correo Electrónico</label>
                    <input type="email" name="correo" value="<?php echo isset($_POST['correo'])?htmlspecialchars($_POST['correo']):''; ?>">
                </div>

                <div class="full">
                    <h3 class="section-title">Domicilio</h3>
                </div>
                
                <div>
                    <label>Departamento</label>
                    <input type="text" name="departamento" value="<?php echo isset($_POST['departamento'])?htmlspecialchars($_POST['departamento']):''; ?>">
                </div>
                
                <div>
                    <label>Provincia</label>
                    <input type="text" name="provincia" value="<?php echo isset($_POST['provincia'])?htmlspecialchars($_POST['provincia']):''; ?>">
                </div>
                
                <div>
                    <label>Distrito</label>
                    <input type="text" name="distrito" value="<?php echo isset($_POST['distrito'])?htmlspecialchars($_POST['distrito']):''; ?>">
                </div>
                
                <div>
                    <label>Dirección</label>
                    <input type="text" name="direccion" value="<?php echo isset($_POST['direccion'])?htmlspecialchars($_POST['direccion']):''; ?>">
                </div>

                <div class="full">
                    <h3 class="section-title">Datos Académicos / Institucionales</h3>
                </div>
                
                <div>
                    <label class="required">Especialidad</label>
                    <select name="especialidad" required>
                        <option value="">-- Seleccione --</option>
                        <?php
                        $especialidades = [
                            'Mecanica Automotriz',
                            'Mecanica Produccion',
                            'Contabilidad',
                            'Computacion Informatica',
                            'Electronica Industrial'
                        ];
                        foreach ($especialidades as $esp): ?>
                            <option value="<?php echo $esp; ?>" <?php echo (isset($_POST['especialidad']) && $_POST['especialidad']==$esp)?'selected':''; ?>><?php echo $esp; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="required">Ciclo</label>
                    <select name="ciclo" required>
                        <option value="">-- Seleccione --</option>
                        <?php
                        $ciclos = ['I','II','III','IV','V','VI'];
                        foreach ($ciclos as $c): ?>
                            <option value="<?php echo $c; ?>" <?php echo (isset($_POST['ciclo']) && $_POST['ciclo']==$c)?'selected':''; ?>><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="required">Turno</label>
                    <select name="turno" required>
                        <option value="">-- Seleccione --</option>
                        <option value="Diurno" <?php echo (isset($_POST['turno']) && $_POST['turno']=='Diurno')?'selected':''; ?>>Diurno</option>
                        <option value="Nocturno" <?php echo (isset($_POST['turno']) && $_POST['turno']=='Nocturno')?'selected':''; ?>>Nocturno</option>
                    </select>
                </div>

                <div>
                    <label>Código de Matrícula</label>
                    <input type="text" name="codigo_matricula" value="<?php echo isset($_POST['codigo_matricula'])?htmlspecialchars($_POST['codigo_matricula']):''; ?>">
                </div>

                <div class="full">
                    <label class="required">Fundamentación del Pedido</label>
                    <textarea name="fundamento" placeholder="Describa detalladamente el motivo de su solicitud..."><?php echo isset($_POST['fundamento'])?htmlspecialchars($_POST['fundamento']):''; ?></textarea>
                </div>

                <div class="full">
                    <h3 class="section-title">Documentos Adjuntos</h3>
                </div>

                <div class="file-input-container">
                    <label class="required">Copia de DNI</label>
                    <input type="file" name="copia_dni" accept=".png,.jpg,.jpeg,.pdf" required>
                    <p class="small">Formato: PNG, JPG, JPEG, PDF. Tamaño máximo: 25 MB</p>
                </div>
                
                <div class="file-input-container">
                    <label class="required">Recibo de Pago</label>
                    <input type="file" name="recibo" accept=".png,.jpg,.jpeg,.pdf" required>
                    <p class="small">Formato: PNG, JPG, JPEG, PDF. Tamaño máximo: 25 MB</p>
                </div>

                <div class="file-input-container">
                    <label class="required">Firma del Solicitante</label>
                    <input type="file" name="firma" accept=".png,.jpg,.jpeg,.pdf" required>
                    <p class="small">Suba una imagen o PDF de su firma digital</p>
                </div>

                <div class="full" style="text-align: center; margin-top: 20px;">
                    <button type="submit" class="btn">
                        <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-8.707l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L9 9.414V13a1 1 0 102 0V9.414l1.293 1.293a1 1 0 001.414-1.414z" clip-rule="evenodd"></path>
                        </svg>
                        Enviar Formulario FUT
                    </button>
                </div>
            </div>
        </form>
     <div class="full" style="text-align: center; margin-top: 20px;">
    <button type="button" class="btn-regresar" onclick="volverInicio()">
        <i class="fas fa-arrow-left"></i>
        Regresar
    </button>
</div>


        <div class="footer-note">
            Nota: Los envíos realizados los días Sábado o Domingo serán revisados el siguiente lunes por la Secretaría Académica.
        </div>
    </div>
</div>
<script>
    function volverInicio() {
    window.location.href = "index.php";
}
</script>
<script>
// Validación dinámica para número de documento según tipo
document.getElementById('id_tipo').addEventListener('change', function() {
    const tipoDoc = this.options[this.selectedIndex].text;
    const nroDocInput = document.getElementById('nro_documento');
    const docHint = document.getElementById('doc_hint');
    
    if (tipoDoc === 'DNI') {
        nroDocInput.maxLength = 8;
        docHint.textContent = 'DNI debe tener 8 dígitos';
    } else {
        nroDocInput.maxLength = 11;
        docHint.textContent = 'Máximo 11 dígitos';
    }
});

// Prevenir entrada de letras en campos numéricos
document.querySelectorAll('input[pattern="\\d*"]').forEach(input => {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^\d]/g, '');
    });
    
    input.addEventListener('keypress', function(e) {
        if (!/\d/.test(e.key)) {
            e.preventDefault();
        }
    });
});
</script>
</body>
</html>
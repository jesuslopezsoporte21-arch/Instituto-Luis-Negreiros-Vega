<?php
session_start();
require_once("conexion/bd.php");

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Obtener información del usuario actual
$usuario_id = $_SESSION['usuario_id'];
$sql = "SELECT u.*, r.nombre as rol, g.nombre as genero, td.nombre as tipo_documento, e.nombre as especialidad
        FROM usuarios u 
        INNER JOIN roles r ON u.id_rol = r.id_rol 
        LEFT JOIN genero g ON u.id_genero = g.id_genero
        LEFT JOIN tipodocumento td ON u.id_tipo = td.id_tipo
        LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad
        WHERE u.id_usuario = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

// Procesar actualización de perfil
$mensaje = "";
$tipo_mensaje = ""; // success, error, warning

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $correo = trim($_POST['correo']);
    
    // Validaciones básicas
    if (empty($nombre) || empty($apellido) || empty($correo)) {
        $mensaje = "Los campos nombre, apellido y correo son obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El formato del correo electrónico no es válido.";
        $tipo_mensaje = "error";
    } else {
        // Verificar si el correo ya existe en otro usuario
        $sql_check = "SELECT id_usuario FROM usuarios WHERE correo = ? AND id_usuario != ?";
        $stmt_check = $conex->prepare($sql_check);
        $stmt_check->bind_param("si", $correo, $usuario_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $mensaje = "El correo electrónico ya está en uso por otro usuario.";
            $tipo_mensaje = "error";
        } else {
            // Actualizar datos del usuario
            $sql_update = "UPDATE usuarios SET 
                          nombre = ?, apellido = ?, telefono = ?, direccion = ?, correo = ?
                          WHERE id_usuario = ?";
            $stmt_update = $conex->prepare($sql_update);
            $stmt_update->bind_param("sssssi", $nombre, $apellido, $telefono, $direccion, $correo, $usuario_id);
            
            if ($stmt_update->execute()) {
                $mensaje = "Perfil actualizado correctamente.";
                $tipo_mensaje = "success";
                
                // Actualizar datos en la sesión
                $_SESSION['usuario_nombre'] = $nombre . ' ' . $apellido;
                
                // Recargar datos del usuario
                $stmt->execute();
                $result = $stmt->get_result();
                $usuario = $result->fetch_assoc();
            } else {
                $mensaje = "Error al actualizar el perfil. Intente nuevamente.";
                $tipo_mensaje = "error";
            }
        }
    }
}

// Procesar cambio de contraseña
if (isset($_POST['cambiar_password'])) {
    $password_actual = $_POST['password_actual'];
    $nuevo_password = $_POST['nuevo_password'];
    $confirmar_password = $_POST['confirmar_password'];
    
    // Verificar contraseña actual
    if (password_verify($password_actual, $usuario['contraseña'])) {
        if ($nuevo_password === $confirmar_password) {
            if (strlen($nuevo_password) >= 6) {
                $nuevo_password_hash = password_hash($nuevo_password, PASSWORD_DEFAULT);
                $sql_password = "UPDATE usuarios SET contraseña = ? WHERE id_usuario = ?";
                $stmt_password = $conex->prepare($sql_password);
                $stmt_password->bind_param("si", $nuevo_password_hash, $usuario_id);
                
                if ($stmt_password->execute()) {
                    $mensaje = "Contraseña actualizada correctamente.";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar la contraseña. Intente nuevamente.";
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "La nueva contraseña debe tener al menos 6 caracteres.";
                $tipo_mensaje = "error";
            }
        } else {
            $mensaje = "Las contraseñas nuevas no coinciden.";
            $tipo_mensaje = "error";
        }
    } else {
        $mensaje = "La contraseña actual es incorrecta.";
        $tipo_mensaje = "error";
    }
}

// Procesar cambio de foto
if (isset($_POST['cambiar_foto']) && isset($_FILES['foto'])) {
    $foto = $_FILES['foto'];
    
    // Validar que sea una imagen
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (in_array($foto['type'], $allowed_types)) {
        // Validar tamaño (máximo 2MB)
        if ($foto['size'] <= 2097152) {
            $extension = pathinfo($foto['name'], PATHINFO_EXTENSION);
            $nombre_foto = "usuario_" . $usuario_id . "_" . time() . "." . $extension;
            $ruta_foto = "fotos_usuarios/" . $nombre_foto;
            
            if (move_uploaded_file($foto['tmp_name'], $ruta_foto)) {
                // Eliminar foto anterior si no es la predeterminada
                if (!empty($usuario['foto']) && $usuario['foto'] != 'default.png') {
                    $ruta_anterior = "fotos_usuarios/" . $usuario['foto'];
                    if (file_exists($ruta_anterior)) {
                        unlink($ruta_anterior);
                    }
                }
                
                // Actualizar en la base de datos
                $sql_foto = "UPDATE usuarios SET foto = ? WHERE id_usuario = ?";
                $stmt_foto = $conex->prepare($sql_foto);
                $stmt_foto->bind_param("si", $nombre_foto, $usuario_id);
                
                if ($stmt_foto->execute()) {
                    $mensaje = "Foto de perfil actualizada correctamente.";
                    $tipo_mensaje = "success";
                    
                    // Actualizar sesión
                    $_SESSION['usuario_foto'] = $nombre_foto;
                    
                    // Recargar datos del usuario
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $usuario = $result->fetch_assoc();
                } else {
                    $mensaje = "Error al actualizar la foto en la base de datos.";
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "Error al subir la imagen.";
                $tipo_mensaje = "error";
            }
        } else {
            $mensaje = "La imagen es demasiado grande. El tamaño máximo permitido es 2MB.";
            $tipo_mensaje = "error";
        }
    } else {
        $mensaje = "Formato de imagen no válido. Use JPG, PNG o GIF.";
        $tipo_mensaje = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Perfil - Sistema Académico</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #045712ff;
      --secondary: #056622ff;
      --accent: #27ae60;
      --light: #ecf0f1;
      --dark: #2c3e50;
      --danger: #e74c3c;
      --warning: #f39c12;
      --success: #2ecc71;
      --info: #17a2b8;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f7fa;
      color: var(--dark);
      line-height: 1.6;
    }
    
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }

    /* Botón Volver */
    .back-button {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 20px;
      background: var(--primary);
      color: white;
      text-decoration: none;
      border-radius: 8px;
      margin-bottom: 20px;
      transition: all 0.3s;
      font-weight: 500;
    }

    .back-button:hover {
      background: var(--secondary);
      transform: translateY(-2px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    
    .profile-header {
      display: flex;
      align-items: center;
      background: white;
      border-radius: 10px;
      padding: 30px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      margin-bottom: 30px;
    }
    
    .profile-avatar {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      border: 5px solid var(--primary);
      margin-right: 30px;
    }
    
    .profile-info h1 {
      font-size: 28px;
      margin-bottom: 5px;
      color: var(--dark);
    }
    
    .profile-role {
      display: inline-block;
      background: var(--primary);
      color: white;
      padding: 5px 15px;
      border-radius: 20px;
      font-size: 14px;
      margin-bottom: 15px;
    }
    
    .profile-stats {
      display: flex;
      gap: 20px;
      margin-top: 15px;
    }
    
    .stat {
      text-align: center;
    }
    
    .stat-value {
      font-size: 24px;
      font-weight: bold;
      color: var(--primary);
    }
    
    .stat-label {
      font-size: 14px;
      color: #666;
    }
    
    .profile-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
    }
    
    .card {
      background: white;
      border-radius: 10px;
      padding: 25px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 1px solid #eee;
    }
    
    .card-title {
      font-size: 20px;
      color: var(--dark);
    }
    
    .card-icon {
      color: var(--primary);
      font-size: 24px;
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
    
    .form-control {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 16px;
      transition: all 0.3s;
    }
    
    .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(4, 87, 18, 0.1);
      outline: none;
    }
    
    .btn {
      display: inline-block;
      padding: 12px 25px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      cursor: pointer;
      transition: all 0.3s;
      text-align: center;
    }
    
    .btn:hover {
      background: var(--secondary);
      transform: translateY(-2px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    
    .btn-block {
      display: block;
      width: 100%;
    }
    
    .btn-danger {
      background: var(--danger);
    }
    
    .btn-danger:hover {
      background: #c0392b;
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
    
    .alert-warning {
      background: #fff3cd;
      color: #856404;
      border: 1px solid #ffeaa7;
    }
    
    .info-item {
      display: flex;
      margin-bottom: 15px;
      padding-bottom: 15px;
      border-bottom: 1px solid #f0f0f0;
    }
    
    .info-label {
      width: 150px;
      font-weight: 500;
      color: #666;
    }
    
    .info-value {
      flex: 1;
      color: var(--dark);
    }
    
    .photo-upload {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
    }
    
    .photo-preview {
      width: 200px;
      height: 200px;
      border-radius: 50%;
      object-fit: cover;
      border: 5px solid var(--primary);
      margin-bottom: 20px;
    }
    
    .file-input {
      display: none;
    }
    
    .file-label {
      display: inline-block;
      padding: 10px 20px;
      background: var(--primary);
      color: white;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s;
      margin-bottom: 10px;
    }
    
    .file-label:hover {
      background: var(--secondary);
    }
    
    .file-name {
      font-size: 14px;
      color: #666;
      margin-bottom: 15px;
    }
    
    .password-toggle {
      position: relative;
    }
    
    .password-toggle i {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #666;
    }
    
    @media (max-width: 768px) {
      .profile-header {
        flex-direction: column;
        text-align: center;
      }
      
      .profile-avatar {
        margin-right: 0;
        margin-bottom: 20px;
      }
      
      .profile-content {
        grid-template-columns: 1fr;
      }
      
      .info-item {
        flex-direction: column;
      }
      
      .info-label {
        width: 100%;
        margin-bottom: 5px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <!-- Botón Volver -->
    <a href="dashboard.php" class="back-button">
      <i class="fas fa-arrow-left"></i>
      Volver al Dashboard
    </a>
    
    <!-- Encabezado del perfil -->
    <div class="profile-header">
      <img src="fotos_usuarios/<?php echo !empty($usuario['foto']) ? $usuario['foto'] : 'default.png'; ?>" 
           alt="Foto de perfil" class="profile-avatar"
           onerror="this.src='fotos_usuarios/default.png'">
      <div class="profile-info">
        <h1><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></h1>
        <span class="profile-role"><?php echo htmlspecialchars($usuario['rol']); ?></span>
        <p>Miembro desde <?php echo date('d/m/Y', strtotime($usuario['fecha'])); ?></p>
        
        <div class="profile-stats">
          <div class="stat">
            <div class="stat-value"><?php echo date('Y') - date('Y', strtotime($usuario['fecha'])); ?></div>
            <div class="stat-label">Años en el sistema</div>
          </div>
          <div class="stat">
            <div class="stat-value"><?php echo $usuario['estado']; ?></div>
            <div class="stat-label">Estado</div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Mensajes de alerta -->
    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-<?php echo $tipo_mensaje; ?>">
        <?php echo $mensaje; ?>
      </div>
    <?php endif; ?>
    
    <div class="profile-content">
      <!-- Columna izquierda: Información personal y cambio de foto -->
      <div>
        <!-- Información personal -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Información Personal</h2>
            <i class="fas fa-user card-icon"></i>
          </div>
          
          <div class="info-item">
            <div class="info-label">Nombre completo:</div>
            <div class="info-value"><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></div>
          </div>
          
          <div class="info-item">
            <div class="info-label">Género:</div>
            <div class="info-value"><?php echo !empty($usuario['genero']) ? htmlspecialchars($usuario['genero']) : 'No especificado'; ?></div>
          </div>
          
          <div class="info-item">
            <div class="info-label">Tipo de documento:</div>
            <div class="info-value"><?php echo !empty($usuario['tipo_documento']) ? htmlspecialchars($usuario['tipo_documento']) : 'No especificado'; ?></div>
          </div>
          
          <div class="info-item">
            <div class="info-label">Número de documento:</div>
            <div class="info-value"><?php echo htmlspecialchars($usuario['numerodocumento']); ?></div>
          </div>
          
          <div class="info-item">
            <div class="info-label">Especialidad:</div>
            <div class="info-value"><?php echo !empty($usuario['especialidad']) ? htmlspecialchars($usuario['especialidad']) : 'No asignada'; ?></div>
          </div>
        </div>
        
        <!-- Cambiar foto de perfil -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Foto de Perfil</h2>
            <i class="fas fa-camera card-icon"></i>
          </div>
          
          <div class="photo-upload">
            <img src="fotos_usuarios/<?php echo !empty($usuario['foto']) ? $usuario['foto'] : 'default.png'; ?>" 
                 alt="Foto de perfil" class="photo-preview"
                 onerror="this.src='fotos_usuarios/default.png'">
            
            <form method="post" enctype="multipart/form-data">
              <input type="file" name="foto" id="foto" class="file-input" accept="image/*">
              <label for="foto" class="file-label">
                <i class="fas fa-upload"></i> Seleccionar Imagen
              </label>
              <div id="file-name" class="file-name">No se ha seleccionado ningún archivo</div>
              <button type="submit" name="cambiar_foto" class="btn btn-block">Actualizar Foto</button>
            </form>
          </div>
        </div>
      </div>
      
      <!-- Columna derecha: Editar información y cambiar contraseña -->
      <div>
        <!-- Editar información personal -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Editar Información</h2>
            <i class="fas fa-edit card-icon"></i>
          </div>
          
          <form method="post">
            <div class="form-group">
              <label class="form-label" for="nombre">Nombre *</label>
              <input type="text" id="nombre" name="nombre" class="form-control" 
                     value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
            </div>
            
            <div class="form-group">
              <label class="form-label" for="apellido">Apellido *</label>
              <input type="text" id="apellido" name="apellido" class="form-control" 
                     value="<?php echo htmlspecialchars($usuario['apellido']); ?>" required>
            </div>
            
            <div class="form-group">
              <label class="form-label" for="telefono">Teléfono</label>
              <input type="tel" id="telefono" name="telefono" class="form-control" 
                     value="<?php echo htmlspecialchars($usuario['telefono']); ?>">
            </div>
            
            <div class="form-group">
              <label class="form-label" for="direccion">Dirección</label>
              <input type="text" id="direccion" name="direccion" class="form-control" 
                     value="<?php echo htmlspecialchars($usuario['direccion']); ?>">
            </div>
            
            <div class="form-group">
              <label class="form-label" for="correo">Correo Electrónico *</label>
              <input type="email" id="correo" name="correo" class="form-control" 
                     value="<?php echo htmlspecialchars($usuario['correo']); ?>" required>
            </div>
            
            <button type="submit" class="btn btn-block">Guardar Cambios</button>
          </form>
        </div>
        
        <!-- Cambiar contraseña -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Cambiar Contraseña</h2>
            <i class="fas fa-lock card-icon"></i>
          </div>
          
          <form method="post">
            <div class="form-group password-toggle">
              <label class="form-label" for="password_actual">Contraseña Actual</label>
              <input type="password" id="password_actual" name="password_actual" class="form-control" required>
              <i class="fas fa-eye" id="togglePasswordActual"></i>
            </div>
            
            <div class="form-group password-toggle">
              <label class="form-label" for="nuevo_password">Nueva Contraseña</label>
              <input type="password" id="nuevo_password" name="nuevo_password" class="form-control" required>
              <i class="fas fa-eye" id="togglePasswordNuevo"></i>
            </div>
            
            <div class="form-group password-toggle">
              <label class="form-label" for="confirmar_password">Confirmar Nueva Contraseña</label>
              <input type="password" id="confirmar_password" name="confirmar_password" class="form-control" required>
              <i class="fas fa-eye" id="togglePasswordConfirmar"></i>
            </div>
            
            <button type="submit" name="cambiar_password" class="btn btn-block">Cambiar Contraseña</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Mostrar nombre del archivo seleccionado
    document.getElementById('foto').addEventListener('change', function(e) {
      const fileName = e.target.files[0] ? e.target.files[0].name : 'No se ha seleccionado ningún archivo';
      document.getElementById('file-name').textContent = fileName;
      
      // Vista previa de la imagen
      if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          document.querySelector('.photo-preview').src = e.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
      }
    });
    
    // Alternar visibilidad de contraseñas
    document.getElementById('togglePasswordActual').addEventListener('click', function() {
      const passwordField = document.getElementById('password_actual');
      const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordField.setAttribute('type', type);
      this.classList.toggle('fa-eye-slash');
    });
    
    document.getElementById('togglePasswordNuevo').addEventListener('click', function() {
      const passwordField = document.getElementById('nuevo_password');
      const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordField.setAttribute('type', type);
      this.classList.toggle('fa-eye-slash');
    });
    
    document.getElementById('togglePasswordConfirmar').addEventListener('click', function() {
      const passwordField = document.getElementById('confirmar_password');
      const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordField.setAttribute('type', type);
      this.classList.toggle('fa-eye-slash');
    });
  </script>
</body>
</html>
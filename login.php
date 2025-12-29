<?php
session_start();
require_once("conexion/bd.php");

// Verificar si ya está logueado
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit;
}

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

$error = "";

// Procesar el formulario de login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = trim($_POST['correo']);
    $contrasena = $_POST['contrasena'];
    
    if (!empty($correo) && !empty($contrasena)) {
        // Buscar usuario por correo
        $stmt = $conex->prepare("SELECT u.*, r.nombre as rol FROM usuarios u INNER JOIN roles r ON u.id_rol = r.id_rol WHERE u.correo = ? AND u.estado = 'Activo'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            
            // Verificar contraseña
            if (password_verify($contrasena, $usuario['contraseña'])) {
                // Iniciar sesión
                $_SESSION['usuario_id'] = $usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'] . ' ' . $usuario['apellido'];
                $_SESSION['usuario_rol'] = $usuario['rol'];
                $_SESSION['usuario_foto'] = $usuario['foto'];
                
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Contraseña incorrecta";
            }
        } else {
            $error = "Usuario no encontrado o inactivo";
        }
    } else {
        $error = "Por favor complete todos los campos";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($configuracion['nombre']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
  <style>
    :root {
        /* Colores del logo */
        --primary: #4E8F36;      /* Verde oscuro */
        --secondary: #09681dff;    /* Verde claro */
        --accent: #5BA83F;       /* Verde medio */
        --light: #f3f7f3;
        --dark: #264420;
        --gray: #95a5a6;
        --danger: #e74c3c;
        --blacK: #7aeb6bff;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', Arial, sans-serif;
    }

    body {
        background: linear-gradient(135deg, var(--blacK));
        color: #333;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .login-container {
        display: flex;
        width: 900px;
        height: 550px;
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        animation: fadeIn 0.7s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .login-left {
        flex: 1;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
    }

    .school-info {
        text-align: center;
        z-index: 2;
    }

    .school-logo {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid rgba(255, 255, 255, 0.3);
        margin: 0 auto 20px;
        box-shadow: 0 0 25px rgba(0, 0, 0, 0.2);
    }

    .school-name {
        font-size: 1.7rem;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .school-motto {
        font-size: 1rem;
        opacity: 0.9;
        font-style: italic;
        margin-bottom: 25px;
    }

    .login-right {
        flex: 1;
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: white;
    }

    .login-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .login-title {
        font-size: 1.8rem;
        color: var(--primary);
        margin-bottom: 10px;
        font-weight: 600;
    }

    .login-subtitle {
        color: var(--gray);
        font-size: 1rem;
    }

    .form-group {
        margin-bottom: 18px;
        position: relative;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
        font-size: 0.9rem;
    }

    .form-input {
        width: 100%;
        padding: 14px 15px;
        border: 1px solid #c9d8c4;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-input:focus {
        border-color: var(--secondary);
        box-shadow: 0 0 0 3px rgba(108,194,74,0.25);
        outline: none;
    }

    .btn-login {
        width: 100%;
        padding: 14px;
        background: var(--accent);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 10px;
    }

    .btn-login:hover {
        background: var(--secondary);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(108, 194, 74, 0.3);
    }

    .error-message {
        background: rgba(231, 76, 60, 0.1);
        color: var(--danger);
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
        display: none;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .login-container {
            flex-direction: column;
            height: auto;
            width: 100%;
            max-width: 500px;
        }

        .login-left {
            padding: 30px;
        }

        .school-logo {
            width: 80px;
            height: 80px;
        }

        .school-name {
            font-size: 1.4rem;
        }
    }
</style>

</head>
<body>
    <div class="login-container" id="loginContainer">
        <div class="login-left">
            <div class="school-info">
                <img src="<?php echo htmlspecialchars($configuracion['logo']); ?>" alt="Logo <?php echo htmlspecialchars($configuracion['nombre']); ?>" class="school-logo" onerror="this.src='logos/logo.png'">
                <h2 class="school-name"><?php echo htmlspecialchars($configuracion['nombre']); ?></h2>
                <p class="school-motto">Formando líderes del mañana</p>
                
                <ul class="features-list">
                    <li><i class="fas fa-graduation-cap"></i> Educación de calidad</li>
                    <li><i class="fas fa-users"></i> Comunidad integrada</li>
                    <li><i class="fas fa-book"></i> Amplia biblioteca virtual</li>
                    <li><i class="fas fa-chart-line"></i> Seguimiento académico</li>
                </ul>
            </div>
        </div>
        
        <div class="login-right">
            <div class="login-header">
                <h2 class="login-title">Iniciar Sesión</h2>
                <p class="login-subtitle">Ingresa a tu cuenta para continuar</p>
            </div>
            
            <div class="error-message" id="errorMessage">
                <i class="fas fa-exclamation-circle"></i> <span id="errorText"></span>
            </div>
            
            <form method="post" id="loginForm">
                <div class="form-group">
                    <label for="correo" class="form-label">Correo Institucional</label>
                    <input type="email" id="correo" name="correo" class="form-input" placeholder="usuario@iestpcolegio.edu.pe" required>
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                
                <div class="form-group">
                    <label for="contrasena" class="form-label">Contraseña</label>
                    <input type="password" id="contrasena" name="contrasena" class="form-input" placeholder="Ingresa tu contraseña" required>
                    <i class="fas fa-lock input-icon"></i>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </button>
            </form>
            
            <div class="footer-links">
                <p>¿Necesitas ayuda? <a href="#">Contacta con soporte</a></p>
                <p><?php echo htmlspecialchars($configuracion['telefono']); ?> - <?php echo htmlspecialchars($configuracion['direccion']); ?></p>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const loginForm = document.getElementById('loginForm');
        const errorMessage = document.getElementById('errorMessage');
        const errorText = document.getElementById('errorText');
        const loginContainer = document.getElementById('loginContainer');
        
        <?php if (!empty($error)): ?>
            errorText.textContent = '<?php echo $error; ?>';
            errorMessage.style.display = 'block';
            loginContainer.classList.add('shake');
            
            // Quitar la animación después de que termine
            setTimeout(() => {
                loginContainer.classList.remove('shake');
            }, 500);
        <?php endif; ?>
        
        loginForm.addEventListener('submit', function(e) {
            const correo = document.getElementById('correo').value;
            const contrasena = document.getElementById('contrasena').value;
            
            if (!correo || !contrasena) {
                e.preventDefault();
                errorText.textContent = 'Por favor complete todos los campos';
                errorMessage.style.display = 'block';
                loginContainer.classList.add('shake');
                
                setTimeout(() => {
                    loginContainer.classList.remove('shake');
                }, 500);
            }
        });
    });
    </script>
</body>
</html>
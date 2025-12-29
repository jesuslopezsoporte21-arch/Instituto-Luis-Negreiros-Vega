<?php
session_start();
require_once("conexion/bd.php");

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

// URL de la cámara IP
$ip_camara = "http://192.168.18.31:8080/";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cámaras de Seguridad</title>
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

        /* Botón conectar cámara */
        .btn-conectar {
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

        .btn-conectar i {
            margin-right: 8px;
        }

        .btn-conectar:hover {
            background: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(39, 174, 96, 0.4);
        }

        /* Contenedor de la cámara */
        .camara-container {
            width: 100%;
            margin-top: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: none; /* Inicialmente oculto */
        }

        .camara-frame {
            width: 100%;
            height: 500px;
            border: none;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }

        .camara-placeholder {
            text-align: center;
            padding: 40px;
        }

        .camara-placeholder i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--gray);
        }

        .camara-placeholder p {
            font-size: 1.1rem;
        }

        .camara-controls {
            background: var(--primary);
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .camara-info {
            color: white;
            font-weight: 500;
        }

        .camara-actions {
            display: flex;
            gap: 10px;
        }

        .btn-camara {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-camara:hover {
            background: rgba(255,255,255,0.3);
        }

        .btn-camara.danger {
            background: rgba(231, 76, 60, 0.2);
        }

        .btn-camara.danger:hover {
            background: rgba(231, 76, 60, 0.3);
        }

        /* Estado de conexión */
        .estado-conexion {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .estado-indicador {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--gray);
        }

        .estado-indicador.activo {
            background: var(--success);
            box-shadow: 0 0 10px rgba(46, 204, 113, 0.5);
        }

        .estado-texto {
            font-weight: 500;
        }

        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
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
            
            .camara-frame {
                height: 300px;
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
            <p class="school-motto">Sistema de Seguridad</p>
        </div>
        <?php require_once("materiales/sidebar.php"); ?>
    </div>

    <!-- Header -->
    <div class="header">
        <div class="page-title">Cámaras de Seguridad</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Sistema de Cámaras de Seguridad</h1>
            
            <div class="estado-conexion">
                <div class="estado-indicador" id="estadoIndicador"></div>
                <span class="estado-texto" id="estadoTexto">Cámara desconectada</span>
            </div>
            
            <button type="button" class="btn-conectar" id="btnConectarCamara">
                <i class="fas fa-video"></i> Conectar Cámara
            </button>
            
            <div class="camara-container" id="camaraContainer">
                <div class="camara-controls">
                    <div class="camara-info">
                        <i class="fas fa-video"></i> Cámara IP: 192.168.18.31:8080
                    </div>
                    <div class="camara-actions">
                        <button class="btn-camara" id="btnCapturar">
                            <i class="fas fa-camera"></i> Capturar
                        </button>
                        <button class="btn-camara danger" id="btnDesconectar">
                            <i class="fas fa-power-off"></i> Desconectar
                        </button>
                    </div>
                </div>
                <div class="camara-frame" id="camaraFrame">
                    <div class="camara-placeholder" id="camaraPlaceholder">
                        <i class="fas fa-video-slash"></i>
                        <p>Presiona "Conectar Cámara" para ver la transmisión</p>
                    </div>
                    <iframe id="streamFrame" style="display:none; width:100%; height:100%; border:none;"></iframe>
                </div>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnConectar = document.getElementById('btnConectarCamara');
    const btnDesconectar = document.getElementById('btnDesconectar');
    const btnCapturar = document.getElementById('btnCapturar');
    const camaraContainer = document.getElementById('camaraContainer');
    const camaraPlaceholder = document.getElementById('camaraPlaceholder');
    const streamFrame = document.getElementById('streamFrame');
    const estadoIndicador = document.getElementById('estadoIndicador');
    const estadoTexto = document.getElementById('estadoTexto');
    
    // URL de la cámara IP
    const ipCamara = "http://192.168.18.31:8080/";
    
    // Conectar cámara
    btnConectar.addEventListener('click', function() {
        // Mostrar el contenedor de la cámara
        camaraContainer.style.display = 'block';
        
        // Ocultar placeholder y mostrar iframe
        camaraPlaceholder.style.display = 'none';
        streamFrame.style.display = 'block';
        
        // Cargar la transmisión de la cámara
        streamFrame.src = ipCamara + "video";
        
        // Actualizar estado
        estadoIndicador.classList.add('activo');
        estadoTexto.textContent = 'Cámara conectada';
        
        // Mostrar mensaje de éxito
        Swal.fire({
            icon: 'success',
            title: 'Cámara Conectada',
            text: 'La cámara se ha conectado correctamente',
            timer: 2000,
            showConfirmButton: false
        });
    });
    
    // Desconectar cámara
    btnDesconectar.addEventListener('click', function() {
        // Ocultar iframe y mostrar placeholder
        streamFrame.style.display = 'none';
        camaraPlaceholder.style.display = 'flex';
        
        // Detener la transmisión
        streamFrame.src = '';
        
        // Actualizar estado
        estadoIndicador.classList.remove('activo');
        estadoTexto.textContent = 'Cámara desconectada';
        
        // Mostrar mensaje de desconexión
        Swal.fire({
            icon: 'info',
            title: 'Cámara Desconectada',
            text: 'La cámara se ha desconectado',
            timer: 2000,
            showConfirmButton: false
        });
    });
    
    // Capturar imagen
    btnCapturar.addEventListener('click', function() {
        // Crear un enlace para descargar la captura
        const enlaceCaptura = document.createElement('a');
        enlaceCaptura.href = ipCamara + "photo.jpg";
        enlaceCaptura.target = "_blank";
        enlaceCaptura.download = "captura_camara_" + new Date().toISOString().replace(/[:.]/g, '-') + ".jpg";
        
        // Simular clic en el enlace
        document.body.appendChild(enlaceCaptura);
        enlaceCaptura.click();
        document.body.removeChild(enlaceCaptura);
        
        // Mostrar mensaje de captura
        Swal.fire({
            icon: 'success',
            title: 'Captura Realizada',
            text: 'La imagen se ha guardado correctamente',
            timer: 2000,
            showConfirmButton: false
        });
    });
});
</script>
</body>
</html>
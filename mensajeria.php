<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// --- Cambiar estado del mensaje ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["cambiar_estado"])) {
    $id = intval($_POST["id_mensaje"]);
    $estado = $_POST["estado"];
    $stmt = $conex->prepare("UPDATE mensajes SET estado=? WHERE id_mensaje=?");
    $stmt->bind_param("si", $estado, $id);
    if ($stmt->execute()) {
        header("Location: mensajeria.php?respuesta=updated");
    } else {
        header("Location: mensajeria.php?respuesta=error");
    }
    $stmt->close();
    exit;
}

// --- Eliminar mensaje ---
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conex->query("DELETE FROM mensajes WHERE id_mensaje=$id");
    header("Location: mensajeria.php?respuesta=deleted");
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

// --- Consultar mensajes ---
$sql = "SELECT * FROM mensajes ORDER BY fecha DESC";
$resultado = $conex->query($sql);

// Función para obtener iniciales del nombre
function obtenerIniciales($nombre) {
    $palabras = explode(' ', $nombre);
    $iniciales = '';
    
    if (count($palabras) >= 2) {
        $iniciales = substr($palabras[0], 0, 1) . substr($palabras[count($palabras)-1], 0, 1);
    } else {
        $iniciales = substr($nombre, 0, 2);
    }
    
    return strtoupper($iniciales);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes Recibidos</title>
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
            --card-bg: #ffffff;
            --border-color: #e1e8ed;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', Arial, sans-serif;
        }

        body {
            background: white;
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
            background: white;
        }

        .card {
            background: white;
            border-radius: 12px;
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

        /* ====== TARJETAS DE MENSAJES ====== */
        .mensajes-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
        }

        .mensaje-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 22px;
            transition: all 0.3s ease;
            border: 2px solid var(--border-color);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .mensaje-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: var(--secondary);
        }

        .mensaje-header {
            display: flex;
            align-items: center;
            margin-bottom: 18px;
        }

        .avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.3rem;
            margin-right: 18px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .mensaje-info {
            flex: 1;
        }

        .mensaje-nombre {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 4px;
            font-size: 1.1rem;
        }

        .mensaje-correo {
            color: var(--secondary);
            font-size: 0.9rem;
            margin-bottom: 4px;
            font-weight: 500;
        }

        .mensaje-fecha {
            color: var(--gray);
            font-size: 0.85rem;
        }

        .mensaje-asunto {
            font-weight: 600;
            color: var(--primary);
            margin: 12px 0 8px 0;
            font-size: 1rem;
        }

        .mensaje-preview {
            margin: 15px 0;
            color: #555;
            line-height: 1.5;
            max-height: 65px;
            overflow: hidden;
            position: relative;
            font-size: 0.95rem;
        }

        .mensaje-preview:after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40%;
            height: 20px;
            background: linear-gradient(to right, transparent, var(--card-bg));
        }

        .mensaje-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 18px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        .estado-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .estado-pendiente {
            background: rgba(243, 156, 18, 0.15);
            color: var(--warning);
            border: 1px solid rgba(243, 156, 18, 0.3);
        }

        .estado-revisado {
            background: rgba(46, 204, 113, 0.15);
            color: var(--success);
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .btn-vermas {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-vermas:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        /* BOTÓN DE OPCIONES */
        .btn-opciones {
            background: #f8f9fa;
            border: 1px solid var(--border-color);
            color: var(--dark);
            font-size: 1rem;
            cursor: pointer;
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .btn-opciones:hover {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }

        /* MODAL DE OPCIONES */
        .modal-opciones-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3000; /* Mayor z-index para estar encima */
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-opciones-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-opciones {
            background: white;
            border-radius: 16px;
            width: 450px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .modal-opciones-overlay.active .modal-opciones {
            transform: translateY(0);
        }

        .modal-opciones-header {
            padding: 22px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 16px 16px 0 0;
        }

        .modal-opciones-title {
            font-size: 1.4rem;
            color: var(--primary);
            font-weight: 600;
        }

        .modal-opciones-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: all 0.3s ease;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-opciones-close:hover {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .modal-opciones-body {
            padding: 25px;
        }

        .opciones-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .opcion-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            font-weight: 500;
            text-align: left;
        }

        .opcion-btn.cambiar-estado {
            background: rgba(52, 152, 219, 0.1);
            color: var(--secondary);
            border: 1px solid rgba(52, 152, 219, 0.3);
        }

        .opcion-btn.cambiar-estado:hover:not(:disabled) {
            background: var(--secondary);
            color: white;
        }

        .opcion-btn.eliminar {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .opcion-btn.eliminar:hover:not(:disabled) {
            background: var(--danger);
            color: white;
        }

        .opcion-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .opcion-btn i {
            font-size: 1.2rem;
            width: 24px;
        }

        .no-records {
            padding: 40px;
            text-align: center;
            color: var(--gray);
            font-style: italic;
            grid-column: 1 / -1;
            font-size: 1.1rem;
        }

        .no-records i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #bdc3c7;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Modal Ver Mensaje */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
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
            border-radius: 16px;
            width: 650px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-header {
            padding: 22px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 16px 16px 0 0;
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
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .modal-body {
            padding: 25px;
        }

        .mensaje-detalle {
            margin-bottom: 20px;
        }

        .detalle-item {
            margin-bottom: 18px;
        }

        .detalle-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 6px;
            display: block;
            font-size: 1rem;
        }

        .detalle-valor {
            color: #555;
            line-height: 1.5;
            font-size: 1rem;
        }

        .mensaje-contenido {
            background: #f8f9fa;
            padding: 18px;
            border-radius: 10px;
            margin-top: 10px;
            line-height: 1.6;
            border-left: 4px solid var(--secondary);
            font-size: 1rem;
        }

        /* Estilos para SweetAlert2 */
        .swal2-container {
            z-index: 4000 !important; /* Mayor que los modales */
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
            
            .mensajes-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .mensajes-container {
                grid-template-columns: 1fr;
            }
            
            .mensaje-card {
                padding: 18px;
            }
            
            .mensaje-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .avatar {
                margin-bottom: 12px;
            }
            
            .mensaje-actions {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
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
        <div class="page-title">Mensajes Recibidos</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Bandeja de Mensajes</h1>
            
            <div class="mensajes-container">
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                        <div class="mensaje-card">
                            <div class="mensaje-header">
                                <div class="avatar">
                                    <?php echo obtenerIniciales($fila["nombre"]); ?>
                                </div>
                                <div class="mensaje-info">
                                    <div class="mensaje-nombre"><?= htmlspecialchars($fila["nombre"]); ?></div>
                                    <div class="mensaje-correo"><?= htmlspecialchars($fila["correousuario"]); ?></div>
                                    <div class="mensaje-fecha"><?= date("d/m/Y H:i", strtotime($fila["fecha"])); ?></div>
                                </div>
                            </div>
                            
                            <div class="mensaje-asunto"><?= htmlspecialchars($fila["asunto"]); ?></div>
                            
                            <div class="mensaje-preview">
                                <?= htmlspecialchars($fila["mensaje"]); ?>
                            </div>
                            
                            <div class="mensaje-actions">
                                <span class="estado-badge <?= $fila["estado"] == 'Pendiente' ? 'estado-pendiente' : 'estado-revisado'; ?>">
                                    <?= $fila["estado"]; ?>
                                </span>
                                
                                <button class="btn-vermas" 
                                        data-id="<?= $fila["id_mensaje"]; ?>"
                                        data-nombre="<?= htmlspecialchars($fila["nombre"]); ?>"
                                        data-correo="<?= htmlspecialchars($fila["correousuario"]); ?>"
                                        data-asunto="<?= htmlspecialchars($fila["asunto"]); ?>"
                                        data-mensaje="<?= htmlspecialchars($fila["mensaje"]); ?>"
                                        data-fecha="<?= $fila["fecha"]; ?>"
                                        data-estado="<?= $fila["estado"]; ?>">
                                    <i class="fas fa-eye"></i> Ver más
                                </button>
                                
                                <!-- BOTÓN DE OPCIONES QUE ABRE MODAL -->
                                <button class="btn-opciones" 
                                        data-id="<?= $fila["id_mensaje"]; ?>"
                                        data-estado="<?= $fila["estado"]; ?>">
                                    <i class="fas fa-cog"></i> Opciones
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-records">
                        <i class="fas fa-inbox"></i><br>
                        NO HAY MENSAJES RECIBIDOS
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Ver Mensaje -->
    <div class="modal-overlay" id="modalVerMensajeOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Detalle del Mensaje</h3>
                <button type="button" class="modal-close" id="btnCerrarModal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="mensaje-detalle">
                    <div class="detalle-item">
                        <span class="detalle-label">Remitente:</span>
                        <div class="detalle-valor" id="detalle-nombre"></div>
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Correo:</span>
                        <div class="detalle-valor" id="detalle-correo"></div>
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Fecha:</span>
                        <div class="detalle-valor" id="detalle-fecha"></div>
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Asunto:</span>
                        <div class="detalle-valor" id="detalle-asunto"></div>
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Mensaje:</span>
                        <div class="mensaje-contenido" id="detalle-mensaje"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Opciones -->
    <div class="modal-opciones-overlay" id="modalOpcionesOverlay">
        <div class="modal-opciones">
            <div class="modal-opciones-header">
                <h3 class="modal-opciones-title">Opciones del Mensaje</h3>
                <button type="button" class="modal-opciones-close" id="btnCerrarOpciones">&times;</button>
            </div>
            <div class="modal-opciones-body">
                <div class="opciones-container">
                    <button class="opcion-btn cambiar-estado" id="btnCambiarEstado">
                        <i class="fas fa-check-circle"></i>
                        <span id="textoCambiarEstado">Marcar como Revisado</span>
                    </button>
                    <button class="opcion-btn eliminar" id="btnEliminarMensaje">
                        <i class="fas fa-trash-alt"></i>
                        <span>Eliminar Mensaje</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para cambiar estado -->
    <form method="post" id="formCambiarEstado" style="display: none;">
        <input type="hidden" name="id_mensaje" id="id_mensaje_estado">
        <input type="hidden" name="estado" id="estado_mensaje" value="Revisado">
        <input type="hidden" name="cambiar_estado" value="1">
    </form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Variables globales
    let mensajeActualId = null;
    let mensajeActualEstado = null;

    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "updated"): ?>
        Swal.fire({
            icon: "success", 
            title: "¡Actualizado!", 
            text: "Estado del mensaje actualizado correctamente",
            timer: 2000,
            showConfirmButton: false,
            didClose: () => {
                window.location.href = "mensajeria.php";
            }
        });
    <?php elseif ($respuesta == "error"): ?>
        Swal.fire({
            icon: "error", 
            title: "Error", 
            text: "Ocurrió un error al procesar la solicitud",
            timer: 2000,
            showConfirmButton: false,
            didClose: () => {
                window.location.href = "mensajeria.php";
            }
        });
    <?php elseif ($respuesta == "deleted"): ?>
        Swal.fire({
            icon: "success", 
            title: "¡Eliminado!", 
            text: "Mensaje eliminado correctamente",
            timer: 2000,
            showConfirmButton: false,
            didClose: () => {
                window.location.href = "mensajeria.php";
            }
        });
    <?php endif; ?>

    // Modal Ver Mensaje
    const modalVerMensaje = document.getElementById('modalVerMensajeOverlay');
    document.getElementById('btnCerrarModal').onclick = () => modalVerMensaje.classList.remove('active');

    // Cerrar modal al hacer clic fuera
    modalVerMensaje.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });

    // Modal de Opciones
    const modalOpciones = document.getElementById('modalOpcionesOverlay');
    const btnCerrarOpciones = document.getElementById('btnCerrarOpciones');
    const btnCambiarEstado = document.getElementById('btnCambiarEstado');
    const btnEliminarMensaje = document.getElementById('btnEliminarMensaje');
    const textoCambiarEstado = document.getElementById('textoCambiarEstado');

    btnCerrarOpciones.onclick = () => modalOpciones.classList.remove('active');

    // Cerrar modal de opciones al hacer clic fuera
    modalOpciones.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });

    // Abrir modal de opciones al hacer clic en el botón "Opciones"
    document.querySelectorAll('.btn-opciones').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Guardar datos del mensaje actual
            mensajeActualId = this.dataset.id;
            mensajeActualEstado = this.dataset.estado;
            
            // Configurar el modal según el estado del mensaje
            if (mensajeActualEstado === 'Pendiente') {
                textoCambiarEstado.textContent = 'Marcar como Revisado';
                btnCambiarEstado.disabled = false;
                btnEliminarMensaje.disabled = false;
            } else {
                textoCambiarEstado.textContent = 'Marcar como Pendiente';
                btnCambiarEstado.disabled = false;
                btnEliminarMensaje.disabled = false;
            }
            
            // Mostrar el modal
            modalOpciones.classList.add('active');
        });
    });

    // Ver mensaje completo
    document.querySelectorAll('.btn-vermas').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('detalle-nombre').textContent = this.dataset.nombre;
            document.getElementById('detalle-correo').textContent = this.dataset.correo;
            document.getElementById('detalle-asunto').textContent = this.dataset.asunto;
            document.getElementById('detalle-mensaje').textContent = this.dataset.mensaje;
            document.getElementById('detalle-fecha').textContent = new Date(this.dataset.fecha).toLocaleString('es-ES');
            modalVerMensaje.classList.add('active');
        });
    });

    // Cambiar estado desde el modal
    btnCambiarEstado.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (!mensajeActualId) return;
        
        let nuevoEstado = mensajeActualEstado === 'Pendiente' ? 'Revisado' : 'Pendiente';
        
        Swal.fire({
            title: `¿Marcar como ${nuevoEstado}?`,
            text: `El mensaje se marcará como ${nuevoEstado}`,
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: nuevoEstado === 'Revisado' ? "#27ae60" : "#f39c12",
            cancelButtonColor: "#95a5a6",
            confirmButtonText: `Sí, marcar como ${nuevoEstado}`,
            cancelButtonText: "Cancelar",
            customClass: {
                container: 'swal2-container'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Cerrar modal de opciones
                modalOpciones.classList.remove('active');
                
                // Mostrar alerta de éxito
                Swal.fire({
                    icon: "success",
                    title: "¡Actualizado!",
                    text: `El mensaje ha sido marcado como ${nuevoEstado}`,
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        container: 'swal2-container'
                    },
                    didClose: () => {
                        // Enviar formulario para cambiar estado
                        document.getElementById('id_mensaje_estado').value = mensajeActualId;
                        document.getElementById('estado_mensaje').value = nuevoEstado;
                        document.getElementById('formCambiarEstado').submit();
                    }
                });
            }
        });
    });

    // Eliminar mensaje desde el modal
    btnEliminarMensaje.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (!mensajeActualId) return;
        
        Swal.fire({
            title: "¿Eliminar mensaje?",
            text: "Esta acción no se puede deshacer. El mensaje se eliminará permanentemente.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#e74c3c",
            cancelButtonColor: "#95a5a6",
            confirmButtonText: "Sí, eliminar",
            cancelButtonText: "Cancelar",
            customClass: {
                container: 'swal2-container'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Cerrar modal de opciones
                modalOpciones.classList.remove('active');
                
                // Mostrar alerta de éxito
                Swal.fire({
                    icon: "success",
                    title: "¡Eliminado!",
                    text: "El mensaje ha sido eliminado correctamente",
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        container: 'swal2-container'
                    },
                    didClose: () => {
                        // Redirigir para eliminar
                        window.location.href = "?eliminar=" + mensajeActualId;
                    }
                });
            }
        });
    });
});
</script>
</body>
</html>
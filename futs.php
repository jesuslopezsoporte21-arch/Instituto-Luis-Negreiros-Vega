<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// --- Cambiar estado del FUT ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["cambiar_estado"])) {
    $id = intval($_POST["id_fut"]);
    $estado = $_POST["estado"];
    $stmt = $conex->prepare("UPDATE fut SET estado=? WHERE id_fut=?");
    $stmt->bind_param("si", $estado, $id);
    if ($stmt->execute()) {
        header("Location: futs.php?respuesta=updated");
    } else {
        header("Location: futs.php?respuesta=error");
    }
    $stmt->close();
    exit;
}

// --- Eliminar FUT ---
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conex->query("DELETE FROM fut WHERE id_fut=$id");
    header("Location: futs.php?respuesta=deleted");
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

// --- Consultar FUTs con joins para obtener nombres de tablas relacionadas ---
$sql = "SELECT f.*, t.nombre as tipo_documento, g.nombre as genero 
        FROM fut f 
        LEFT JOIN tipodocumento t ON f.id_tipo = t.id_tipo 
        LEFT JOIN genero g ON f.id_genero = g.id_genero 
        ORDER BY f.fecha_registro DESC";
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
    <title>Formularios Únicos de Trámite (FUT)</title>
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

        /* ====== TARJETAS DE FUTs ====== */
        .futs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
            gap: 25px;
        }

        .fut-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 22px;
            transition: all 0.3s ease;
            border: 2px solid var(--border-color);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .fut-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: var(--secondary);
        }

        .fut-header {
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

        .fut-info {
            flex: 1;
        }

        .fut-nombre {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 4px;
            font-size: 1.1rem;
        }

        .fut-documento {
            color: var(--secondary);
            font-size: 0.9rem;
            margin-bottom: 4px;
            font-weight: 500;
        }

        .fut-fecha {
            color: var(--gray);
            font-size: 0.85rem;
        }

        .fut-datos {
            margin: 15px 0;
        }

        .fut-dato {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .fut-dato-label {
            font-weight: 600;
            color: var(--dark);
        }

        .fut-dato-valor {
            color: #555;
        }

        .fut-fundamento {
            margin: 15px 0;
            color: #555;
            line-height: 1.5;
            max-height: 65px;
            overflow: hidden;
            position: relative;
            font-size: 0.95rem;
        }

        .fut-fundamento:after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40%;
            height: 20px;
            background: linear-gradient(to right, transparent, var(--card-bg));
        }

        .fut-actions {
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

        .btn-descargar {
            background: var(--success);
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
            text-decoration: none;
        }

        .btn-descargar:hover {
            background: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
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
            z-index: 3000;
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

        /* Estilos para SweetAlert2 */
        .swal2-container {
            z-index: 4000 !important;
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
            
            .futs-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .futs-container {
                grid-template-columns: 1fr;
            }
            
            .fut-card {
                padding: 18px;
            }
            
            .fut-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .avatar {
                margin-bottom: 12px;
            }
            
            .fut-actions {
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
        <div class="page-title">Formularios Únicos de Trámite (FUT)</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Formularios Únicos de Trámite Registrados</h1>
            
            <div class="futs-container">
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                        <div class="fut-card">
                            <div class="fut-header">
                                <div class="avatar">
                                    <?php echo obtenerIniciales($fila["apellidos_nombres"]); ?>
                                </div>
                                <div class="fut-info">
                                    <div class="fut-nombre"><?= htmlspecialchars($fila["apellidos_nombres"]); ?></div>
                                    <div class="fut-documento"><?= htmlspecialchars($fila["tipo_documento"]); ?>: <?= htmlspecialchars($fila["nro_documento"]); ?></div>
                                    <div class="fut-fecha"><?= date("d/m/Y H:i", strtotime($fila["fecha_registro"])); ?></div>
                                </div>
                            </div>
                            
                            <div class="fut-datos">
                                <div class="fut-dato">
                                    <span class="fut-dato-label">Especialidad:</span>
                                    <span class="fut-dato-valor"><?= htmlspecialchars($fila["especialidad"]); ?></span>
                                </div>
                                <div class="fut-dato">
                                    <span class="fut-dato-label">Ciclo/Turno:</span>
                                    <span class="fut-dato-valor"><?= htmlspecialchars($fila["ciclo"]); ?> - <?= htmlspecialchars($fila["turno"]); ?></span>
                                </div>
                                <div class="fut-dato">
                                    <span class="fut-dato-label">Código Matrícula:</span>
                                    <span class="fut-dato-valor"><?= htmlspecialchars($fila["codigo_matricula"]); ?></span>
                                </div>
                            </div>
                            
                            <div class="fut-fundamento">
                                <?= htmlspecialchars($fila["fundamento"]); ?>
                            </div>
                            
                            <div class="fut-actions">
                                <span class="estado-badge <?= $fila["estado"] == 'Pendiente' ? 'estado-pendiente' : 'estado-revisado'; ?>">
                                    <?= $fila["estado"]; ?>
                                </span>
                                
                                <a href="descargar_fut_pdf.php?id=<?= $fila["id_fut"]; ?>" class="btn-descargar" target="_blank">
                                    <i class="fas fa-file-pdf"></i> Descargar PDF
                                </a>
                                
                                <!-- BOTÓN DE OPCIONES QUE ABRE MODAL -->
                                <button class="btn-opciones" 
                                        data-id="<?= $fila["id_fut"]; ?>"
                                        data-estado="<?= $fila["estado"]; ?>">
                                    <i class="fas fa-cog"></i> Opciones
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-records">
                        <i class="fas fa-file-alt"></i><br>
                        NO HAY FORMULARIOS FUT REGISTRADOS
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Opciones -->
    <div class="modal-opciones-overlay" id="modalOpcionesOverlay">
        <div class="modal-opciones">
            <div class="modal-opciones-header">
                <h3 class="modal-opciones-title">Opciones del FUT</h3>
                <button type="button" class="modal-opciones-close" id="btnCerrarOpciones">&times;</button>
            </div>
            <div class="modal-opciones-body">
                <div class="opciones-container">
                    <button class="opcion-btn cambiar-estado" id="btnCambiarEstado">
                        <i class="fas fa-check-circle"></i>
                        <span id="textoCambiarEstado">Marcar como Revisado</span>
                    </button>
                    <button class="opcion-btn eliminar" id="btnEliminarFUT">
                        <i class="fas fa-trash-alt"></i>
                        <span>Eliminar FUT</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para cambiar estado -->
    <form method="post" id="formCambiarEstado" style="display: none;">
        <input type="hidden" name="id_fut" id="id_fut_estado">
        <input type="hidden" name="estado" id="estado_fut" value="Revisado">
        <input type="hidden" name="cambiar_estado" value="1">
    </form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Variables globales
    let futActualId = null;
    let futActualEstado = null;

    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "updated"): ?>
        Swal.fire({
            icon: "success", 
            title: "¡Actualizado!", 
            text: "Estado del FUT actualizado correctamente",
            timer: 2000,
            showConfirmButton: false,
            didClose: () => {
                window.location.href = "futs.php";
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
                window.location.href = "futs.php";
            }
        });
    <?php elseif ($respuesta == "deleted"): ?>
        Swal.fire({
            icon: "success", 
            title: "¡Eliminado!", 
            text: "FUT eliminado correctamente",
            timer: 2000,
            showConfirmButton: false,
            didClose: () => {
                window.location.href = "futs.php";
            }
        });
    <?php endif; ?>

    // Modal de Opciones
    const modalOpciones = document.getElementById('modalOpcionesOverlay');
    const btnCerrarOpciones = document.getElementById('btnCerrarOpciones');
    const btnCambiarEstado = document.getElementById('btnCambiarEstado');
    const btnEliminarFUT = document.getElementById('btnEliminarFUT');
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
            
            // Guardar datos del FUT actual
            futActualId = this.dataset.id;
            futActualEstado = this.dataset.estado;
            
            // Configurar el modal según el estado del FUT
            if (futActualEstado === 'Pendiente') {
                textoCambiarEstado.textContent = 'Marcar como Revisado';
                btnCambiarEstado.disabled = false;
                btnEliminarFUT.disabled = false;
            } else {
                textoCambiarEstado.textContent = 'Marcar como Pendiente';
                btnCambiarEstado.disabled = false;
                btnEliminarFUT.disabled = false;
            }
            
            // Mostrar el modal
            modalOpciones.classList.add('active');
        });
    });

    // Cambiar estado desde el modal
    btnCambiarEstado.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (!futActualId) return;
        
        let nuevoEstado = futActualEstado === 'Pendiente' ? 'Revisado' : 'Pendiente';
        
        Swal.fire({
            title: `¿Marcar como ${nuevoEstado}?`,
            text: `El FUT se marcará como ${nuevoEstado}`,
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
                    text: `El FUT ha sido marcado como ${nuevoEstado}`,
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        container: 'swal2-container'
                    },
                    didClose: () => {
                        // Enviar formulario para cambiar estado
                        document.getElementById('id_fut_estado').value = futActualId;
                        document.getElementById('estado_fut').value = nuevoEstado;
                        document.getElementById('formCambiarEstado').submit();
                    }
                });
            }
        });
    });

    // Eliminar FUT desde el modal
    btnEliminarFUT.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (!futActualId) return;
        
        Swal.fire({
            title: "¿Eliminar FUT?",
            text: "Esta acción no se puede deshacer. El FUT se eliminará permanentemente.",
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
                    text: "El FUT ha sido eliminado correctamente",
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        container: 'swal2-container'
                    },
                    didClose: () => {
                        // Redirigir para eliminar
                        window.location.href = "?eliminar=" + futActualId;
                    }
                });
            }
        });
    });
});
</script>
</body>
</html>
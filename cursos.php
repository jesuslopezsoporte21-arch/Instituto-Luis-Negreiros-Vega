<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// --- Insertar registro ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["nombre"])) {
    $nombre = $_POST["nombre"];
    $descripcion = $_POST["descripcion"];
    $estado = $_POST["estado"];
    $id_especialidad = isset($_POST["id_especialidad"]) ? intval($_POST["id_especialidad"]) : null;
    
    if ($id_especialidad) {
        $stmt = $conex->prepare("INSERT INTO cursos(nombre, descripcion, estado, id_especialidad) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $nombre, $descripcion, $estado, $id_especialidad);
    } else {
        $stmt = $conex->prepare("INSERT INTO cursos(nombre, descripcion, estado) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $descripcion, $estado);
    }
    
    if ($stmt->execute()) {
        header("Location: cursos.php?respuesta=success");
    } else {
        header("Location: cursos.php?respuesta=error");
    }
    $stmt->close();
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
// --- Editar registro ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["edit_id"])) {
    $id = intval($_POST["edit_id"]);
    $nombre = $_POST["edit_nombre"];
    $descripcion = $_POST["edit_descripcion"];
    $estado = $_POST["edit_estado"];
    $id_especialidad = isset($_POST["edit_id_especialidad"]) ? intval($_POST["edit_id_especialidad"]) : null;
    
    if ($id_especialidad) {
        $stmt = $conex->prepare("UPDATE cursos SET nombre=?, descripcion=?, estado=?, id_especialidad=? WHERE id_curso=?");
        $stmt->bind_param("sssii", $nombre, $descripcion, $estado, $id_especialidad, $id);
    } else {
        $stmt = $conex->prepare("UPDATE cursos SET nombre=?, descripcion=?, estado=?, id_especialidad=NULL WHERE id_curso=?");
        $stmt->bind_param("sssi", $nombre, $descripcion, $estado, $id);
    }
    
    if ($stmt->execute()) {
        header("Location: cursos.php?respuesta=updated");
    } else {
        header("Location: cursos.php?respuesta=error");
    }
    $stmt->close();
    exit;
}

// --- Eliminar registro ---
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conex->query("DELETE FROM cursos WHERE id_curso=$id");
    header("Location: cursos.php?respuesta=deleted");
    exit;
}

// --- Consultar registros ---
$sql = "SELECT c.*, e.nombre as especialidad 
        FROM cursos c 
        LEFT JOIN especialidad e ON c.id_especialidad = e.id_especialidad";
$resultado = $conex->query($sql);

// Obtener especialidades para los selects
$especialidades = $conex->query("SELECT * FROM especialidad WHERE estado = 'Activo' ORDER BY nombre");

// --- Cambiar estado ---
if (isset($_GET['cambiar_estado'])) {
    $id = intval($_GET['cambiar_estado']);
    
    // Obtener el estado actual
    $sql_estado = "SELECT estado FROM cursos WHERE id_curso = $id";
    $result_estado = $conex->query($sql_estado);
    
    if ($result_estado && $result_estado->num_rows > 0) {
        $fila_estado = $result_estado->fetch_assoc();
        $nuevo_estado = ($fila_estado['estado'] == 'Activo') ? 'Inactivo' : 'Activo';
        
        // Actualizar el estado
        $stmt = $conex->prepare("UPDATE cursos SET estado=? WHERE id_curso=?");
        $stmt->bind_param("si", $nuevo_estado, $id);
        
        if ($stmt->execute()) {
            header("Location: cursos.php?respuesta=estado_cambiado");
        } else {
            header("Location: cursos.php?respuesta=error");
        }
        $stmt->close();
    } else {
        header("Location: cursos.php?respuesta=error");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cursos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Estilos idénticos al código original */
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
        .btn-eliminar, .btn-editar {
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
            width: 500px;
            max-width: 90%;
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

        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); }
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
        }
        
        .estado-activo {
            color: var(--success);
            font-weight: 500;
        }
        
        .estado-inactivo {
            color: var(--danger);
            font-weight: 500;
        }
        .btn-cambiar-estado {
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
    color: var(--warning);
}

.btn-cambiar-estado:hover {
    background: rgba(243, 156, 18, 0.1);
    transform: scale(1.1);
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
        <div class="page-title">Gestión de Cursos</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Gestión de Cursos</h1>
            <button type="button" class="btn-agregar" id="btnAbrirModal">
                <i class="fas fa-plus-circle"></i> Agregar Nuevo
            </button>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Especialidad</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && $resultado->num_rows > 0): ?>
                            <?php while ($fila = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $fila["id_curso"]; ?></td>
                                    <td><?= $fila["nombre"]; ?></td>
                                    <td><?= $fila["descripcion"]; ?></td>
                                    <td><?= $fila["especialidad"] ? $fila["especialidad"] : 'No asignada'; ?></td>
                                    <td>
                                        <span class="<?= $fila["estado"] == 'Activo' ? 'estado-activo' : 'estado-inactivo' ?>">
                                            <?= $fila["estado"]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="#" class="btn-eliminar" data-id="<?= $fila["id_curso"]; ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                        <a href="#" class="btn-editar" 
                                           data-id="<?= $fila["id_curso"]; ?>" 
                                           data-nombre="<?= $fila["nombre"]; ?>"
                                           data-descripcion="<?= $fila["descripcion"]; ?>"
                                           data-estado="<?= $fila["estado"]; ?>"
                                           data-id_especialidad="<?= $fila["id_especialidad"]; ?>">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" class="btn-cambiar-estado" data-id="<?= $fila["id_curso"]; ?>" data-estado="<?= $fila["estado"]; ?>">
                                            <i class="fas fa-exchange-alt"></i>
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

    <!-- Modal Agregar -->
    <div class="modal-overlay" id="modalAgregarOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Agregar Curso</h3>
                <button type="button" class="modal-close" id="btnCerrarModal">&times;</button>
            </div>
            <form method="post" id="formAgregar">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" id="nombre" name="nombre" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea id="descripcion" name="descripcion" class="form-input" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="id_especialidad" class="form-label">Especialidad</label>
                        <select id="id_especialidad" name="id_especialidad" class="form-select">
                            <option value="">Seleccionar especialidad</option>
                            <?php 
                            if ($especialidades && $especialidades->num_rows > 0):
                                $especialidades->data_seek(0);
                                while($especialidad = $especialidades->fetch_assoc()): ?>
                                    <option value="<?= $especialidad['id_especialidad']; ?>"><?= $especialidad['nombre']; ?></option>
                                <?php endwhile;
                            endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="estado" class="form-label">Estado</label>
                        <select id="estado" name="estado" class="form-select" required>
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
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
                <h3 class="modal-title">Editar Curso</h3>
                <button type="button" class="modal-close" id="btnCerrarEditar">&times;</button>
            </div>
            <form method="post" id="formEditar">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <div class="form-group">
                        <label for="edit_nombre" class="form-label">Nombre</label>
                        <input type="text" id="edit_nombre" name="edit_nombre" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_descripcion" class="form-label">Descripción</label>
                        <textarea id="edit_descripcion" name="edit_descripcion" class="form-input" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_id_especialidad" class="form-label">Especialidad</label>
                        <select id="edit_id_especialidad" name="edit_id_especialidad" class="form-select">
                            <option value="">Seleccionar especialidad</option>
                            <?php 
                            if ($especialidades && $especialidades->num_rows > 0):
                                $especialidades->data_seek(0);
                                while($especialidad = $especialidades->fetch_assoc()): ?>
                                    <option value="<?= $especialidad['id_especialidad']; ?>"><?= $especialidad['nombre']; ?></option>
                                <?php endwhile;
                            endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_estado" class="form-label">Estado</label>
                        <select id="edit_estado" name="edit_estado" class="form-select" required>
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelarEditar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Editar</button>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "success"): ?>
        Swal.fire({ icon: "success", title: "Registrado", text: "Curso agregado correctamente" })
        .then(() => { window.location.href = "cursos.php"; });
    <?php elseif ($respuesta == "error"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Ocurrió un error" })
        .then(() => { window.location.href = "cursos.php"; });
    <?php elseif ($respuesta == "deleted"): ?>
        Swal.fire({ icon: "success", title: "Eliminado", text: "Curso eliminado correctamente" })
        .then(() => { window.location.href = "cursos.php"; });
    <?php elseif ($respuesta == "updated"): ?>
        Swal.fire({ icon: "success", title: "Actualizado", text: "Curso actualizado correctamente" })
        .then(() => { window.location.href = "cursos.php"; });
    <?php endif; ?>
    // Añadir este caso al switch de respuestas
    <?php if ($respuesta == "estado_cambiado"): ?>
        Swal.fire({ icon: "success", title: "Estado cambiado", text: "El estado se ha cambiado correctamente" })
        .then(() => { window.location.href = "cursos.php"; });
    <?php endif; ?>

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

    // Modal Agregar
    const modalAgregar = document.getElementById('modalAgregarOverlay');
    document.getElementById('btnAbrirModal').onclick = () => modalAgregar.classList.add('active');
    document.getElementById('btnCerrarModal').onclick = () => modalAgregar.classList.remove('active');
    document.getElementById('btnCancelar').onclick = () => modalAgregar.classList.remove('active');

    // Modal Editar
    const modalEditar = document.getElementById('modalEditarOverlay');
    document.getElementById('btnCerrarEditar').onclick = () => modalEditar.classList.remove('active');
    document.getElementById('btnCancelarEditar').onclick = () => modalEditar.classList.remove('active');

    document.querySelectorAll('.btn-editar').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_nombre').value = this.dataset.nombre;
            document.getElementById('edit_descripcion').value = this.dataset.descripcion;
            document.getElementById('edit_estado').value = this.dataset.estado;
            
            // Establecer la especialidad en el select de edición
            if (this.dataset.id_especialidad) {
                document.getElementById('edit_id_especialidad').value = this.dataset.id_especialidad;
            } else {
                document.getElementById('edit_id_especialidad').value = '';
            }
            
            modalEditar.classList.add('active');
        });
    });
});

// Cambiar estado
document.querySelectorAll('.btn-cambiar-estado').forEach(button => {
    button.addEventListener('click', function(e) {
        e.preventDefault();
        let id = this.dataset.id;
        let estadoActual = this.dataset.estado;
        let nuevoEstado = estadoActual === 'Activo' ? 'Inactivo' : 'Activo';
        
        Swal.fire({
            title: "¿Cambiar estado?",
            html: `¿Estás seguro de cambiar el estado a <b>${nuevoEstado}</b>?`,
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3498db",
            cancelButtonColor: "#95a5a6",
            confirmButtonText: "Sí, cambiar",
            cancelButtonText: "Cancelar"
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = "?cambiar_estado=" + id;
            }
        });
    });
});
</script>
</body>
</html>
<?php
session_start();
require_once("conexion/bd.php");

// Inicializar variable de respuesta
$respuesta = isset($_GET['respuesta']) ? $_GET['respuesta'] : null;

// Obtener la configuración actual
$sql_config = "SELECT * FROM configuracion LIMIT 1";
$result_config = $conex->query($sql_config);
$configuracion = $result_config->fetch_assoc();

// --- Editar configuración ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["edit_id"])) {
    $id = intval($_POST["edit_id"]);
    $nombre = $_POST["edit_nombre"];
    $telefono = $_POST["edit_telefono"];
    $direccion = $_POST["edit_direccion"];
    
    // Manejar la carga del logo
    $logo_actual = $_POST["logo_actual"];
    $nuevo_logo = $logo_actual;
    
    if (!empty($_FILES["edit_logo"]["name"])) {
        $directorio = "logos/";
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $nombre_archivo = basename($_FILES["edit_logo"]["name"]);
        $ruta_archivo = $directorio . $nombre_archivo;
        $tipo_archivo = strtolower(pathinfo($ruta_archivo, PATHINFO_EXTENSION));
        
        // Validar que es una imagen
        $permitidos = array("jpg", "jpeg", "png", "gif");
        if (in_array($tipo_archivo, $permitidos)) {
            // Eliminar el logo anterior si existe y no es el default
            if ($logo_actual != "logo.png" && file_exists($logo_actual)) {
                unlink($logo_actual);
            }
            
            // Mover el nuevo archivo
            if (move_uploaded_file($_FILES["edit_logo"]["tmp_name"], $ruta_archivo)) {
                $nuevo_logo = $ruta_archivo;
            }
        }
    }
    
    $stmt = $conex->prepare("UPDATE configuracion SET nombre=?, telefono=?, direccion=?, logo=? WHERE id_config=?");
    $stmt->bind_param("ssssi", $nombre, $telefono, $direccion, $nuevo_logo, $id);
    
    if ($stmt->execute()) {
        header("Location: configuracion.php?respuesta=updated");
    } else {
        header("Location: configuracion.php?respuesta=error");
    }
    $stmt->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración del Sistema</title>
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
        .btn-editar {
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
        
        /* Botón editar */
        .btn-editar-main {
            display: inline-flex;
            align-items: center;
            background: var(--secondary);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);
            cursor: pointer;
            border: none;
        }

        .btn-editar-main i {
            margin-right: 8px;
        }

        .btn-editar-main:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(52, 152, 219, 0.4);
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

        /* Vista previa de imagen */
        .image-preview {
            width: 150px;
            height: 150px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 15px auto;
            overflow: hidden;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .image-preview-text {
            color: #95a5a6;
            text-align: center;
            font-size: 0.9rem;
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
        }
        .modal {
  max-width: 600px; /* ancho máximo */
  width: 100%;
  max-height: 90vh; /* no pasa de la pantalla */
  display: flex;
  flex-direction: column;
}

.modal-body {
  max-height: 60vh;   /* altura máxima para el scroll */
  overflow-y: auto;   /* activa el scroll vertical */
  padding-right: 10px; /* espacio para que no tape el scrollbar */
}

/* Estilo opcional para el scroll */
.modal-body::-webkit-scrollbar {
  width: 8px;
}
.modal-body::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 4px;
}
.modal-body::-webkit-scrollbar-thumb:hover {
  background: #555;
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
        <div class="page-title">Configuración del Sistema</div>
        <?php require_once("materiales/header.php"); ?>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
        <div class="card">
            <h1>Configuración del Sistema</h1>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Logo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($configuracion): ?>
                            <tr>
                                <td><?= $configuracion["id_config"]; ?></td>
                                <td><?= $configuracion["nombre"]; ?></td>
                                <td><?= $configuracion["telefono"]; ?></td>
                                <td><?= $configuracion["direccion"]; ?></td>
                                <td>
                                    <img src="<?= $configuracion["logo"]; ?>" alt="Logo" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                </td>
                                <td>
                                    <a href="#" class="btn-editar" 
                                       data-id="<?= $configuracion["id_config"]; ?>" 
                                       data-nombre="<?= $configuracion["nombre"]; ?>"
                                       data-telefono="<?= $configuracion["telefono"]; ?>"
                                       data-direccion="<?= $configuracion["direccion"]; ?>"
                                       data-logo="<?= $configuracion["logo"]; ?>">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="no-records">NO HAY CONFIGURACIÓN REGISTRADA</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Editar -->
    <div class="modal-overlay" id="modalEditarOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Editar Configuración</h3>
                <button type="button" class="modal-close" id="btnCerrarEditar">&times;</button>
            </div>
            <form method="post" id="formEditar" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <input type="hidden" name="logo_actual" id="logo_actual">
                    
                    <div class="form-group">
                        <label for="edit_nombre" class="form-label">Nombre</label>
                        <input type="text" id="edit_nombre" name="edit_nombre" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_telefono" class="form-label">Teléfono</label>
                        <input type="text" id="edit_telefono" name="edit_telefono" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_direccion" class="form-label">Dirección</label>
                        <input type="text" id="edit_direccion" name="edit_direccion" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_logo" class="form-label">Logo (opcional)</label>
                        <input type="file" id="edit_logo" name="edit_logo" class="form-input" accept="image/*">
                        
                        <div class="image-preview" id="imagePreview">
                            <div class="image-preview-text" id="previewText">Vista previa</div>
                            <img src="" alt="Vista previa" id="previewImage" style="display: none;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelarEditar">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mostrar alertas según $respuesta
    <?php if ($respuesta == "updated"): ?>
        Swal.fire({ icon: "success", title: "Actualizado", text: "Configuración actualizada correctamente" })
        .then(() => { window.location.href = "configuracion.php"; });
    <?php elseif ($respuesta == "error"): ?>
        Swal.fire({ icon: "error", title: "Error", text: "Ocurrió un error al guardar" })
        .then(() => { window.location.href = "configuracion.php"; });
    <?php endif; ?>

    // Modal Editar
    const modalEditar = document.getElementById('modalEditarOverlay');
    document.getElementById('btnCerrarEditar').onclick = () => modalEditar.classList.remove('active');
    document.getElementById('btnCancelarEditar').onclick = () => modalEditar.classList.remove('active');

    // Abrir modal de edición
    document.querySelectorAll('.btn-editar').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_nombre').value = this.dataset.nombre;
            document.getElementById('edit_telefono').value = this.dataset.telefono;
            document.getElementById('edit_direccion').value = this.dataset.direccion;
            document.getElementById('logo_actual').value = this.dataset.logo;
            
            // Mostrar logo actual en vista previa
            const previewImage = document.getElementById('previewImage');
            const previewText = document.getElementById('previewText');
            
            if (this.dataset.logo) {
                previewImage.src = this.dataset.logo;
                previewImage.style.display = 'block';
                previewText.style.display = 'none';
            } else {
                previewImage.style.display = 'none';
                previewText.style.display = 'block';
            }
            
            modalEditar.classList.add('active');
        });
    });

    // Vista previa de imagen
    const editLogo = document.getElementById('edit_logo');
    const previewImage = document.getElementById('previewImage');
    const previewText = document.getElementById('previewText');
    
    editLogo.addEventListener('change', function() {
        const file = this.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            previewText.style.display = "none";
            previewImage.style.display = "block";
            
            reader.addEventListener("load", function() {
                previewImage.src = this.result;
            });
            
            reader.readAsDataURL(file);
        } else {
            previewImage.style.display = "none";
            previewText.style.display = "block";
        }
    });
});
</script>
</body>
</html>
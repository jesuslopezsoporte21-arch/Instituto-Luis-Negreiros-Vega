<?php
// Incluir la conexión
include 'conexion/bd.php';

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

// Obtener tipos de documento desde la base de datos
$tipos_documento = [];
$query_tipos = "SELECT id_tipo, nombre FROM tipodocumento";
$result_tipos = $conex->query($query_tipos);

if ($result_tipos && $result_tipos->num_rows > 0) {
    while($row = $result_tipos->fetch_assoc()) {
        $tipos_documento[] = $row;
    }
} else {
    // Tipos por defecto si no hay registros
    $tipos_documento = [
        ['id_tipo' => 1, 'nombre' => 'DNI'],
        ['id_tipo' => 2, 'nombre' => 'Carnet de Extranjería'],
        ['id_tipo' => 3, 'nombre' => 'Pasaporte']
    ];
}

// Procesar formulario de libro de reclamaciones
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reclamo'])) {
    // Aquí iría el código para procesar el formulario
    $mensaje_exito = "Su reclamo ha sido registrado correctamente. Nos pondremos en contacto con usted.";
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Libro de Reclamaciones - <?= $config['nombre'] ?? 'Escuela' ?>">
    <meta name="author" content="">
    
    <title>Libro de Reclamaciones - <?= $config['nombre'] ?? 'Escuela' ?></title>
    
    <!-- Bootstrap core CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #1e5631;
            --secondary-color: #2d7d46;
            --accent-color: #4CAF50;
            --dark-color: #000000;
            --light-color: #f8f9fa;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 0;
        }
        
        .navbar-brand {
            font-weight: 800;
            color: white;
            font-size: 1.8rem;
        }
        
        .nav-link {
            font-weight: 500;
            color: white !important;
            margin: 0 10px;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: var(--accent-color) !important;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 80px 0 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
            z-index: 1;
        }
        
        .logo-container {
            margin-bottom: 25px;
            position: relative;
            z-index: 2;
        }
        
        .institution-logo {
            height: 150px;
            width: 150px;
            object-fit: cover;
            border: 5px solid white;
            border-radius: 50%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            background: white;
            padding: 5px;
            transition: all 0.3s ease;
        }
        
        .institution-logo:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }
        
        .form-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            margin-top: -30px;
            position: relative;
            z-index: 1;
            border: 1px solid #e0e0e0;
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 12px;
            margin-bottom: 25px;
            font-weight: 700;
            font-size: 1.4rem;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 8px;
            padding: 12px 35px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(30, 86, 49, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 20px rgba(30, 86, 49, 0.4);
        }
        
        .required::after {
            content: " *";
            color: red;
        }
        
        .char-counter {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .footer {
            background: var(--dark-color);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(30, 86, 49, 0.25);
        }
        
        .error-message {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 5px;
            display: none;
        }
        
        .document-validation {
            margin-top: 5px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 1;
        }
        
        .step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e0e0e0;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 5px;
            font-weight: bold;
        }
        
        .step.active .step-number {
            background: var(--primary-color);
            color: white;
        }
        
        .step-label {
            font-size: 0.85rem;
            color: #666;
        }
        
        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .validation-message {
            font-size: 0.875rem;
            margin-top: 5px;
        }
        
        .text-success {
            color: #198754 !important;
        }
        
        .text-warning {
            color: #ffc107 !important;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <h2 class="school-name"><?php echo htmlspecialchars($configuracion['nombre']); ?></h2>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#cursos">Cursos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#contacto">Contacto</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-light text-dark ms-2" href="login.php">Acceso</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <section class="header-section">
        <div class="container">
            <div class="logo-container">
                <img src="<?php echo htmlspecialchars($configuracion['logo']); ?>" 
                     alt="Logo <?php echo htmlspecialchars($configuracion['nombre']); ?>" 
                     class="institution-logo" 
                     onerror="this.src='logos/logo.png'">
            </div>
            <h1 class="position-relative z-2">Libro de Reclamaciones</h1>
            <p class="lead position-relative z-2">Su opinión es importante para nosotros</p>
        </div>
    </section>

    <!-- Form Section -->
    <section class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <?php if (isset($mensaje_exito)): ?>
                    <div class="alert alert-success alert-dismissible fade show mt-4" role="alert">
                        <?= $mensaje_exito ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="step-indicator">
                    <div class="step active">
                        <div class="step-number">1</div>
                        <div class="step-label">Identificación</div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-label">Bien Contratado</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Detalle</div>
                    </div>
                </div>
                
                <div class="form-section">
                    <form method="POST" action="enviar_correo.php" enctype="multipart/form-data" id="reclamoForm">
                        <input type="hidden" name="reclamo" value="1">
                        
                        <!-- 1. IDENTIFICACIONES DEL CONSUMIDOR RECLAMANTE -->
                        <h3 class="section-title">1. IDENTIFICACIÓN DEL CONSUMIDOR RECLAMANTE</h3>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="tipo_documento" class="form-label required">Tipo de Documento</label>
                                <select class="form-select" id="tipo_documento" name="tipo_documento" required>
                                    <option value="" selected disabled>Seleccione</option>
                                    <?php foreach ($tipos_documento as $tipo): ?>
                                        <option value="<?= $tipo['id_tipo'] ?>"><?= htmlspecialchars($tipo['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="numero_documento" class="form-label required">Número de Documento</label>
                                <input type="text" class="form-control" id="numero_documento" name="numero_documento" required maxlength="11" pattern="[0-9]+" title="Solo se permiten números">
                                <div class="document-validation">
                                    <small class="text-muted" id="documento_hint">Seleccione el tipo de documento primero</small>
                                    <div class="error-message" id="documento_error"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="apellido_paterno" class="form-label required">Apellido Paterno</label>
                                <input type="text" class="form-control" id="apellido_paterno" name="apellido_paterno" required>
                            </div>
                            <div class="col-md-6">
                                <label for="apellido_materno" class="form-label required">Apellido Materno</label>
                                <input type="text" class="form-control" id="apellido_materno" name="apellido_materno" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nombres" class="form-label required">Nombres</label>
                                <input type="text" class="form-control" id="nombres" name="nombres" required>
                            </div>
                            <div class="col-md-6">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" maxlength="9" pattern="[0-9]{9}" title="El teléfono debe tener exactamente 9 dígitos">
                                <small class="validation-message text-muted" id="telefono_hint">El teléfono debe tener 9 dígitos</small>
                                <div class="error-message" id="telefono_error"></div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="domicilio" class="form-label">Domicilio</label>
                                <input type="text" class="form-control" id="domicilio" name="domicilio">
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label required">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <label for="padre_madre" class="form-label">Padre ó Madre (En el caso de ser menor de edad)</label>
                                <input type="text" class="form-control" id="padre_madre" name="padre_madre">
                            </div>
                        </div>
                        
                        <!-- 2. IDENTIFICACIONES DEL BIEN CONTRATADO -->
                        <h3 class="section-title">2. IDENTIFICACIÓN DEL BIEN CONTRATADO</h3>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="area_ocurrencia" class="form-label">Área de Ocurrencia</label>
                                <select class="form-select" id="area_ocurrencia" name="area_ocurrencia">
                                    <option value="" selected disabled>Seleccione</option>
                                    <option value="Admisión">Admisión</option>
                                    <option value="Académico">Académico</option>
                                    <option value="Administrativo">Administrativo</option>
                                    <option value="Biblioteca">Biblioteca</option>
                                    <option value="Cafetería">Cafetería</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="motivo" class="form-label">Motivo</label>
                                <select class="form-select" id="motivo" name="motivo">
                                    <option value="" selected disabled>Seleccione</option>
                                    <option value="Atención al cliente">Atención al cliente</option>
                                    <option value="Calidad del servicio">Calidad del servicio</option>
                                    <option value="Cobros indebidos">Cobros indebidos</option>
                                    <option value="Falta de información">Falta de información</option>
                                    <option value="Infraestructura">Infraestructura</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="tipo" class="form-label">Tipo</label>
                                <div class="mt-2">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tipo" id="producto" value="Producto">
                                        <label class="form-check-label" for="producto">Producto</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tipo" id="servicio" value="Servicio">
                                        <label class="form-check-label" for="servicio">Servicio</label>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    Producto (Relacionado a la compra de un bien, sustentado con comprobante de pago.)<br>
                                    Servicio (Relacionado al malestar o descontento respecto a la atención recibida.)
                                </small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monto_reclamado" class="form-label">Monto Reclamado (S/)</label>
                                <input type="number" step="0.01" class="form-control" id="monto_reclamado" name="monto_reclamado">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="descripcion_bien" class="form-label">Descripción del bien contratado</label>
                            <textarea class="form-control" id="descripcion_bien" name="descripcion_bien" rows="4" maxlength="4000"></textarea>
                            <div class="char-counter" id="counter-bien">Caracteres restantes: 4000</div>
                        </div>
                        
                        <!-- 3. DETALLE DEL RECLAMACIÓN -->
                        <h3 class="section-title">3. DETALLE DEL RECLAMACIÓN</h3>
                        
                        <div class="mb-3">
                            <label class="form-label">Tipo de comunicación</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="tipo_comunicacion" id="reclamo" value="Reclamo" checked>
                                    <label class="form-check-label" for="reclamo">Reclamo (1)</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="tipo_comunicacion" id="queja" value="Queja">
                                    <label class="form-check-label" for="queja">Queja (2)</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="detalle" class="form-label">Detalle</label>
                            <textarea class="form-control" id="detalle" name="detalle" rows="4" maxlength="4000" required></textarea>
                            <div class="char-counter" id="counter-detalle">Caracteres restantes: 4000</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="pedido" class="form-label">Pedido</label>
                            <textarea class="form-control" id="pedido" name="pedido" rows="4" maxlength="4000"></textarea>
                            <div class="char-counter" id="counter-pedido">Caracteres restantes: 4000</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="archivo" class="form-label">Adjuntar Documento ó Imagen (Tamaño máximo: 5MB, formato permitido: JPG, PNG, DOCX, PDF)</label>
                            <input type="file" class="form-control" id="archivo" name="archivo" accept=".jpg,.jpeg,.png,.docx,.pdf">
                            <div class="form-text">Sin archivos seleccionados</div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="privacidad" required>
                                <label class="form-check-label" for="privacidad">
                                    Se le informa que al presentar su reclamo o queja sus datos serán tratados conforme a nuestra Política de Privacidad
                                </label>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="reset" class="btn btn-secondary me-md-2">Limpiar Formulario</button>
                            <button type="submit" class="btn btn-primary">Enviar Reclamo</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo htmlspecialchars($configuracion['nombre']); ?></h5>
                    <p>Comprometidos con la excelencia educativa</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="social-icons">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <hr class="bg-light">
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="mb-0">&copy; <?= date('Y') ?> <?php echo htmlspecialchars($configuracion['nombre']); ?>, 
 Todos los derechos reservados.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Contadores de caracteres
        function setupCharCounter(textareaId, counterId) {
            const textarea = document.getElementById(textareaId);
            const counter = document.getElementById(counterId);
            
            textarea.addEventListener('input', function() {
                const remaining = 4000 - this.value.length;
                counter.textContent = `Caracteres restantes: ${remaining}`;
                
                if (remaining < 100) {
                    counter.style.color = 'red';
                } else {
                    counter.style.color = '#6c757d';
                }
            });
        }
        
        function validarDocumento() {
            const tipoDocumento = document.getElementById('tipo_documento').value;
            const numeroDocumento = document.getElementById('numero_documento').value;
            const documentoHint = document.getElementById('documento_hint');
            const documentoError = document.getElementById('documento_error');
            
            documentoError.style.display = 'none';
            documentoError.textContent = '';
            documentoHint.className = 'text-muted';
            
            if (!tipoDocumento) {
                documentoHint.textContent = 'Seleccione el tipo de documento primero';
                documentoHint.className = 'text-muted';
                return false;
            }
            
            if (tipoDocumento == '4') { // DNI
                documentoHint.textContent = 'El DNI debe tener exactamente 8 dígitos';
                if (numeroDocumento.length !== 8 || !/^\d+$/.test(numeroDocumento)) {
                    documentoError.textContent = 'El DNI debe tener exactamente 8 dígitos numéricos';
                    documentoError.style.display = 'block';
                    documentoHint.className = 'text-danger';
                    return false;
                }
                documentoHint.className = 'text-success';
                documentoHint.textContent = '✓ DNI válido';
            } else { // Otros documentos (CE, Pasaporte, etc.)
                documentoHint.textContent = 'Este documento debe tener exactamente 11 caracteres';
                if (numeroDocumento.length !== 11 || !/^\d+$/.test(numeroDocumento)) {
                    documentoError.textContent = 'Este documento debe tener exactamente 11 dígitos numéricos';
                    documentoError.style.display = 'block';
                    documentoHint.className = 'text-danger';
                    return false;
                }
                documentoHint.className = 'text-success';
                documentoHint.textContent = '✓ Documento válido';
            }
            
            return true;
        }
        
        // Validación de teléfono
        function validarTelefono() {
            const telefono = document.getElementById('telefono').value;
            const telefonoHint = document.getElementById('telefono_hint');
            const telefonoError = document.getElementById('telefono_error');
            
            // Limpiar mensajes anteriores
            telefonoError.style.display = 'none';
            telefonoError.textContent = '';
            
            if (telefono === '') {
                telefonoHint.className = 'validation-message text-muted';
                telefonoHint.textContent = 'El teléfono debe tener 9 dígitos';
                return true; // No es requerido, así que vacío es válido
            }
            
            if (telefono.length !== 9 || !/^\d+$/.test(telefono)) {
                telefonoError.textContent = 'El teléfono debe tener exactamente 9 dígitos numéricos';
                telefonoError.style.display = 'block';
                telefonoHint.className = 'validation-message text-danger';
                return false;
            }
            
            telefonoHint.className = 'validation-message text-success';
            telefonoHint.textContent = '✓ Teléfono válido';
            return true;
        }
        
        // Inicializar contadores y validaciones
        document.addEventListener('DOMContentLoaded', function() {
            setupCharCounter('descripcion_bien', 'counter-bien');
            setupCharCounter('detalle', 'counter-detalle');
            setupCharCounter('pedido', 'counter-pedido');
            
            // Event listeners para validación de documento
            document.getElementById('tipo_documento').addEventListener('change', function() {
                document.getElementById('numero_documento').value = '';
                const tipoDocumento = this.value;
                
                // Actualizar maxlength según el tipo de documento
                const numeroDocumento = document.getElementById('numero_documento');
                if (tipoDocumento == '4') { // DNI
                    numeroDocumento.maxLength = 8;
                    numeroDocumento.placeholder = 'Ingrese 8 dígitos';
                } else { // Otros documentos
                    numeroDocumento.maxLength = 11;
                    numeroDocumento.placeholder = 'Ingrese 11 dígitos';
                }
                
                validarDocumento();
            });
            
            document.getElementById('numero_documento').addEventListener('input', function() {
                // Solo permitir números
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Limitar longitud según tipo de documento
                const tipoDocumento = document.getElementById('tipo_documento').value;
                const maxLength = (tipoDocumento == '4') ? 8 : 11;
                
                if (this.value.length > maxLength) {
                    this.value = this.value.slice(0, maxLength);
                }
                
                validarDocumento();
            });
            
            document.getElementById('numero_documento').addEventListener('blur', validarDocumento);
            
            // Event listeners para validación de teléfono
            document.getElementById('telefono').addEventListener('input', function() {
                // Solo permitir números
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Limitar a 9 dígitos
                if (this.value.length > 9) {
                    this.value = this.value.slice(0, 9);
                }
                
                validarTelefono();
            });
            
            document.getElementById('telefono').addEventListener('blur', validarTelefono);
            
            // Validar formulario antes de enviar
            document.getElementById('reclamoForm').addEventListener('submit', function(e) {
                let isValid = true;
                
                if (!validarDocumento()) {
                    isValid = false;
                }
                
                if (!validarTelefono()) {
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Por favor, corrija los errores en el formulario antes de enviar.');
                }
            });
        });
    </script>
</body>
</html>

<?php
// Cerrar conexión
$conex->close();
?>
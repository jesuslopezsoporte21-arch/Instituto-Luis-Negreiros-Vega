<?php
require_once("conexion/bd.php");

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Obtener información del usuario actual
$usuario_id = $_SESSION['usuario_id'];
$sql = "SELECT u.*, r.nombre as rol 
        FROM usuarios u 
        INNER JOIN roles r ON u.id_rol = r.id_rol 
        WHERE u.id_usuario = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

// Obtener estadísticas de mensajes si el usuario es administrador
$total_mensajes = 0;
$mensajes_pendientes = 0;
$ultimos_mensajes = [];

// Obtener estadísticas de FUTs si el usuario es administrador
$total_futs = 0;
$futs_pendientes = 0;
$ultimos_futs = [];

// Variables para estudiantes y docentes
$tareas_pendientes = 0;
$ultimas_tareas = [];
$nuevos_estudiantes = 0;
$ultimos_estudiantes = [];

if ($usuario['rol'] == 'Administrador') {
    // ========== ESTADÍSTICAS DE MENSAJES ==========
    // Contar total de mensajes
    $sql_total = "SELECT COUNT(*) as total FROM mensajes";
    $result_total = $conex->query($sql_total);
    if ($result_total) {
        $total_mensajes = $result_total->fetch_assoc()['total'];
    }
    
    // Contar mensajes pendientes
    $sql_pendientes = "SELECT COUNT(*) as pendientes FROM mensajes WHERE estado = 'Pendiente'";
    $result_pendientes = $conex->query($sql_pendientes);
    if ($result_pendientes) {
        $mensajes_pendientes = $result_pendientes->fetch_assoc()['pendientes'];
    }
    
    // Obtener últimos 3 mensajes
    $sql_ultimos = "SELECT * FROM mensajes ORDER BY fecha DESC LIMIT 3";
    $result_ultimos = $conex->query($sql_ultimos);
    if ($result_ultimos) {
        while ($fila = $result_ultimos->fetch_assoc()) {
            $ultimos_mensajes[] = $fila;
        }
    }
    
    // ========== ESTADÍSTICAS DE FUTs ==========
    // Contar total de FUTs
    $sql_total_futs = "SELECT COUNT(*) as total FROM fut";
    $result_total_futs = $conex->query($sql_total_futs);
    if ($result_total_futs) {
        $total_futs = $result_total_futs->fetch_assoc()['total'];
    }
    
    // Contar FUTs pendientes
    $sql_futs_pendientes = "SELECT COUNT(*) as pendientes FROM fut WHERE estado = 'Pendiente'";
    $result_futs_pendientes = $conex->query($sql_futs_pendientes);
    if ($result_futs_pendientes) {
        $futs_pendientes = $result_futs_pendientes->fetch_assoc()['pendientes'];
    }
    
    // Obtener últimos 3 FUTs
    $sql_ultimos_futs = "SELECT f.*, t.nombre as tipo_documento 
                        FROM fut f 
                        LEFT JOIN tipodocumento t ON f.id_tipo = t.id_tipo 
                        ORDER BY f.fecha_registro DESC LIMIT 3";
    $result_ultimos_futs = $conex->query($sql_ultimos_futs);
    if ($result_ultimos_futs) {
        while ($fila = $result_ultimos_futs->fetch_assoc()) {
            $ultimos_futs[] = $fila;
        }
    }
} 
// NOTIFICACIONES PARA ESTUDIANTES - CONSULTAS CORREGIDAS
elseif ($usuario['rol'] == 'Estudiante') {
    // CONSULTA CORREGIDA: Obtener tareas pendientes del estudiante
    $sql_tareas_pendientes = "SELECT COUNT(DISTINCT t.id_tarea) as pendientes 
                             FROM tareas t
                             INNER JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
                             INNER JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso
                             WHERE ec.id_usuario = ? 
                             AND t.estado = 'Activa'
                             AND (t.fecha_limite >= NOW() OR t.fecha_limite IS NULL)
                             AND NOT EXISTS (
                                 SELECT 1 FROM entregas_tareas et 
                                 WHERE et.id_tarea = t.id_tarea 
                                 AND et.id_estudiante_curso = ec.id_estudiante_curso
                             )";
    $stmt_tareas = $conex->prepare($sql_tareas_pendientes);
    $stmt_tareas->bind_param("i", $usuario_id);
    $stmt_tareas->execute();
    $result_tareas = $stmt_tareas->get_result();
    if ($result_tareas && $result_tareas->num_rows > 0) {
        $row = $result_tareas->fetch_assoc();
        $tareas_pendientes = $row['pendientes'];
    } else {
        $tareas_pendientes = 0;
    }
    
    // CONSULTA CORREGIDA: Obtener últimas 5 tareas activas (aumentado a 5 para el scroll)
    $sql_ultimas_tareas = "SELECT DISTINCT t.*, c.nombre as curso_nombre, 
                          CONCAT(u_prof.nombre, ' ', u_prof.apellido) as profesor_nombre,
                          ec.id_estudiante_curso
                          FROM tareas t
                          INNER JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
                          INNER JOIN cursos c ON pc.id_curso = c.id_curso
                          INNER JOIN usuarios u_prof ON pc.id_usuario = u_prof.id_usuario
                          INNER JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso
                          WHERE ec.id_usuario = ? 
                          AND t.estado = 'Activa'
                          AND (t.fecha_limite >= NOW() OR t.fecha_limite IS NULL)
                          AND NOT EXISTS (
                              SELECT 1 FROM entregas_tareas et 
                              WHERE et.id_tarea = t.id_tarea 
                              AND et.id_estudiante_curso = ec.id_estudiante_curso
                          )
                          ORDER BY t.fecha_limite ASC 
                          LIMIT 5";
    $stmt_ultimas = $conex->prepare($sql_ultimas_tareas);
    $stmt_ultimas->bind_param("i", $usuario_id);
    $stmt_ultimas->execute();
    $result_ultimas = $stmt_ultimas->get_result();
    $ultimas_tareas = [];
    if ($result_ultimas) {
        while ($fila = $result_ultimas->fetch_assoc()) {
            $ultimas_tareas[] = $fila;
        }
    }
    
    // DEBUG: Si no encontramos tareas con la consulta anterior, intentamos una más simple
    if ($tareas_pendientes == 0 && count($ultimas_tareas) == 0) {
        $sql_simple = "SELECT t.*, c.nombre as curso_nombre,
                      CONCAT(u.nombre, ' ', u.apellido) as profesor_nombre
                      FROM tareas t
                      INNER JOIN profesor_curso pc ON t.id_profe_curso = pc.id_profe_curso
                      INNER JOIN cursos c ON pc.id_curso = c.id_curso
                      INNER JOIN usuarios u ON pc.id_usuario = u.id_usuario
                      INNER JOIN estudiante_curso ec ON pc.id_profe_curso = ec.id_profe_curso
                      WHERE ec.id_usuario = ? 
                      AND t.estado = 'Activa'
                      ORDER BY t.fecha_limite ASC 
                      LIMIT 5";
        
        $stmt_simple = $conex->prepare($sql_simple);
        $stmt_simple->bind_param("i", $usuario_id);
        $stmt_simple->execute();
        $result_simple = $stmt_simple->get_result();
        
        if ($result_simple) {
            while ($fila = $result_simple->fetch_assoc()) {
                $ultimas_tareas[] = $fila;
                $tareas_pendientes++;
            }
        }
    }
}
// NOTIFICACIONES PARA DOCENTES
elseif ($usuario['rol'] == 'Docente') {
    // Obtener nuevos estudiantes inscritos en los últimos 7 días
    $sql_nuevos_estudiantes = "SELECT COUNT(*) as nuevos 
                              FROM estudiante_curso ec
                              INNER JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
                              WHERE pc.id_usuario = ? 
                              AND ec.fecha_inscripcion >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $stmt_nuevos = $conex->prepare($sql_nuevos_estudiantes);
    $stmt_nuevos->bind_param("i", $usuario_id);
    $stmt_nuevos->execute();
    $result_nuevos = $stmt_nuevos->get_result();
    if ($result_nuevos) {
        $nuevos_estudiantes = $result_nuevos->fetch_assoc()['nuevos'];
    }
    
    // Obtener últimos 5 estudiantes inscritos (aumentado a 5 para el scroll)
    $sql_ultimos_estudiantes = "SELECT ec.*, 
                               CONCAT(u.nombre, ' ', u.apellido) as estudiante_nombre,
                               c.nombre as curso_nombre,
                               ec.fecha_inscripcion
                               FROM estudiante_curso ec
                               INNER JOIN profesor_curso pc ON ec.id_profe_curso = pc.id_profe_curso
                               INNER JOIN cursos c ON pc.id_curso = c.id_curso
                               INNER JOIN usuarios u ON ec.id_usuario = u.id_usuario
                               WHERE pc.id_usuario = ?
                               ORDER BY ec.fecha_inscripcion DESC 
                               LIMIT 5";
    $stmt_ultimos_est = $conex->prepare($sql_ultimos_estudiantes);
    $stmt_ultimos_est->bind_param("i", $usuario_id);
    $stmt_ultimos_est->execute();
    $result_ultimos_est = $stmt_ultimos_est->get_result();
    if ($result_ultimos_est) {
        while ($fila = $result_ultimos_est->fetch_assoc()) {
            $ultimos_estudiantes[] = $fila;
        }
    }
}

// Función para calcular el tiempo transcurrido en español CORREGIDA
function tiempoTranscurrido($fecha) {
    // Configurar zona horaria de Perú explícitamente
    date_default_timezone_set('America/Lima');
    
    $ahora = time(); // Timestamp actual en zona horaria de Perú
    $fecha_msg = strtotime($fecha); // Convertir fecha del mensaje a timestamp
    
    $diferencia = $ahora - $fecha_msg;
    
    if ($diferencia < 0) {
        return "En el futuro";
    }
    
    // Calcular diferencias
    $minutos = floor($diferencia / 60);
    $horas = floor($diferencia / 3600);
    $dias = floor($diferencia / 86400);
    $semanas = floor($diferencia / 604800);
    $meses = floor($diferencia / 2592000);
    $años = floor($diferencia / 31536000);
    
    if ($años > 0) {
        return "Hace " . $años . " año" . ($años > 1 ? "s" : "");
    } elseif ($meses > 0) {
        return "Hace " . $meses . " mes" . ($meses > 1 ? "es" : "");
    } elseif ($semanas > 0) {
        return "Hace " . $semanas . " semana" . ($semanas > 1 ? "s" : "");
    } elseif ($dias > 0) {
        return "Hace " . $dias . " día" . ($dias > 1 ? "s" : "");
    } elseif ($horas > 0) {
        return "Hace " . $horas . " hora" . ($horas > 1 ? "s" : "");
    } elseif ($minutos > 0) {
        return "Hace " . $minutos . " minuto" . ($minutos > 1 ? "s" : "");
    } else {
        return "Hace unos segundos";
    }
}

// Función para debug - mostrar información de tiempo
function debugTiempo($fecha) {
    date_default_timezone_set('America/Lima');
    echo "<!-- DEBUG: ";
    echo "Fecha mensaje: " . $fecha . " | ";
    echo "Timestamp mensaje: " . strtotime($fecha) . " | ";
    echo "Ahora: " . date('Y-m-d H:i:s') . " | ";
    echo "Timestamp ahora: " . time() . " | ";
    echo "Diferencia: " . (time() - strtotime($fecha)) . " segundos -->";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Header</title>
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
    
    .header-controls {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    /* Iconos */
    .header-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(255, 255, 255, 0.1);
      color: var(--light);
      cursor: pointer;
      transition: all 0.3s ease;
      position: relative;
    }

    .header-icon:hover {
      background: var(--accent);
      transform: translateY(-2px);
    }

    .notification-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      background: var(--danger);
      color: white;
      font-size: 10px;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      animation: pulse 1.5s infinite;
    }

    .notification-badge.warning {
      background: var(--warning);
    }

    .notification-badge.success {
      background: var(--success);
    }

    .notification-badge.info {
      background: var(--info);
    }

    /* Menús desplegables */
    .dropdown {
      position: absolute;
      top: 60px;
      right: 0;
      background: white;
      border-radius: 10px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.15);
      width: 350px;
      display: none;
      z-index: 1002;
      animation: slideDown 0.3s ease;
      overflow: hidden;
    }

    .notification-dropdown {
      right: 100px;
      width: 400px;
      max-height: 500px; /* Altura máxima para el scroll */
    }

    .fut-dropdown {
      right: 150px;
      width: 400px;
      max-height: 500px; /* Altura máxima para el scroll */
    }

    .dropdown-header {
      padding: 15px 20px;
      background: var(--primary);
      color: white;
      font-weight: 500;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .dropdown-header a {
      color: var(--light);
      font-size: 13px;
      text-decoration: none;
    }

    .dropdown-body {
      max-height: 300px; /* Altura máxima con scroll */
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: var(--primary) #f1f1f1;
    }

    /* Estilos para el scrollbar */
    .dropdown-body::-webkit-scrollbar {
      width: 6px;
    }

    .dropdown-body::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 3px;
    }

    .dropdown-body::-webkit-scrollbar-thumb {
      background: var(--primary);
      border-radius: 3px;
    }

    .dropdown-body::-webkit-scrollbar-thumb:hover {
      background: var(--secondary);
    }

    .dropdown-item {
      padding: 12px 20px;
      border-bottom: 1px solid #eee;
      display: flex;
      align-items: flex-start;
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .dropdown-item:last-child {
      border-bottom: none;
    }

    .dropdown-item:hover {
      background: #f9f9f9;
    }

    .dropdown-item i {
      margin-right: 12px;
      font-size: 16px;
      width: 20px;
      text-align: center;
      margin-top: 2px;
    }

    .dropdown-item-info {
      flex: 1;
    }

    .dropdown-item-title {
      font-size: 14px;
      font-weight: 500;
      color: var(--dark);
      margin-bottom: 4px;
    }

    .dropdown-item-desc {
      font-size: 12px;
      color: #666;
      margin-bottom: 4px;
    }

    .dropdown-item-time {
      font-size: 11px;
      color: #999;
    }

    .dropdown-footer {
      padding: 12px 20px;
      text-align: center;
      border-top: 1px solid #eee;
    }

    .dropdown-footer a {
      color: var(--secondary);
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
    }

    .dropdown-footer a:hover {
      text-decoration: underline;
    }

    /* Colores para iconos */
    .text-primary { color: var(--primary); }
    .text-secondary { color: var(--secondary); }
    .text-accent { color: var(--accent); }
    .text-success { color: var(--success); }
    .text-warning { color: var(--warning); }
    .text-danger { color: var(--danger); }
    .text-info { color: var(--info); }

    /* Estado de mensajes */
    .estado-pendiente {
      color: var(--warning);
      font-weight: 500;
    }

    .estado-revisado {
      color: var(--success);
      font-weight: 500;
    }

    /* Usuario */
    .user-profile {
      display: flex;
      align-items: center;
      cursor: pointer;
      padding: 5px 10px;
      border-radius: 50px;
      transition: all 0.3s ease;
    }

    .user-profile:hover {
      background: rgba(255, 255, 255, 0.1);
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      margin-right: 10px;
      border: 2px solid var(--secondary);
    }

    .user-info {
      color: var(--light);
    }

    .user-name {
      font-size: 14px;
      font-weight: 500;
    }

    .user-role {
      font-size: 12px;
      opacity: 0.8;
    }

    /* Estadísticas */
    .stats-container {
      padding: 15px 20px;
      background: #f8f9fa;
      border-bottom: 1px solid #eee;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .stat-item {
      text-align: center;
      padding: 10px;
      background: white;
      border-radius: 8px;
      border: 1px solid #e9ecef;
    }

    .stat-number {
      font-size: 18px;
      font-weight: bold;
      color: var(--primary);
    }

    .stat-label {
      font-size: 11px;
      color: #666;
      margin-top: 4px;
    }

    /* Pestañas para dropdowns con múltiples secciones */
    .dropdown-tabs {
      display: flex;
      background: #f8f9fa;
      border-bottom: 1px solid #dee2e6;
    }

    .dropdown-tab {
      flex: 1;
      padding: 10px 15px;
      text-align: center;
      cursor: pointer;
      font-size: 12px;
      font-weight: 500;
      border-bottom: 2px solid transparent;
      transition: all 0.3s ease;
    }

    .dropdown-tab.active {
      border-bottom-color: var(--primary);
      color: var(--primary);
      background: white;
    }

    .dropdown-tab:hover:not(.active) {
      background: #e9ecef;
    }

    .tab-content {
      display: none;
    }

    .tab-content.active {
      display: block;
    }

    /* Animaciones */
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }

    @keyframes slideDown {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .user-info {
        display: none;
      }
      
      .notification-dropdown,
      .fut-dropdown {
        right: 10px;
        width: 320px;
      }
      
      .dropdown {
        width: 300px;
      }
    }
  </style>
</head>
<body>
  <div class="header-controls">
    <!-- Notificaciones de FUTs (Solo para Administrador) -->
    <?php if ($usuario['rol'] == 'Administrador'): ?>
    <div class="header-icon" id="futBtn">
      <i class="fas fa-file-alt"></i>
      <?php if ($futs_pendientes > 0): ?>
      <span class="notification-badge warning"><?php echo $futs_pendientes; ?></span>
      <?php endif; ?>
      <div class="dropdown fut-dropdown" id="futDropdown">
        <div class="dropdown-header">
          <span>Formularios FUT</span>
          <a href="../fut_lista.php">Ver todos</a>
        </div>
        
        <!-- Estadísticas de FUTs -->
        <div class="stats-container">
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-number"><?php echo $total_futs; ?></div>
              <div class="stat-label">Total FUTs</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?php echo $futs_pendientes; ?></div>
              <div class="stat-label">Pendientes</div>
            </div>
          </div>
        </div>
        
        <div class="dropdown-body">
          <?php if (count($ultimos_futs) > 0): ?>
            <?php foreach ($ultimos_futs as $fut): ?>
              <?php debugTiempo($fut['fecha_registro']); ?>
              <div class="dropdown-item" onclick="window.location.href='../fut_detalle.php?id=<?php echo $fut['id_fut']; ?>'">
                <i class="fas fa-file <?php echo $fut['estado'] == 'Pendiente' ? 'text-warning' : 'text-success'; ?>"></i>
                <div class="dropdown-item-info">
                  <div class="dropdown-item-title"><?php echo htmlspecialchars($fut['apellidos_nombres']); ?></div>
                  <div class="dropdown-item-desc">
                    <?php echo htmlspecialchars($fut['especialidad']); ?> - <?php echo htmlspecialchars($fut['ciclo']); ?>
                  </div>
                  <div class="dropdown-item-time">
                    <?php echo tiempoTranscurrido($fut['fecha_registro']); ?> • 
                    <span class="<?php echo $fut['estado'] == 'Pendiente' ? 'estado-pendiente' : 'estado-revisado'; ?>">
                      <?php echo $fut['estado']; ?>
                    </span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dropdown-item">
              <i class="fas fa-file text-secondary"></i>
              <div class="dropdown-item-info">
                <div class="dropdown-item-title">No hay FUTs registrados</div>
                <div class="dropdown-item-desc">No se han recibido formularios recientemente</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
        
        <div class="dropdown-footer">
          <a href="../futs.php">Ver todos los FUTs</a>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Notificaciones de Mensajes -->
    <?php if ($usuario['rol'] == 'Administrador'): ?>
    <div class="header-icon" id="notifBtn">
      <i class="fas fa-bell"></i>
      <?php if ($mensajes_pendientes > 0): ?>
      <span class="notification-badge"><?php echo $mensajes_pendientes; ?></span>
      <?php endif; ?>
      <div class="dropdown notification-dropdown" id="notifDropdown">
        <div class="dropdown-header">
          <span>Mensajes Recibidos</span>
          <a href="../mensajeria.php">Ver todos</a>
        </div>
        
        <!-- Estadísticas de Mensajes -->
        <div class="stats-container">
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-number"><?php echo $total_mensajes; ?></div>
              <div class="stat-label">Total Mensajes</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?php echo $mensajes_pendientes; ?></div>
              <div class="stat-label">Pendientes</div>
            </div>
          </div>
        </div>
        
        <div class="dropdown-body">
          <?php if (count($ultimos_mensajes) > 0): ?>
            <?php foreach ($ultimos_mensajes as $mensaje): ?>
              <?php debugTiempo($mensaje['fecha']); ?>
              <div class="dropdown-item" onclick="window.location.href='../mensajeria.php'">
                <i class="fas fa-envelope <?php echo $mensaje['estado'] == 'Pendiente' ? 'text-warning' : 'text-success'; ?>"></i>
                <div class="dropdown-item-info">
                  <div class="dropdown-item-title"><?php echo htmlspecialchars($mensaje['nombre']); ?></div>
                  <div class="dropdown-item-desc"><?php echo htmlspecialchars($mensaje['asunto']); ?></div>
                  <div class="dropdown-item-time">
                    <?php echo tiempoTranscurrido($mensaje['fecha']); ?> • 
                    <span class="<?php echo $mensaje['estado'] == 'Pendiente' ? 'estado-pendiente' : 'estado-revisado'; ?>">
                      <?php echo $mensaje['estado']; ?>
                    </span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dropdown-item">
              <i class="fas fa-inbox text-secondary"></i>
              <div class="dropdown-item-info">
                <div class="dropdown-item-title">No hay mensajes nuevos</div>
                <div class="dropdown-item-desc">No se han recibido mensajes recientemente</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
        
        <div class="dropdown-footer">
          <a href="../mensajeria.php">Ver todos los mensajes</a>
        </div>
      </div>
    </div>
    <?php elseif ($usuario['rol'] == 'Estudiante'): ?>
    <!-- Notificaciones para ESTUDIANTES - Tareas pendientes CORREGIDAS -->
    <div class="header-icon" id="notifBtn">
      <i class="fas fa-tasks"></i>
      <?php if ($tareas_pendientes > 0): ?>
      <span class="notification-badge warning" id="tareasBadge"><?php echo $tareas_pendientes; ?></span>
      <?php endif; ?>
      
      <div class="dropdown notification-dropdown" id="notifDropdown">
        <div class="dropdown-header">
          <span>Tareas Pendientes</span>
          <a href="../mis_tareas.php">Ver todas</a>
        </div>
        
        <!-- Estadísticas de Tareas -->
        <div class="stats-container">
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-number" id="tareasPendientesCount"><?php echo $tareas_pendientes; ?></div>
              <div class="stat-label">Tareas Pendientes</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?php echo count($ultimas_tareas); ?></div>
              <div class="stat-label">Próximas</div>
            </div>
          </div>
        </div>
        
        <div class="dropdown-body" id="tareasList">
          <?php if (count($ultimas_tareas) > 0): ?>
            <?php foreach ($ultimas_tareas as $tarea): ?>
              <div class="dropdown-item tarea-item" data-tarea-id="<?php echo $tarea['id_tarea']; ?>" onclick="window.location.href='../tarea_detalle.php?id=<?php echo $tarea['id_tarea']; ?>'">
                <i class="fas fa-file-alt text-warning"></i>
                <div class="dropdown-item-info">
                  <div class="dropdown-item-title"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                  <div class="dropdown-item-desc">
                    Curso: <?php echo htmlspecialchars($tarea['curso_nombre']); ?> - 
                    Prof: <?php echo htmlspecialchars($tarea['profesor_nombre']); ?>
                  </div>
                  <div class="dropdown-item-time">
                    <?php if (!empty($tarea['fecha_limite'])): ?>
                      Vence: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_limite'])); ?>
                    <?php else: ?>
                      Sin fecha límite
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dropdown-item">
              <i class="fas fa-check-circle text-success"></i>
              <div class="dropdown-item-info">
                <div class="dropdown-item-title">No hay tareas pendientes</div>
                <div class="dropdown-item-desc">¡Estás al día con tus tareas!</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
        
        <div class="dropdown-footer">
          <a href="../tareas.php">Ver todas las tareas</a>
        </div>
      </div>
    </div>
    <?php elseif ($usuario['rol'] == 'Docente'): ?>
    <!-- Notificaciones para DOCENTES - Nuevos estudiantes -->
    <div class="header-icon" id="notifBtn">
      <i class="fas fa-users"></i>
      <?php if ($nuevos_estudiantes > 0): ?>
      <span class="notification-badge info" id="estudiantesBadge"><?php echo $nuevos_estudiantes; ?></span>
      <?php endif; ?>
      <div class="dropdown notification-dropdown" id="notifDropdown">
        <div class="dropdown-header">
          <span>Estudiantes Inscritos</span>
          <a href="../mis_estudiantes.php">Ver todos</a>
        </div>
        
        <!-- Estadísticas de Estudiantes -->
        <div class="stats-container">
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-number" id="nuevosEstudiantesCount"><?php echo $nuevos_estudiantes; ?></div>
              <div class="stat-label">Nuevos (7 días)</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?php echo count($ultimos_estudiantes); ?></div>
              <div class="stat-label">Recientes</div>
            </div>
          </div>
        </div>
        
        <div class="dropdown-body" id="estudiantesList">
          <?php if (count($ultimos_estudiantes) > 0): ?>
            <?php foreach ($ultimos_estudiantes as $estudiante): ?>
              <div class="dropdown-item estudiante-item" data-estudiante-id="<?php echo $estudiante['id_estudiante_curso']; ?>" onclick="window.location.href='../estudiante_detalle.php?id=<?php echo $estudiante['id_usuario']; ?>'">
                <i class="fas fa-user-graduate text-info"></i>
                <div class="dropdown-item-info">
                  <div class="dropdown-item-title"><?php echo htmlspecialchars($estudiante['estudiante_nombre']); ?></div>
                  <div class="dropdown-item-desc">
                    Curso: <?php echo htmlspecialchars($estudiante['curso_nombre']); ?>
                  </div>
                  <div class="dropdown-item-time">
                    Inscrito: <?php echo tiempoTranscurrido($estudiante['fecha_inscripcion']); ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dropdown-item">
              <i class="fas fa-users text-secondary"></i>
              <div class="dropdown-item-info">
                <div class="dropdown-item-title">No hay estudiantes inscritos</div>
                <div class="dropdown-item-desc">Aún no tienes estudiantes en tus cursos</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
        
        <div class="dropdown-footer">
          <a href="../mis_estudiantes.php">Ver todos los estudiantes</a>
        </div>
      </div>
    </div>
    <?php else: ?>
    <!-- Para otros roles (Seguridad, etc.) - placeholder -->
    <div class="header-icon" id="notifBtn">
      <i class="fas fa-bell"></i>
      <span class="notification-badge">0</span>
      <div class="dropdown notification-dropdown" id="notifDropdown">
        <div class="dropdown-header">
          <span>Notificaciones</span>
          <a href="#">Marcar todas como leídas</a>
        </div>
        <div class="dropdown-body">
          <div class="dropdown-item">
            <i class="fas fa-tasks text-accent"></i>
            <div class="dropdown-item-info">
              <div class="dropdown-item-title">No hay notificaciones nuevas</div>
              <div class="dropdown-item-time">Todo está al día</div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Usuario -->
    <div class="user-profile" id="userBtn">
      <img src="fotos_usuarios/<?php echo !empty($usuario['foto']) ? $usuario['foto'] : 'default.png'; ?>" alt="Usuario" class="user-avatar" onerror="this.src='fotos_usuarios/default.png'">
      <div class="user-info">
        <div class="user-name"><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></div>
        <div class="user-role"><?php echo htmlspecialchars($usuario['rol']); ?></div>
      </div>
      <div class="dropdown" id="userDropdown">
        <div class="dropdown-header">
          <span>Mi Cuenta</span>
        </div>
        <div class="dropdown-body">
          <div class="dropdown-item" onclick="window.location.href='../perfil.php'">
            <i class="fas fa-user"></i>
            <div class="dropdown-item-info">
              <div class="dropdown-item-title">Perfil</div>
            </div>
          </div>
          <div class="dropdown-item" onclick="window.location.href='configuracion.php'">
            <i class="fas fa-cog"></i>
            <div class="dropdown-item-info">
              <div class="dropdown-item-title">Configuración</div>
            </div>
          </div>
          <div class="dropdown-item" onclick="window.location.href='ayuda.php'">
            <i class="fas fa-question-circle"></i>
            <div class="dropdown-item-info">
              <div class="dropdown-item-title">Ayuda</div>
            </div>
          </div>
          <div class="dropdown-item">
            <i class="fas fa-sign-out-alt"></i>
            <div class="dropdown-item-info">
              <a href="logout.php" style="text-decoration: none; color: inherit;">
                <div class="dropdown-item-title">Cerrar Sesión</div>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Sistema de notificaciones vistas
    document.addEventListener('DOMContentLoaded', function() {
        // Para estudiantes - tareas vistas
        <?php if ($usuario['rol'] == 'Estudiante'): ?>
        const tareasVistas = JSON.parse(localStorage.getItem('tareasVistas_<?php echo $usuario_id; ?>')) || [];
        const tareasBadge = document.getElementById('tareasBadge');
        const tareasPendientesCount = document.getElementById('tareasPendientesCount');
        
        // Ocultar tareas ya vistas
        document.querySelectorAll('.tarea-item').forEach(item => {
            const tareaId = item.getAttribute('data-tarea-id');
            if (tareasVistas.includes(tareaId)) {
                item.style.display = 'none';
            }
        });
        
        // Actualizar contador
        const tareasNoVistas = document.querySelectorAll('.tarea-item:not([style*="display: none"])').length;
        if (tareasBadge) {
            tareasBadge.textContent = tareasNoVistas;
        }
        if (tareasPendientesCount) {
            tareasPendientesCount.textContent = tareasNoVistas;
        }
        
        // Marcar como vistas cuando se abre el dropdown
        document.getElementById('notifBtn').addEventListener('click', function() {
            const tareasItems = document.querySelectorAll('.tarea-item:not([style*="display: none"])');
            if (tareasItems.length > 0) {
                tareasItems.forEach(item => {
                    const tareaId = item.getAttribute('data-tarea-id');
                    if (!tareasVistas.includes(tareaId)) {
                        tareasVistas.push(tareaId);
                    }
                });
                localStorage.setItem('tareasVistas_<?php echo $usuario_id; ?>', JSON.stringify(tareasVistas));
                
                // Ocultar badge después de ver
                if (tareasBadge) {
                    tareasBadge.style.display = 'none';
                }
            }
        });
        <?php endif; ?>
        
        // Para docentes - estudiantes vistos
        <?php if ($usuario['rol'] == 'Docente'): ?>
        const estudiantesVistos = JSON.parse(localStorage.getItem('estudiantesVistos_<?php echo $usuario_id; ?>')) || [];
        const estudiantesBadge = document.getElementById('estudiantesBadge');
        const nuevosEstudiantesCount = document.getElementById('nuevosEstudiantesCount');
        
        // Ocultar estudiantes ya vistos
        document.querySelectorAll('.estudiante-item').forEach(item => {
            const estudianteId = item.getAttribute('data-estudiante-id');
            if (estudiantesVistos.includes(estudianteId)) {
                item.style.display = 'none';
            }
        });
        
        // Actualizar contador
        const estudiantesNoVistos = document.querySelectorAll('.estudiante-item:not([style*="display: none"])').length;
        if (estudiantesBadge) {
            estudiantesBadge.textContent = estudiantesNoVistos;
        }
        if (nuevosEstudiantesCount) {
            nuevosEstudiantesCount.textContent = estudiantesNoVistos;
        }
        
        // Marcar como vistos cuando se abre el dropdown
        document.getElementById('notifBtn').addEventListener('click', function() {
            const estudiantesItems = document.querySelectorAll('.estudiante-item:not([style*="display: none"])');
            if (estudiantesItems.length > 0) {
                estudiantesItems.forEach(item => {
                    const estudianteId = item.getAttribute('data-estudiante-id');
                    if (!estudiantesVistos.includes(estudianteId)) {
                        estudiantesVistos.push(estudianteId);
                    }
                });
                localStorage.setItem('estudiantesVistos_<?php echo $usuario_id; ?>', JSON.stringify(estudiantesVistos));
                
                // Ocultar badge después de ver
                if (estudiantesBadge) {
                    estudiantesBadge.style.display = 'none';
                }
            }
        });
        <?php endif; ?>
    });

    // Notificaciones FUT toggle
    <?php if ($usuario['rol'] == 'Administrador'): ?>
    document.getElementById("futBtn").addEventListener("click", function(e) {
      e.stopPropagation();
      let dropdown = document.getElementById("futDropdown");
      let notifDropdown = document.getElementById("notifDropdown");
      let userDropdown = document.getElementById("userDropdown");
      dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
      notifDropdown.style.display = "none";
      userDropdown.style.display = "none";
    });
    <?php endif; ?>

    // Notificaciones toggle (común para todos los roles)
    document.getElementById("notifBtn").addEventListener("click", function(e) {
      e.stopPropagation();
      let dropdown = document.getElementById("notifDropdown");
      <?php if ($usuario['rol'] == 'Administrador'): ?>
      let futDropdown = document.getElementById("futDropdown");
      <?php endif; ?>
      let userDropdown = document.getElementById("userDropdown");
      dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
      <?php if ($usuario['rol'] == 'Administrador'): ?>
      futDropdown.style.display = "none";
      <?php endif; ?>
      userDropdown.style.display = "none";
    });

    // Usuario toggle
    document.getElementById("userBtn").addEventListener("click", function(e) {
      e.stopPropagation();
      let dropdown = document.getElementById("userDropdown");
      <?php if ($usuario['rol'] == 'Administrador'): ?>
      let futDropdown = document.getElementById("futDropdown");
      let notifDropdown = document.getElementById("notifDropdown");
      <?php endif; ?>
      dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
      <?php if ($usuario['rol'] == 'Administrador'): ?>
      futDropdown.style.display = "none";
      notifDropdown.style.display = "none";
      <?php endif; ?>
    });

    // Cerrar dropdowns al hacer clic fuera
    document.addEventListener("click", function() {
      document.getElementById("notifDropdown").style.display = "none";
      document.getElementById("userDropdown").style.display = "none";
      <?php if ($usuario['rol'] == 'Administrador'): ?>
      document.getElementById("futDropdown").style.display = "none";
      <?php endif; ?>
    });

    // Evitar que los dropdowns se cierren al hacer clic dentro de ellos
    document.querySelectorAll(".dropdown").forEach(function(dropdown) {
      dropdown.addEventListener("click", function(e) {
        e.stopPropagation();
      });
    });

    // Redirigir al hacer clic en items de notificación
    document.querySelectorAll('.dropdown-item[onclick]').forEach(function(item) {
      item.addEventListener('click', function() {
        const onclick = this.getAttribute('onclick');
        if (onclick) {
          eval(onclick.split('=')[1]);
        }
      });
    });

    // Actualizar notificaciones cada 30 segundos
    setInterval(function() {
      // Aquí puedes agregar lógica para actualizar las notificaciones en tiempo real
      console.log('Actualizando notificaciones...');
    }, 30000);
  </script>
</body>
</html>
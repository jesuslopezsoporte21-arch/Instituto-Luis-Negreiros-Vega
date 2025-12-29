<?php
session_start();
require_once("conexion/bd.php");

// Verificar que se haya proporcionado un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('ID de FUT no proporcionado');
}

$id_fut = intval($_GET['id']);

// Consultar el FUT con información de las tablas relacionadas
$sql = "SELECT f.*, t.nombre as tipo_documento, g.nombre as genero 
        FROM fut f 
        LEFT JOIN tipodocumento t ON f.id_tipo = t.id_tipo 
        LEFT JOIN genero g ON f.id_genero = g.id_genero 
        WHERE f.id_fut = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $id_fut);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    die('FUT no encontrado');
}

$fut = $resultado->fetch_assoc();
$stmt->close();

// Configuración de la institución
$configuracion = [];
$query_config = "SELECT nombre, telefono, direccion, logo FROM configuracion LIMIT 1";
$result_config = $conex->query($query_config);

if ($result_config && $result_config->num_rows > 0) {
    $configuracion = $result_config->fetch_assoc();
} else {
    $configuracion = [
        'nombre' => 'INSTITUCIÓN EDUCATIVA',
        'telefono' => '(01) 123-4567',
        'direccion' => 'Av. Principal 123',
        'logo' => 'logos/logo.png'
    ];
}

// Incluir TCPDF
require_once('tcpdf/TCPDF-main/tcpdf.php');

// Crear nuevo documento PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Información del documento
$pdf->SetCreator('Sistema FUT');
$pdf->SetAuthor($configuracion['nombre']);
$pdf->SetTitle('FUT - ' . $fut['apellidos_nombres']);
$pdf->SetSubject('Formulario Único de Trámite');

// Configurar márgenes
$pdf->SetMargins(15, 20, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(15);
$pdf->SetAutoPageBreak(TRUE, 25);

// ========== PÁGINA 1: FORMULARIO FUT ==========
$pdf->AddPage();

// Estilos CSS mejorados para el PDF
$estilo = '
    <style>
        .header { 
            text-align: center; 
            margin-bottom: 15px; 
            border-bottom: 3px solid #2c3e50;
            padding-bottom: 12px;
        }
        .institucion { 
            font-size: 18px; 
            font-weight: bold; 
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .titulo { 
            font-size: 20px; 
            font-weight: bold; 
            color: #e74c3c; 
            margin: 8px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .subtitulo { 
            font-size: 14px; 
            font-weight: bold; 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 10px 12px; 
            margin: 20px 0 12px 0;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
            font-size: 11px;
        }
        .tabla-datos td {
            padding: 10px 8px;
            border: 1px solid #bdc3c7;
            vertical-align: top;
        }
        .tabla-datos .etiqueta {
            font-weight: bold;
            background-color: #ecf0f1;
            width: 28%;
            color: #2c3e50;
        }
        .tabla-datos .valor {
            background-color: #ffffff;
            color: #34495e;
        }
        .fundamento {
            background-color: #f8f9fa;
            padding: 15px;
            border: 1px solid #ddd;
            margin: 12px 0;
            border-radius: 8px;
            border-left: 5px solid #3498db;
            font-size: 11px;
            line-height: 1.5;
        }
        .firma-section {
            margin-top: 40px;
            padding-top: 20px;
        }
        .firma-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            align-items: flex-start;
        }
        .firma-box {
            text-align: center;
            width: 48%;
            padding: 15px;
            min-height: 180px;
        }
        .firma-line {
            border-top: 2px solid #2c3e50;
            margin: 20px auto 10px auto;
            width: 90%;
        }
        .firma-text {
            font-weight: bold;
            color: #2c3e50;
            font-size: 12px;
            margin-top: 8px;
        }
        .firma-subtext {
            font-size: 10px;
            color: #7f8c8d;
            margin-top: 3px;
        }
        .firma-imagen {
            /* MODIFICACIÓN: Tamaño reducido para la firma */
            max-width: 10px;
            max-height: 10px;
            margin: 15px auto 10px auto;
            display: block;
            border: 1px solid #ddd;
            padding: 3px;
            background: white;
        }
        .firma-espacio {
            height: 70px;
            margin: 15px 0 10px 0;
            border: 1px dashed #bdc3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7f8c8d;
            font-size: 10px;
            background: #f8f9fa;
        }
        .documentos-lista {
            background-color: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            margin: 10px 0;
            font-size: 11px;
        }
        .documento-item {
            margin: 5px 0;
            padding-left: 15px;
            position: relative;
        }
        .documento-item:before {
            content: "•";
            color: #3498db;
            font-weight: bold;
            position: absolute;
            left: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 9px;
            color: #95a5a6;
            border-top: 1px solid #ecf0f1;
            padding-top: 8px;
        }
        .numero-fut {
            background-color: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        .estado-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .estado-pendiente {
            background-color: #f39c12;
            color: white;
        }
        .estado-revisado {
            background-color: #27ae60;
            color: white;
        }
        .imagen-comprobante {
            max-width: 180mm;
            max-height: 250mm;
            margin: 10px auto;
            display: block;
            border: 1px solid #ddd;
            text-align: center;
        }
        .pagina-comprobante {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 20px 0;
            color: #2c3e50;
        }
    </style>
';

// Contenido HTML del PDF - PÁGINA 1
$html = $estilo;

// Encabezado mejorado
$html .= '
    <div class="header">
        <div class="institucion">' . htmlspecialchars($configuracion['nombre']) . '</div>
        <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 8px;">' . htmlspecialchars($configuracion['direccion']) . ' | Tel: ' . htmlspecialchars($configuracion['telefono']) . '</div>
        <div class="titulo">FORMULARIO ÚNICO DE TRÁMITE (FUT)</div>
    </div>
';

// Información del trámite - Diseño mejorado
$html .= '
    <div class="subtitulo">INFORMACIÓN DEL TRÁMITE</div>
    <table class="tabla-datos">
        <tr>
            <td class="etiqueta">N° de FUT:</td>
            <td class="valor"><span class="numero-fut">FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . '</span></td>
            <td class="etiqueta">Fecha de Registro:</td>
            <td class="valor"><strong>' . date('d/m/Y H:i', strtotime($fut['fecha_registro'])) . '</strong></td>
        </tr>
        <tr>
            <td class="etiqueta">Estado:</td>
            <td class="valor"><span class="estado-badge ' . ($fut['estado'] == 'Pendiente' ? 'estado-pendiente' : 'estado-revisado') . '">' . $fut['estado'] . '</span></td>
            <td class="etiqueta">Código Matrícula:</td>
            <td class="valor"><strong>' . htmlspecialchars($fut['codigo_matricula']) . '</strong></td>
        </tr>
    </table>
';

// Datos del solicitante
$html .= '
    <div class="subtitulo">DATOS DEL SOLICITANTE</div>
    <table class="tabla-datos">
        <tr>
            <td class="etiqueta">Apellidos y Nombres:</td>
            <td class="valor" colspan="3"><strong>' . htmlspecialchars($fut['apellidos_nombres']) . '</strong></td>
        </tr>
        <tr>
            <td class="etiqueta">Tipo de Documento:</td>
            <td class="valor">' . htmlspecialchars($fut['tipo_documento']) . '</td>
            <td class="etiqueta">N° Documento:</td>
            <td class="valor"><strong>' . htmlspecialchars($fut['nro_documento']) . '</strong></td>
        </tr>
        <tr>
            <td class="etiqueta">Género:</td>
            <td class="valor">' . htmlspecialchars($fut['genero']) . '</td>
            <td class="etiqueta">Teléfono:</td>
            <td class="valor">' . htmlspecialchars($fut['telefono']) . '</td>
        </tr>
        <tr>
            <td class="etiqueta">Correo Electrónico:</td>
            <td class="valor" colspan="3">' . htmlspecialchars($fut['correo']) . '</td>
        </tr>
    </table>
';

// Domicilio
$html .= '
    <div class="subtitulo">DOMICILIO</div>
    <table class="tabla-datos">
        <tr>
            <td class="etiqueta">Departamento:</td>
            <td class="valor">' . htmlspecialchars($fut['departamento']) . '</td>
            <td class="etiqueta">Provincia:</td>
            <td class="valor">' . htmlspecialchars($fut['provincia']) . '</td>
        </tr>
        <tr>
            <td class="etiqueta">Distrito:</td>
            <td class="valor">' . htmlspecialchars($fut['distrito']) . '</td>
            <td class="etiqueta">Dirección:</td>
            <td class="valor">' . htmlspecialchars($fut['direccion']) . '</td>
        </tr>
    </table>
';

// Datos académicos
$html .= '
    <div class="subtitulo">DATOS ACADÉMICOS / INSTITUCIONALES</div>
    <table class="tabla-datos">
        <tr>
            <td class="etiqueta">Especialidad:</td>
            <td class="valor">' . htmlspecialchars($fut['especialidad']) . '</td>
            <td class="etiqueta">Ciclo:</td>
            <td class="valor">' . htmlspecialchars($fut['ciclo']) . '</td>
        </tr>
        <tr>
            <td class="etiqueta">Turno:</td>
            <td class="valor">' . htmlspecialchars($fut['turno']) . '</td>
            <td class="etiqueta">Código Matrícula:</td>
            <td class="valor"><strong>' . htmlspecialchars($fut['codigo_matricula']) . '</strong></td>
        </tr>
    </table>
';

// Fundamentación del pedido
$html .= '
    <div class="subtitulo">FUNDAMENTACIÓN DEL PEDIDO</div>
    <div class="fundamento">' . nl2br(htmlspecialchars($fut['fundamento'])) . '</div>
';

// Documentos adjuntos - Diseño mejorado
$documentos = [];
if (!empty($fut['adjunta_copia_dni_path'])) $documentos[] = "✓ Copia de DNI";
if (!empty($fut['adjunta_recibo_path'])) $documentos[] = "✓ Recibo de pago";
if (!empty($fut['adjunta_firma_path'])) $documentos[] = "✓ Firma del solicitante";

$html .= '
    <div class="subtitulo">DOCUMENTOS ADJUNTOS</div>
    <div class="documentos-lista">
        ' . (!empty($documentos) ? implode('<br>', $documentos) : '<em>No se adjuntaron documentos</em>') . '
    </div>
';

// Firmas y observaciones - Diseño mejorado con imagen de firma
$html .= '
    <div class="firma-section">
        <div class="subtitulo">FIRMAS Y AUTORIZACIONES</div>
        <div class="firma-container">
            <!-- Firma del Director -->
            <div class="firma-box">
                <div class="firma-text">FIRMA DEL DIRECTOR</div>
                <div class="firma-line"></div>
                <div class="firma-espacio">
                    Firma y sello institucional
                </div>
                <div class="firma-text">DIRECTOR/A</div>
                <div class="firma-subtext">Fecha: ________________</div>
            </div>

            <!-- Firma del Solicitante -->
            <div class="firma-box">
                <div class="firma-text">FIRMA DEL SOLICITANTE</div>
                <div class="firma-line"></div>';

// Agregar imagen de firma si existe
if (!empty($fut['adjunta_firma_path']) && file_exists($fut['adjunta_firma_path'])) {
    // Convertir imagen a base64 para incluirla en el PDF
    $firma_data = base64_encode(file_get_contents($fut['adjunta_firma_path']));
    $firma_info = getimagesize($fut['adjunta_firma_path']);
    $firma_mime = $firma_info['mime'];
    
$html .= '<img src="data:' . $firma_mime . ';base64,' . $firma_data . '" width="80" height="80" style="display:block; margin:10px auto;" alt="Firma del solicitante">';
} else {
    $html .= '<div class="firma-espacio">
                Espacio para firma del solicitante
              </div>';
}

$html .= '
                <div class="firma-text">' . htmlspecialchars($fut['apellidos_nombres']) . '</div>
                <div class="firma-subtext">' . htmlspecialchars($fut['tipo_documento']) . ': ' . htmlspecialchars($fut['nro_documento']) . '</div>
            </div>
        </div>
    </div>
';

// Observaciones adicionales
$html .= '
    <div style="margin-top: 25px; padding: 12px; background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 6px; font-size: 10px;">
        <strong>Observaciones:</strong> Este documento ha sido generado automáticamente por el sistema. La firma del director se realizará de manera física en el documento impreso.
    </div>
';

// Pie de página mejorado
$html .= '
    <div class="footer">
        Documento generado automáticamente por el Sistema de Gestión FUT - ' . $configuracion['nombre'] . ' - ' . date('d/m/Y H:i:s') . '
    </div>
';

// Escribir el contenido HTML de la página 1
$pdf->writeHTML($html, true, false, true, false, '');

// ========== PÁGINA 2: COPIA DE DNI ==========
if (!empty($fut['adjunta_copia_dni_path']) && file_exists($fut['adjunta_copia_dni_path'])) {
    $pdf->AddPage();
    
    $html_dni = $estilo . '
        <div class="header">
            <div class="institucion">' . htmlspecialchars($configuracion['nombre']) . '</div>
            <div class="titulo">COMPROBANTE - COPIA DE DNI</div>
            <div style="font-size: 12px; color: #7f8c8d;">FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . ' - ' . htmlspecialchars($fut['apellidos_nombres']) . '</div>
        </div>
        
        <div class="pagina-comprobante">
            Documento Nacional de Identidad
        </div>
    ';
    
    // Agregar imagen del DNI
    $dni_data = base64_encode(file_get_contents($fut['adjunta_copia_dni_path']));
    $dni_info = getimagesize($fut['adjunta_copia_dni_path']);
    $dni_mime = $dni_info['mime'];
    
    $html_dni .= '
        <div style="text-align: center;">
            <img class="imagen-comprobante" src="data:' . $dni_mime . ';base64,' . $dni_data . '" alt="Copia de DNI">
        </div>
        
        <div style="margin-top: 20px; text-align: center; font-size: 11px; color: #7f8c8d;">
            <strong>Solicitante:</strong> ' . htmlspecialchars($fut['apellidos_nombres']) . '<br>
            <strong>DNI:</strong> ' . htmlspecialchars($fut['nro_documento']) . '<br>
            <strong>Fecha de registro:</strong> ' . date('d/m/Y H:i', strtotime($fut['fecha_registro'])) . '
        </div>
        
        <div class="footer">
            Comprobante adjunto al FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . ' - ' . date('d/m/Y H:i:s') . '
        </div>
    ';
    
    $pdf->writeHTML($html_dni, true, false, true, false, '');
}

// ========== PÁGINA 3: RECIBO DE PAGO ==========
if (!empty($fut['adjunta_recibo_path']) && file_exists($fut['adjunta_recibo_path'])) {
    $pdf->AddPage();
    
    $html_recibo = $estilo . '
        <div class="header">
            <div class="institucion">' . htmlspecialchars($configuracion['nombre']) . '</div>
            <div class="titulo">COMPROBANTE - RECIBO DE PAGO</div>
            <div style="font-size: 12px; color: #7f8c8d;">FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . ' - ' . htmlspecialchars($fut['apellidos_nombres']) . '</div>
        </div>
        
        <div class="pagina-comprobante">
            Comprobante de Pago
        </div>
    ';
    
    // Agregar imagen del recibo
    $recibo_data = base64_encode(file_get_contents($fut['adjunta_recibo_path']));
    $recibo_info = getimagesize($fut['adjunta_recibo_path']);
    $recibo_mime = $recibo_info['mime'];
    
    $html_recibo .= '
        <div style="text-align: center;">
            <img class="imagen-comprobante" src="data:' . $recibo_mime . ';base64,' . $recibo_data . '" alt="Recibo de pago">
        </div>
        
        <div style="margin-top: 20px; text-align: center; font-size: 11px; color: #7f8c8d;">
            <strong>Solicitante:</strong> ' . htmlspecialchars($fut['apellidos_nombres']) . '<br>
            <strong>Documento:</strong> ' . htmlspecialchars($fut['tipo_documento']) . ' ' . htmlspecialchars($fut['nro_documento']) . '<br>
            <strong>Especialidad:</strong> ' . htmlspecialchars($fut['especialidad']) . ' - ' . htmlspecialchars($fut['ciclo']) . ' ' . htmlspecialchars($fut['turno']) . '<br>
            <strong>Fecha de registro:</strong> ' . date('d/m/Y H:i', strtotime($fut['fecha_registro'])) . '
        </div>
        
        <div class="footer">
            Comprobante adjunto al FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . ' - ' . date('d/m/Y H:i:s') . '
        </div>
    ';
    
    $pdf->writeHTML($html_recibo, true, false, true, false, '');
}

// Forzar la descarga del PDF
$pdf->Output('FUT-' . str_pad($fut['id_fut'], 6, '0', STR_PAD_LEFT) . '_' . str_replace(' ', '_', $fut['apellidos_nombres']) . '.pdf', 'D');
exit;
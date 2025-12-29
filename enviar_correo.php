<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // PHPMailer
include 'conexion/bd.php'; // conexión MySQL

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- Capturar datos del formulario ---
    $nombre = $_POST['nombres'] ?? '';
    $apellidoP = $_POST['apellido_paterno'] ?? '';
    $apellidoM = $_POST['apellido_materno'] ?? '';
    $email = $_POST['email'] ?? '';
    $tipoDocID = $_POST['tipo_documento'] ?? '';
    $numDoc = $_POST['numero_documento'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $detalle = $_POST['detalle'] ?? '';
    $pedido = $_POST['pedido'] ?? '';
    $motivo = $_POST['motivo'] ?? '';
    $tipoComunicacion = $_POST['tipo_comunicacion'] ?? '';
    $archivoAdjunto = $_FILES['archivo']['tmp_name'] ?? '';

    // --- Obtener nombre del tipo de documento ---
    $tipoDocNombre = "No especificado";
    if (!empty($tipoDocID)) {
        $stmt = $conex->prepare("SELECT nombre FROM tipodocumento WHERE id_tipo = ?");
        $stmt->bind_param("i", $tipoDocID);
        $stmt->execute();
        $stmt->bind_result($tipoDocNombre);
        $stmt->fetch();
        $stmt->close();
    }

    // --- Configurar PHPMailer ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'jl9324273@gmail.com'; // tu correo Gmail
        $mail->Password   = 'fwrl hxdo jqqp rxrl'; // tu contraseña de aplicación
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // ✅ CAMBIO CLAVE: mostrar nombre/email del usuario como remitente
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mail->setFrom($email, "$nombre $apellidoP $apellidoM");
            $mail->addReplyTo($email, "$nombre $apellidoP $apellidoM");
        } else {
            // Si el correo ingresado no es válido, usa tu correo como respaldo
            $mail->setFrom('jl9324273@gmail.com', 'Libro de Reclamaciones');
        }

        // Destinatario (tú o el administrador)
        $mail->addAddress('jl9324273@gmail.com', 'Administrador');

        // Si hay archivo adjunto
        if (!empty($archivoAdjunto) && is_uploaded_file($archivoAdjunto)) {
            $mail->addAttachment($archivoAdjunto, $_FILES['archivo']['name']);
        }

        // --- Contenido del correo ---
        $mail->isHTML(true);
        $mail->Subject = "Nuevo Reclamo recibido - $nombre $apellidoP";
        $mail->Body = "
            <h2>📩 Nuevo Reclamo Registrado</h2>
            <p><b>Nombre:</b> $nombre $apellidoP $apellidoM</p>
            <p><b>Email:</b> $email</p>
            <p><b>Teléfono:</b> $telefono</p>
            <p><b>Tipo de Documento:</b> $tipoDocNombre</p>
            <p><b>N° Documento:</b> $numDoc</p>
            <p><b>Motivo:</b> $motivo</p>
            <p><b>Tipo de Comunicación:</b> $tipoComunicacion</p>
            <p><b>Detalle:</b><br>$detalle</p>
            <p><b>Pedido:</b><br>$pedido</p>
        ";

        $mail->send();

        echo "<script>
            alert('✅ Reclamo enviado correctamente. Le responderemos pronto.');
            window.location.href='libro.php';
        </script>";

    } catch (Exception $e) {
        echo "<script>
            alert('❌ Error al enviar el correo: {$mail->ErrorInfo}');
            window.location.href='libro.php';
        </script>";
    }
}
?>

<?php
// chatbot.php
include 'conexion/bd.php';

// Consulta para obtener configuración del sitio
$sql_config = "SELECT * FROM configuracion LIMIT 1";
$result_config = $conex->query($sql_config);
$config = $result_config->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot - <?= $config['nombre'] ?? 'Escuela' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --verde-oscuro: #4E8F36;
        --verde-claro: #6CC24A;
        --verde-medio: #5BA83F;
        --gris-fondo: #f4f7f4;
    }

    .chat-container {
        max-width: 800px;
        margin: 50px auto;
        border-radius: 20px;
        box-shadow: 0 10px 35px rgba(0,0,0,0.15);
        overflow: hidden;
        background: rgba(255,255,255,0.7);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.4);
    }

    .chat-header {
        background: linear-gradient(135deg, var(--verde-oscuro), var(--verde-claro));
        color: white;
        padding: 18px;
        text-align: center;
        font-weight: 700;
        font-size: 1.3rem;
        letter-spacing: 1px;
    }

    .chat-messages {
        height: 400px;
        overflow-y: auto;
        padding: 20px;
        background: var(--gris-fondo);
    }

    .message {
        margin-bottom: 15px;
        padding: 12px 15px;
        border-radius: 15px;
        max-width: 80%;
        font-size: 0.95rem;
        line-height: 1.4;
    }

    .user-message {
        background: linear-gradient(135deg, var(--verde-claro), var(--verde-oscuro));
        color: white;
        margin-left: auto;
        border-bottom-right-radius: 5px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .bot-message {
        background: white;
        border: 1px solid #e0e0e0;
        border-bottom-left-radius: 5px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .chat-input {
        padding: 18px;
        background: white;
        border-top: 1px solid #e0e0e0;
    }

    .chat-input input {
        width: 100%;
        padding: 12px 15px;
        border-radius: 10px;
        border: 1px solid #bcd8b9;
        outline: none;
        transition: 0.3s;
    }

    .chat-input input:focus {
        border-color: var(--verde-claro);
        box-shadow: 0 0 8px rgba(108,194,74,0.3);
    }
</style>

</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h3><i class="fas fa-robot me-2"></i>Asistente Virtual</h3>
            <p class="mb-0">¿En qué puedo ayudarte?</p>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message bot-message">
                <strong>Asistente:</strong> ¡Hola! Soy tu asistente virtual. Puedo ayudarte con información sobre:
                <br>• Horarios de atención
                <br>• Cursos disponibles
                <br>• Admisiones
                <br>• Contacto
                <br>• Y mucho más...
            </div>
        </div>
        <div class="chat-input">
            <div class="input-group">
                <input type="text" class="form-control" id="userInput" placeholder="Escribe tu pregunta...">
                <button class="btn btn-primary" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
        function sendMessage() {
            const userInput = document.getElementById('userInput');
            const message = userInput.value.trim();
            
            if (message === '') return;
            
            // Agregar mensaje del usuario
            addMessage(message, 'user');
            userInput.value = '';
            
            // Simular respuesta del bot (aquí integrarías tu IA)
            setTimeout(() => {
                const response = generateResponse(message);
                addMessage(response, 'bot');
            }, 1000);
        }
        
        function addMessage(text, sender) {
            const chatMessages = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}-message`;
            messageDiv.innerHTML = `<strong>${sender === 'user' ? 'Tú' : 'Asistente'}:</strong> ${text}`;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function generateResponse(message) {
            const lowerMessage = message.toLowerCase();
            
            // Respuestas basadas en palabras clave
            if (lowerMessage.includes('horario') || lowerMessage.includes('atención') || lowerMessage.includes('atencion')) {
                return "Nuestro horario de atención es de lunes a viernes de 8:00 AM a 3:30 PM. Para consultas en secretaría académica, puedes acudir en ese horario.";
            } else if (lowerMessage.includes('curso') || lowerMessage.includes('carrera') || lowerMessage.includes('estudio')) {
                return "Ofrecemos diversos cursos y programas educativos. Te recomiendo visitar la sección 'Cursos' en nuestra página principal para ver todos los programas disponibles.";
            } else if (lowerMessage.includes('admision') || lowerMessage.includes('inscripción') || lowerMessage.includes('inscripcion')) {
                return "El proceso de admisión está abierto. Puedes realizar tu FUT (Formulario Único de Trámite) desde nuestra página principal o acercarte a nuestras instalaciones.";
            } else if (lowerMessage.includes('contacto') || lowerMessage.includes('teléfono') || lowerMessage.includes('telefono')) {
                return "Puedes contactarnos al teléfono: <?= $config['telefono'] ?? '+1 234 567 8900' ?> o escribirnos al correo: info@<?= strtolower(str_replace(' ', '', $config['nombre'] ?? 'escuela')) ?>.com";
            } else if (lowerMessage.includes('dirección') || lowerMessage.includes('direccion') || lowerMessage.includes('ubicación')) {
                return "Estamos ubicados en: <?= $config['direccion'] ?? 'Av. Principal #123' ?>";
            } else if (lowerMessage.includes('fut') || lowerMessage.includes('formulario')) {
                return "Puedes realizar tu FUT haciendo clic en el botón 'Realizar FUT' en la página principal o directamente en fut.php";
            } else {
                return "Gracias por tu pregunta. Para información más específica sobre: horarios, cursos, admisiones o contacto, puedes preguntarme directamente. También puedes comunicarte con nosotros a través del formulario de contacto.";
            }
        }
        
        // Permitir enviar con Enter
        document.getElementById('userInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    </script>
</body>
</html>
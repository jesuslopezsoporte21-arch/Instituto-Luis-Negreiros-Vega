# 🎓 Sistema Académico – Instituto Luis Negreiros Vega

Este proyecto es un sistema web desarrollado en PHP para la gestión académica
del Instituto **Luis Negreiros Vega**.

El sistema simula el funcionamiento de una plataforma tipo **Google Classroom**,
permitiendo la interacción entre administradores, docentes y estudiantes,
además de trámites virtuales y comunicación desde la página principal.

---

##  Tecnologías utilizadas

- PHP
- MySQL
- HTML, CSS y JavaScript
- Composer
- TCPDF (generación de PDFs)
- PHPMailer (envío de correos)
- XAMPP
- Visual Studio Code

**Versión de Composer usada en el proyecto:**
Composer version 2.8.11

---

##  Estructura del proyecto

La estructura principal del proyecto es la siguiente:
proyecto propio/
│
├── tcpdf/ # Librería TCPDF para generar documentos PDF
│ ├── tcpdf.php
│ ├── tcpdf_autoconfig.php
│ └── examples/
│
├── vendor/ # Librerías instaladas por Composer
│ ├── composer/
│ ├── phpmailer/
│ └── autoload.php
│
├── uploads/ # Archivos subidos por los usuarios
│
├── conexion/
│ └── bd.php # Archivo de conexión a la base de datos
│
├── chatbot.php # Chatbot informativo
├── cursos.php # Gestión de cursos
├── configuracion.php # Configuración del sistema
├── composer.json
├── composer.lock
├── README.md

---

## Instalación del sistema

### 1. Servidor local
Se recomienda usar **XAMPP** con Apache y MySQL activos.

Colocar la carpeta del proyecto dentro de:
C:\xampp\htdocs\proyecto propio

---

### 2. Instalación de dependencias (Composer)

El proyecto usa librerías externas.  
Desde la carpeta del proyecto ejecutar:

composer install

Esto generará automáticamente la carpeta `vendor`.

---

## Base de datos

### Nombre de la base de datos

escuelapropia


La base de datos debe ser creada en **phpMyAdmin**.

---

### Conexión a la base de datos

El archivo de conexión se encuentra en la ruta:

conexion/bd.php

Ejemplo de configuración:

```php
<?php
$local="localhost";
$user="root";
$contraseña="";
$namebd="escuelapropia";

$conex=new mysqli($local,$user,$contraseña,$namebd);
?>
Aquí se pueden modificar los datos según la configuración del servidor.

Ejecución del sistema

Abrir el navegador y acceder a:

http://localhost/proyecto propio

Usuarios de acceso (pruebas)
👑 Administrador

Nombre: Jesus Lopez Escobar

Correo: 72151802@iestpcolegio.edu.pe

Contraseña: admin123

👨‍🏫 Docente

Nombre: Jhon Tapia

Correo: 76478949@iestpcolegio.edu.pe

Contraseña: Docente123

🎓 Estudiante

Nombre: Leonardo Cerna

Correo: 24354545@iestpcolegio.edu.pe

Contraseña: Estudiante123

🔧 Funcionalidades del sistema
Administrador

Crear y gestionar:

Estudiantes

Docentes

Seguridad

Administradores

Crear cursos y asignarlos a docentes

Visualizar mensajes enviados desde la página principal

Recepción de trámites (FUT)

Descargar documentos en PDF (DNI y voucher de pago)

Cambiar nombre y logo del instituto

Configuración general del sistema

Docente

Visualizar los cursos que dicta

Enviar tareas por cada curso

Ver tareas enviadas por los estudiantes

Un docente puede dictar varios cursos

Estudiante

Visualizar cursos matriculados

Enviar tareas

Ver tareas calificadas

Ver notas y promedios

Funcionamiento similar a Google Classroom

🏠 Página principal del sistema

La página principal permite:

Enviar mensajes al administrador

Generar FUT

Enviar reclamos (Libro de reclamaciones)

Uso de un chatbot informativo

📌 Notas finales

Proyecto con fines educativos

Credenciales solo para pruebas

Recomendado usar XAMPP actualizado

El sistema puede ampliarse con más módulos

✍ Autor

Jesús López Escobar


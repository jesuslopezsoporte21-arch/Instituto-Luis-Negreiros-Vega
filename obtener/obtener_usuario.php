<?php
session_start();
require_once("../conexion/bd.php");

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT u.*, g.nombre as genero, r.nombre as rol, t.nombre as tipo_documento, 
                   e.nombre as especialidad
            FROM usuarios u 
            INNER JOIN genero g ON u.id_genero = g.id_genero 
            INNER JOIN roles r ON u.id_rol = r.id_rol 
            INNER JOIN tipodocumento t ON u.id_tipo = t.id_tipo 
            LEFT JOIN especialidad e ON u.id_especialidad = e.id_especialidad 
            WHERE u.id_usuario = ?";
    
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $usuario = $result->fetch_assoc();
        echo json_encode($usuario);
    } else {
        echo json_encode(['error' => 'Usuario no encontrado']);
    }
} else {
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>
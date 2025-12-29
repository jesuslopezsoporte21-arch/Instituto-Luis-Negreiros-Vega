-- Tabla para las tareas asignadas por los profesores
CREATE TABLE tareas (
  id_tarea INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_profe_curso INT NOT NULL,
  titulo VARCHAR(300) NOT NULL,
  descripcion TEXT,
  archivo_tarea VARCHAR(300) NULL, -- PDF, imagen, etc. que sube el profesor
  fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fecha_limite DATETIME NULL, -- Fecha límite opcional para entregar
  estado ENUM('Activa', 'Inactiva') DEFAULT 'Activa',
  FOREIGN KEY (id_profe_curso) REFERENCES profesor_curso(id_profe_curso)
);

-- Tabla para las entregas de los estudiantes
CREATE TABLE entregas_tareas (
  id_entrega INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_tarea INT NOT NULL,
  id_estudiante_curso INT NOT NULL,
  archivo_entrega VARCHAR(300) NULL, -- Archivo que sube el estudiante
  comentario_estudiante TEXT NULL, -- Comentario del estudiante
  fecha_entrega DATETIME DEFAULT CURRENT_TIMESTAMP,
  estado ENUM('Entregado', 'Calificado') DEFAULT 'Entregado',
  nota DECIMAL(5,2) NULL, -- Nota que asigna el profesor
  comentario_profesor TEXT NULL, -- Comentario del profesor al calificar
  fecha_calificacion DATETIME NULL,
  FOREIGN KEY (id_tarea) REFERENCES tareas(id_tarea),
  FOREIGN KEY (id_estudiante_curso) REFERENCES estudiante_curso(id_estudiante_curso),
  UNIQUE KEY unique_entrega_estudiante (id_tarea, id_estudiante_curso)
);
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE tareas;
SET FOREIGN_KEY_CHECKS = 1;

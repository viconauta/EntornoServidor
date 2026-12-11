-- ============================================================================
-- Base de datos: club_deportivo
-- Proyecto DWES (PHP 8.2+ y MySQL / mysqli)
-- Contiene exactamente las 5 tablas especificadas en el enunciado y datos
-- de ejemplo iniciales para probar todas las funcionalidades.
-- ============================================================================

DROP DATABASE IF EXISTS club_deportivo;
CREATE DATABASE club_deportivo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE club_deportivo;

-- ----------------------------------------------------------------------------
-- 1. Tabla socio
-- ----------------------------------------------------------------------------
CREATE TABLE socio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Nombre VARCHAR(100) NOT NULL,
    DNI VARCHAR(20) NOT NULL DEFAULT '',
    Edad INT DEFAULT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    `Teléfono` VARCHAR(20) NOT NULL,
    Foto VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla servicio
-- ----------------------------------------------------------------------------
CREATE TABLE servicio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    `Descripción` VARCHAR(150) NOT NULL,
    `Duración` INT NOT NULL,
    Precio DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla testimonio
-- ----------------------------------------------------------------------------
CREATE TABLE testimonio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Autor INT NOT NULL,
    Contenido TEXT NOT NULL,
    fecha DATE NOT NULL,
    CONSTRAINT fk_testimonio_socio
        FOREIGN KEY (Autor) REFERENCES socio(Id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla noticia
-- ----------------------------------------------------------------------------
CREATE TABLE noticia (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Titulo VARCHAR(200) NOT NULL,
    Contenido TEXT NOT NULL,
    Imagen VARCHAR(255) NOT NULL,
    Fecha DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla citas
-- Clave primaria compuesta (socio, Fecha, Hora): impide que un mismo socio
-- tenga dos citas en la misma fecha y hora, pero permite que distintos socios
-- tengan cita a la misma fecha y hora.
-- ----------------------------------------------------------------------------
CREATE TABLE citas (
    socio INT NOT NULL,
    servicio INT NOT NULL,
    Fecha DATE NOT NULL,
    Hora TIME NOT NULL,
    PRIMARY KEY (socio, Fecha, Hora),
    CONSTRAINT fk_citas_socio
        FOREIGN KEY (socio) REFERENCES socio(Id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_citas_servicio
        FOREIGN KEY (servicio) REFERENCES servicio(Id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS DE EJEMPLO INICIALES
-- ============================================================================

-- Socios (la contraseña de ejemplo para todos es 'socio123', almacenada con password_hash)
SET @modo_sql_anterior = @@sql_mode;
SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_AUTO_VALUE_ON_ZERO');
INSERT INTO socio (Id, Nombre, DNI, Edad, usuario, password, `Teléfono`, Foto) VALUES
(0, 'Administrador', '', NULL, 'admin', '$2y$12$8eGm4Ol2rVEJQTyJlXQ.ceEP9Y/rbMSKf5KSa2hE7M7pk8DaYt6dO', '', '');
SET SESSION sql_mode = @modo_sql_anterior;

INSERT INTO socio (Nombre, Edad, usuario, password, `Teléfono`, Foto) VALUES
('Laura Martínez Gómez', 29, 'laura.mg', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '612345678', 'imagenes/socios/socio1.png'),
('Carlos Ruiz Navarro', 35, 'carlos.rn', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '623456789', 'imagenes/socios/socio2.png'),
('Elena Fernández López', 42, 'elena.fl', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '634567890', 'imagenes/socios/socio3.png'),
('Javier Sánchez Torres', 24, 'javier.st', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '645678901', 'imagenes/socios/socio4.png'),
('Marta Jiménez Castro', 31, 'marta.jc', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '656789012', 'imagenes/socios/socio5.png'),
('David Moreno Serrano', 38, 'david.ms', '$2y$12$ffd5F.syPgEkVFVVrchr5O/JYUwu5b8nW0wUl.ptaxA7LYFSAO5sa', '667890123', 'imagenes/socios/socio6.png');

-- Servicios disponibles en el club
INSERT INTO servicio (`Descripción`, `Duración`, Precio) VALUES
('Entrenamiento personal en sala', 60, 35.00),
('Fisioterapia y descarga muscular', 45, 42.50),
('Clase dirigida de natación', 50, 18.00),
('Reserva pista de pádel cubierta', 90, 24.00),
('Pilates terapéutico en grupo reducido', 55, 16.50),
('Valoración física y plan nutricional', 45, 30.00);

-- Testimonios de socios (fechas variadas para comprobar el orden DESC)
INSERT INTO testimonio (Autor, Contenido, fecha) VALUES
(1, 'Llevo más de un año entrenando en el club y la atención de los monitores es excelente. Las instalaciones siempre están impecables.', DATE_SUB(CURDATE(), INTERVAL 40 DAY)),
(2, 'Gracias a las sesiones de fisioterapia recuperé la movilidad del hombro en pocas semanas. Totalmente recomendable.', DATE_SUB(CURDATE(), INTERVAL 25 DAY)),
(3, 'Las clases de pilates me han ayudado muchísimo con los dolores de espalda. El ambiente entre socios es muy cercano.', DATE_SUB(CURDATE(), INTERVAL 15 DAY)),
(4, 'Las pistas de pádel cubiertas son perfectas incluso en días de lluvia y reservar cita es rápido y cómodo.', DATE_SUB(CURDATE(), INTERVAL 7 DAY)),
(5, 'Empecé con el plan nutricional y entrenamiento personal hace tres meses y los resultados han superado mis expectativas.', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(6, 'Un club deportivo familiar, con buenos horarios y profesionales muy pendientes de la evolución de cada socio.', CURDATE());

-- Noticias (6 publicadas <= CURDATE() y 1 programada futura > CURDATE() para validar filtrado en portada y paginación 4 en 4)
INSERT INTO noticia (Titulo, Contenido, Imagen, Fecha) VALUES
('Inauguración de la nueva zona de entrenamiento funcional',
 'Este mes estrenamos una zona renovada de 200 metros cuadrados equipada con jaulas de fuerza, trineos de arrastre y suelo técnico amortiguado.\n\nTodos los socios podrán disfrutar de sesiones introductorias gratuitas durante las dos primeras semanas con nuestros entrenadores certificados.',
 'imagenes/noticias/noticia1.png', DATE_SUB(CURDATE(), INTERVAL 35 DAY)),

('Torneo de pádel de primavera para socios',
 'Abrimos el plazo de inscripción para nuestro clásico torneo social de pádel por parejas en categorías masculina, femenina y mixta.\n\nCada pareja disputará al menos tres partidos garantizados y habrá premios deportivos para los finalistas de cada cuadro.',
 'imagenes/noticias/noticia2.png', DATE_SUB(CURDATE(), INTERVAL 24 DAY)),

('Ampliación de horarios en la piscina climatizada',
 'Atendiendo a las sugerencias de nuestros socios, la piscina climatizada abrirá desde las 7:00 de la mañana de lunes a viernes.\n\nSe mantienen las calles reservadas para nado libre y las franjas de clases dirigidas por niveles.',
 'imagenes/noticias/noticia3.png', DATE_SUB(CURDATE(), INTERVAL 14 DAY)),

('Taller gratuito de prevención de lesiones en corredores',
 'Nuestro equipo de fisioterapia deportiva impartirá una charla práctica sobre técnica de carrera, calentamiento activo y recuperación tras tiradas largas.\n\nLa asistencia es libre para todos los socios hasta completar aforo en la sala polivalente.',
 'imagenes/noticias/noticia4.png', DATE_SUB(CURDATE(), INTERVAL 6 DAY)),

('Nuevas sesiones de pilates matinal los martes y jueves',
 'Incorporamos dos nuevos grupos de pilates terapéutico en horario de 9:30 a 10:25 para facilitar la asistencia antes de la jornada laboral.\n\nYa puedes solicitar cita previa desde la sección de reservas del club.',
 'imagenes/noticias/noticia5.png', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),

('Acuerdo de colaboración con clínica de medicina deportiva',
 'Los socios del club contarán con descuentos preferentes en pruebas de esfuerzo, estudios de pisada y revisiones cardiológicas anuales.\n\nPresenta tu usuario de socio en recepción para recibir el volante de descuento.',
 'imagenes/noticias/noticia6.png', CURDATE()),

('Campamento deportivo de verano: avance de fechas',
 'Esta noticia está programada para publicarse próximamente y no debe aparecer en la portada hasta alcanzar su fecha de publicación.\n\nIncluirá actividades de natación, pádel y multideporte para jóvenes.',
 'imagenes/noticias/noticia1.png', DATE_ADD(CURDATE(), INTERVAL 10 DAY));

-- Citas (histórico pasado, citas de hoy no cancelables, citas futuras cancelables y citas simultáneas de distintos socios)
INSERT INTO citas (socio, servicio, Fecha, Hora) VALUES
-- Citas pasadas (histórico: no se pueden borrar)
(1, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '10:00:00'),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '17:30:00'),
(3, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '18:00:00'),

-- Citas del día actual (no se pueden borrar porque requieren antelación hasta el día anterior)
(4, 4, CURDATE(), '11:00:00'),
(5, 6, CURDATE(), '19:00:00'),

-- Citas futuras (se pueden cancelar/borrar con antelación)
(1, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:30:00'),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00'),
-- Misma fecha y hora para distinto socio (permitido por haber varios trabajadores)
(3, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00'),
(6, 4, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '20:00:00'),
-- Cita en el mes siguiente para probar la navegación del calendario
(4, 1, DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '12:00:00');

CREATE DATABASE IF NOT EXISTS muebles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE muebles;

CREATE TABLE IF NOT EXISTS mobiliario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    company VARCHAR(100) NOT NULL,
    image VARCHAR(255) NOT NULL,
    price DECIMAL(10, 2) NOT NULL
);

INSERT INTO mobiliario (title, company, image, price) VALUES
('Mesa de comedor nórdica', 'ikea', 'https://picsum.photos/seed/mesa1/400/300', 129.99),
('Silla ergonómica', 'caressa', 'https://picsum.photos/seed/silla1/400/300', 49.50),
('Sofá tres plazas', 'marcos', 'https://picsum.photos/seed/sofa1/400/300', 450.00),
('Estantería modular', 'ikea', 'https://picsum.photos/seed/estante1/400/300', 89.00),
('Lámpara de pie', 'liddy', 'https://picsum.photos/seed/lampara1/400/300', 35.00),
('Sillón de lectura', 'caressa', 'https://picsum.photos/seed/sillon1/400/300', 199.99),
('Mesa auxiliar', 'liddy', 'https://picsum.photos/seed/mesa2/400/300', 29.95),
('Cama doble', 'marcos', 'https://picsum.photos/seed/cama1/400/300', 320.00);
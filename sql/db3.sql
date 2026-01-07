-- 🧹 1. Reiniciar base de datos
DROP DATABASE IF EXISTS parqueo;
CREATE DATABASE parqueo;
USE parqueo;

-- 👤 2. Usuarios del sistema
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) UNIQUE NOT NULL,
    clave VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'usuario') DEFAULT 'usuario',
    token_verificacion VARCHAR(255) DEFAULT NULL,
    activo BOOLEAN DEFAULT 0,
    verificado BOOLEAN DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 👥 3. Clientes del parqueo
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    carnet_ci VARCHAR(20) NOT NULL,
    lugar_emision VARCHAR(50) NOT NULL,
    celular VARCHAR(20),
    correo VARCHAR(100),
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 🛵 4. Vehículos de clientes
CREATE TABLE vehiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    tipo_vehiculo ENUM('Auto', 'Moto') NOT NULL,
    placa VARCHAR(20) NOT NULL,
    color VARCHAR(50),
    tipo_pago ENUM('Efectivo', 'QR') DEFAULT 'Efectivo',
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);

-- 🏢 5. Pisos del edificio
CREATE TABLE pisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL -- Ej: Piso 1
);

-- 🅿️ 6. Espacios por piso
CREATE TABLE espacios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    piso_id INT NOT NULL,
    codigo_espacio VARCHAR(20) NOT NULL, -- Ej: 1-1
    ocupado BOOLEAN DEFAULT 0,
    FOREIGN KEY (piso_id) REFERENCES pisos(id) ON DELETE CASCADE
);

-- 🔧 7. Tipos de servicio y duración
CREATE TABLE servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_servicio ENUM('Alojamiento', 'Temporal') NOT NULL,
    duracion ENUM('Diario', 'Semanal', 'Mensual', '1 Hora', '3 Horas', '5 Horas') NOT NULL
);

-- 💵 8. Precios por combinación de tipo/duración/vehículo
CREATE TABLE precios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_vehiculo ENUM('Auto', 'Moto'),
    tipo_servicio ENUM('Alojamiento', 'Temporal'),
    duracion VARCHAR(20),
    precio DECIMAL(10,2)
);

-- 🧾 9. Registros de ingreso/salida y pagos
CREATE TABLE registros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    vehiculo_id INT NOT NULL,
    servicio_id INT NOT NULL,
    espacio_id INT NOT NULL,
    hora_ingreso DATETIME NOT NULL,
    hora_salida DATETIME DEFAULT NULL,
    pagado BOOLEAN DEFAULT 0,
    monto_bs DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id) ON DELETE CASCADE,
    FOREIGN KEY (servicio_id) REFERENCES servicios(id),
    FOREIGN KEY (espacio_id) REFERENCES espacios(id)
);


-- 📌 Insertar pisos
INSERT INTO pisos (nombre) VALUES 
('Piso 1'), ('Piso 2'), ('Piso 3');

-- 📌 Insertar espacios por piso (20 por cada uno)
-- Piso 1
INSERT INTO espacios (piso_id, codigo_espacio) VALUES
(1, '1-1'), (1, '1-2'), (1, '1-3'), (1, '1-4'), (1, '1-5'),
(1, '1-6'), (1, '1-7'), (1, '1-8'), (1, '1-9'), (1, '1-10'),
(1, '1-11'), (1, '1-12'), (1, '1-13'), (1, '1-14'), (1, '1-15'),
(1, '1-16'), (1, '1-17'), (1, '1-18'), (1, '1-19'), (1, '1-20');

-- Piso 2
INSERT INTO espacios (piso_id, codigo_espacio) VALUES
(2, '2-1'), (2, '2-2'), (2, '2-3'), (2, '2-4'), (2, '2-5'),
(2, '2-6'), (2, '2-7'), (2, '2-8'), (2, '2-9'), (2, '2-10'),
(2, '2-11'), (2, '2-12'), (2, '2-13'), (2, '2-14'), (2, '2-15'),
(2, '2-16'), (2, '2-17'), (2, '2-18'), (2, '2-19'), (2, '2-20');

-- Piso 3
INSERT INTO espacios (piso_id, codigo_espacio) VALUES
(3, '3-1'), (3, '3-2'), (3, '3-3'), (3, '3-4'), (3, '3-5'),
(3, '3-6'), (3, '3-7'), (3, '3-8'), (3, '3-9'), (3, '3-10'),
(3, '3-11'), (3, '3-12'), (3, '3-13'), (3, '3-14'), (3, '3-15'),
(3, '3-16'), (3, '3-17'), (3, '3-18'), (3, '3-19'), (3, '3-20');

-- 📌 Insertar servicios
INSERT INTO servicios (tipo_servicio, duracion) VALUES
('Alojamiento', 'Diario'),
('Alojamiento', 'Semanal'),
('Alojamiento', 'Mensual'),
('Temporal', '1 Hora'),
('Temporal', '3 Horas'),
('Temporal', '5 Horas');

-- 📌 Insertar precios por servicio y tipo de vehículo
INSERT INTO precios (tipo_vehiculo, tipo_servicio, duracion, precio) VALUES
-- Autos
('Auto', 'Alojamiento', 'Diario', 20.00),
('Auto', 'Alojamiento', 'Semanal', 100.00),
('Auto', 'Alojamiento', 'Mensual', 350.00),
('Auto', 'Temporal', '1 Hora', 5.00),
('Auto', 'Temporal', '3 Horas', 10.00),
('Auto', 'Temporal', '5 Horas', 15.00),
-- Motos
('Moto', 'Alojamiento', 'Diario', 10.00),
('Moto', 'Alojamiento', 'Semanal', 50.00),
('Moto', 'Alojamiento', 'Mensual', 180.00),
('Moto', 'Temporal', '1 Hora', 2.00),
('Moto', 'Temporal', '3 Horas', 5.00),
('Moto', 'Temporal', '5 Horas', 8.00);



ALTER TABLE clientes ADD usuario_id INT NOT NULL DEFAULT 1;
ALTER TABLE clientes ADD FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE;


ALTER TABLE clientes ADD estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo';


-- Usando TINYINT
ALTER TABLE espacios MODIFY ocupado TINYINT NOT NULL DEFAULT 0;
-- 0 = Libre
-- 1 = Ocupado
-- 2 = Mantenimiento

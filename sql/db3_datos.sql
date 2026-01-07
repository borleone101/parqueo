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




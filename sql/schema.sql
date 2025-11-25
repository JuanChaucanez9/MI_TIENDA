--
-- Archivo: schema.sql
-- Descripcion: Definicion de la tabla products y datos de prueba para PostgreSQL.
--

-- Configurar para que las fechas se guarden en UTC
SET TIMEZONE = 'UTC';

-- 1. Tabla de Productos
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price NUMERIC(10,2) NOT NULL DEFAULT 0.00,
    stock INTEGER NOT NULL DEFAULT 0,
    category VARCHAR(100),
    image_path VARCHAR(512) DEFAULT NULL, -- Ruta relativa al directorio /uploads
    created_at TIMESTAMP WITH TIME ZONE DEFAULT now(),
    updated_at TIMESTAMP WITH TIME ZONE
);

-- 2. Indices
CREATE INDEX idx_products_category ON products (category);
CREATE INDEX idx_products_name ON products (name);

-- 3. Datos de Prueba (3 productos)
INSERT INTO products (name, description, price, stock, category, image_path, updated_at) VALUES
('Taza de Café Programador', 'Taza de cerámica con un algoritmo divertido impreso. Ideal para madrugadas.', 12.50, 45, 'Accesorios', 'taza_programador.jpg', now()),
('Teclado Mecánico RGB', 'Teclado de switches Cherry MX Red, con iluminación RGB personalizable.', 89.99, 15, 'Hardware', NULL, now()),
('Mousepad XL Ergonómico', 'Mousepad extra grande con soporte de gel para la muñeca. Mejora la productividad.', 25.00, 75, 'Accesorios', NULL, now());
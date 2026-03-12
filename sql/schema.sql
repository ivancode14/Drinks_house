-- Crea la base de datos manualmente si aun no existe:
-- CREATE DATABASE drinks_house_db;

-- Tabla de ingresos del negocio.
CREATE TABLE IF NOT EXISTS ingresos (
    id SERIAL PRIMARY KEY,
    fecha TIMESTAMP NOT NULL DEFAULT NOW(),
    categoria VARCHAR(100) NOT NULL,
    descripcion TEXT,
    monto NUMERIC(12, 2) NOT NULL CHECK (monto > 0)
);

-- Tabla de egresos del negocio.
CREATE TABLE IF NOT EXISTS egresos (
    id SERIAL PRIMARY KEY,
    fecha TIMESTAMP NOT NULL DEFAULT NOW(),
    categoria VARCHAR(100) NOT NULL,
    descripcion TEXT,
    monto NUMERIC(12, 2) NOT NULL CHECK (monto > 0)
);

-- Cabecera del ticket de venta.
CREATE TABLE IF NOT EXISTS tickets (
    id SERIAL PRIMARY KEY,
    numero_ticket VARCHAR(40) NOT NULL UNIQUE,
    cliente_nombre VARCHAR(120) NOT NULL,
    total NUMERIC(12, 2) NOT NULL CHECK (total >= 0),
    estado VARCHAR(20) NOT NULL DEFAULT 'emitido',
    fecha_cancelacion TIMESTAMP NULL,
    motivo_cancelacion VARCHAR(255),
    fecha TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Detalle de productos por ticket.
CREATE TABLE IF NOT EXISTS ticket_detalles (
    id SERIAL PRIMARY KEY,
    ticket_id INT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    producto VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL CHECK (cantidad > 0),
    precio_unitario NUMERIC(12, 2) NOT NULL CHECK (precio_unitario >= 0),
    subtotal NUMERIC(12, 2) NOT NULL CHECK (subtotal >= 0)
);

CREATE INDEX IF NOT EXISTS idx_ingresos_fecha ON ingresos(fecha DESC);
CREATE INDEX IF NOT EXISTS idx_egresos_fecha ON egresos(fecha DESC);
CREATE INDEX IF NOT EXISTS idx_tickets_fecha ON tickets(fecha DESC);

-- Usuarios del sistema para autenticacion y roles.
CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL CHECK (rol IN ('admin', 'cajero')),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Inventario basico de insumos/productos vendibles.
CREATE TABLE IF NOT EXISTS inventario (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL UNIQUE,
    unidad VARCHAR(30) NOT NULL DEFAULT 'unidad',
    chip_color VARCHAR(7) NOT NULL DEFAULT '#5b667a',
    stock_actual NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (stock_actual >= 0),
    stock_minimo NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (stock_minimo >= 0),
    costo_unitario NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (costo_unitario >= 0),
    fecha_actualizacion TIMESTAMP NOT NULL DEFAULT NOW(),
);

-- Historial de entradas/salidas de inventario.
CREATE TABLE IF NOT EXISTS inventario_movimientos (
    id SERIAL PRIMARY KEY,
    inventario_id INT NOT NULL REFERENCES inventario(id) ON DELETE CASCADE,
    tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('entrada', 'salida', 'ajuste')),
    cantidad NUMERIC(12, 2) NOT NULL CHECK (cantidad > 0),
    motivo VARCHAR(180),
    fecha TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_inventario_stock ON inventario(stock_actual);

-- Pedidos pendientes para finalizar mas tarde.
CREATE TABLE IF NOT EXISTS pedidos (
    id SERIAL PRIMARY KEY,
    numero_pedido VARCHAR(40) NOT NULL UNIQUE,
    cliente_nombre VARCHAR(120) NOT NULL DEFAULT 'Cliente general',
    total NUMERIC(12, 2) NOT NULL DEFAULT 0,
    estado VARCHAR(20) NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'finalizado', 'cancelado')),
    fecha_creacion TIMESTAMP NOT NULL DEFAULT NOW(),
    fecha_actualizacion TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS pedido_detalles (
    id SERIAL PRIMARY KEY,
    pedido_id INT NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
    producto_id INT REFERENCES inventario(id) ON DELETE SET NULL,
    producto_nombre VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL CHECK (cantidad > 0),
    precio_unitario NUMERIC(12, 2) NOT NULL CHECK (precio_unitario >= 0),
    subtotal NUMERIC(12, 2) NOT NULL CHECK (subtotal >= 0)
);

CREATE INDEX IF NOT EXISTS idx_pedidos_estado_fecha ON pedidos(estado, fecha_creacion DESC);

-- Clientes para seleccionar en el flujo de venta.
CREATE TABLE IF NOT EXISTS clientes (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT NOW()
);

INSERT INTO clientes (nombre, activo)
VALUES ('Cliente general', TRUE)
ON CONFLICT (nombre) DO NOTHING;

-- Usuario administrador inicial. Password: admin123
INSERT INTO usuarios (nombre, email, password_hash, rol)
VALUES ('Administrador', 'admin@drinkshouse.com', '$2y$10$ywuAINbnvXkVKsfFqd0KBuAy6W41iEXSLrfdEnguQ2v8x2S7uIRpy', 'admin')
ON CONFLICT (email) DO NOTHING;

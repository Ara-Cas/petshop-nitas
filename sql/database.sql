-- =============================================
-- BASE DE DATOS COMPLETA - PETSHOP NITAS
-- =============================================

CREATE DATABASE IF NOT EXISTS petshop_nitas;
USE petshop_nitas;

-- =============================================
-- 1. TABLA CLIENTE
-- =============================================
CREATE TABLE Cliente (
    id_cliente INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    direccion VARCHAR(200),
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 2. TABLA MASCOTA
-- =============================================
CREATE TABLE Mascota (
    id_mascota INT PRIMARY KEY AUTO_INCREMENT,
    id_cliente INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    especie VARCHAR(50) NOT NULL,
    raza VARCHAR(100),
    edad DECIMAL(4,1),
    peso DECIMAL(5,2),
    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente) ON DELETE CASCADE
);

-- =============================================
-- 3. TABLA VETERINARIO
-- =============================================
CREATE TABLE Veterinario (
    id_veterinario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    especialidad VARCHAR(100),
    telefono VARCHAR(20),
    correo VARCHAR(100)
);

-- =============================================
-- 4. TABLA USUARIO (para login)
-- =============================================
CREATE TABLE Usuario (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'veterinario') NOT NULL,
    id_veterinario INT NULL,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (id_veterinario) REFERENCES Veterinario(id_veterinario) ON DELETE SET NULL
);

-- =============================================
-- 5. TABLA PRODUCTO
-- =============================================
CREATE TABLE Producto (
    id_producto INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    stock_actual INT NOT NULL DEFAULT 0,
    ultima_actualizacion DATETIME DEFAULT NULL
);

-- =============================================
-- 6. TABLA VENTA
-- =============================================
CREATE TABLE Venta (
    id_venta INT PRIMARY KEY AUTO_INCREMENT,
    id_cliente INT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente)
);

-- =============================================
-- 7. TABLA DETALLE VENTA
-- =============================================
CREATE TABLE DetalleVenta (
    id_detalle INT PRIMARY KEY AUTO_INCREMENT,
    id_venta INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES Venta(id_venta) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES Producto(id_producto)
);

-- =============================================
-- 8. TABLA CITA
-- =============================================
CREATE TABLE Cita (
    id_cita INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    motivo TEXT,
    estado ENUM('Confirmada', 'Completada', 'Cancelada') DEFAULT 'Confirmada',
    FOREIGN KEY (id_mascota) REFERENCES Mascota(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES Veterinario(id_veterinario)
);

-- =============================================
-- 9. TABLA CONSULTA
-- =============================================
CREATE TABLE Consulta (
    id_consulta INT PRIMARY KEY AUTO_INCREMENT,
    id_cita INT NULL,
    id_veterinario INT NOT NULL,
    id_mascota INT NOT NULL,
    fecha DATE NOT NULL,
    diagnostico TEXT,
    tratamiento TEXT,
    observaciones TEXT,
    FOREIGN KEY (id_cita) REFERENCES Cita(id_cita) ON DELETE SET NULL,
    FOREIGN KEY (id_veterinario) REFERENCES Veterinario(id_veterinario),
    FOREIGN KEY (id_mascota) REFERENCES Mascota(id_mascota)
);

-- =============================================
-- 10. TABLA HOSPITALIZACION
-- =============================================
CREATE TABLE Hospitalizacion (
    id_hosp INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_alta DATE NULL,
    motivo TEXT NOT NULL,
    tratamiento TEXT,
    estado ENUM('Activo', 'Dado de Alta') DEFAULT 'Activo',
    FOREIGN KEY (id_mascota) REFERENCES Mascota(id_mascota),
    FOREIGN KEY (id_veterinario) REFERENCES Veterinario(id_veterinario)
);

-- =============================================
-- 11. TABLA MOVIMIENTO INVENTARIO 
-- =============================================
CREATE TABLE MovimientoInventario (
    id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
    id_producto INT NOT NULL,
    tipo ENUM('entrada', 'salida_venta', 'salida_defectuoso', 'ajuste') NOT NULL,
    cantidad INT NOT NULL,
    motivo TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_producto) REFERENCES Producto(id_producto),
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario)
);

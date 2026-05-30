<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloInventario();

$nombre       = trim($_POST['nombre'] ?? '');
$descripcion  = trim($_POST['descripcion'] ?? '');
$precio       = floatval($_POST['precio'] ?? 0);
$stock_actual = intval($_POST['stock_actual'] ?? 0);

// Validaciones
if (empty($nombre)) {
    $_SESSION['error'] = "El nombre del producto es obligatorio";
    header("Location: ../modulos/productos.php");
    exit;
}
if ($precio <= 0) {
    $_SESSION['error'] = "El precio debe ser mayor a 0";
    header("Location: ../modulos/productos.php");
    exit;
}
if ($stock_actual < 0) {
    $_SESSION['error'] = "El stock no puede ser negativo";
    header("Location: ../modulos/productos.php");
    exit;
}

// INSERT sin activo ni fecha_creacion (la BD los pone automáticos)
$sql  = "INSERT INTO Producto (nombre, descripcion, precio, stock_actual) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssdi", $nombre, $descripcion, $precio, $stock_actual);

if ($stmt->execute()) {
    $_SESSION['mensaje'] = "✅ Producto registrado exitosamente";
} else {
    $_SESSION['error'] = "Error al registrar producto: " . $stmt->error;
}

$stmt->close();
$conn->close();
header("Location: ../modulos/productos.php");
exit;

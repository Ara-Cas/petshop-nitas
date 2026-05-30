<?php
require_once '../config/database.php';

$id_producto  = $_POST['id_producto'];
$nombre       = $_POST['nombre'];
$descripcion  = $_POST['descripcion'];
$precio       = $_POST['precio'];
$stock_actual = $_POST['stock_actual'];

$sql  = "UPDATE Producto SET nombre = ?, descripcion = ?, precio = ?, stock_actual = ? WHERE id_producto = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssdii", $nombre, $descripcion, $precio, $stock_actual, $id_producto);

if ($stmt->execute()) {
    header("Location: ../modulos/productos.php?mensaje=Producto actualizado exitosamente");
} else {
    header("Location: ../modulos/productos.php?error=Error al actualizar producto");
}

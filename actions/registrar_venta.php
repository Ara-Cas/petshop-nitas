<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
puedeVender();

// Permitir cliente NULL para venta anónima
$id_cliente    = ! empty($_POST['id_cliente']) ? $_POST['id_cliente'] : null;
$productos_ids = $_POST['productos_id'];
$cantidades    = $_POST['cantidades'];
$total         = $_POST['total'];

$conn->begin_transaction();

try {
    // Insertar venta con fecha actual automática
    $sql  = "INSERT INTO Venta (id_cliente, fecha, total) VALUES (?, CURDATE(), ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("id", $id_cliente, $total);
    $stmt->execute();
    $id_venta = $conn->insert_id;

    for ($i = 0; $i < count($productos_ids); $i++) {
        $id_producto = $productos_ids[$i];
        $cantidad    = $cantidades[$i];

        // Obtener precio y validar stock
        $sql  = "SELECT precio, stock_actual FROM Producto WHERE id_producto = ? FOR UPDATE";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result   = $stmt->get_result();
        $producto = $result->fetch_assoc();

        if ($producto['stock_actual'] < $cantidad) {
            throw new Exception("Stock insuficiente para producto ID: " . $id_producto);
        }

        $precio   = $producto['precio'];
        $subtotal = $precio * $cantidad;

        // Insertar detalle de venta
        $sql  = "INSERT INTO DetalleVenta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiidd", $id_venta, $id_producto, $cantidad, $precio, $subtotal);
        $stmt->execute();

        // Actualizar stock
        $nuevo_stock = $producto['stock_actual'] - $cantidad;
        $sql         = "UPDATE Producto SET stock_actual = ?, ultima_actualizacion = NOW() WHERE id_producto = ?";
        $stmt        = $conn->prepare($sql);
        $stmt->bind_param("ii", $nuevo_stock, $id_producto);
        $stmt->execute();

        // Registrar movimiento de inventario
        $sql  = "INSERT INTO MovimientoInventario (id_producto, tipo, cantidad, motivo, id_usuario, fecha) VALUES (?, 'salida_venta', ?, CONCAT('Venta #', ?), ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiii", $id_producto, $cantidad, $id_venta, $_SESSION['usuario_id']);
        $stmt->execute();
    }

    $conn->commit();
    header("Location: ../modulos/ventas.php?mensaje=Venta registrada exitosamente&id_venta=" . $id_venta);

} catch (Exception $e) {
    $conn->rollback();
    header("Location: ../modulos/ventas.php?error=" . urlencode($e->getMessage()));
}

$conn->close();

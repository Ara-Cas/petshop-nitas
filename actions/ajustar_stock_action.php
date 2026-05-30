<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloInventario();

$id_producto = $_POST['id_producto'];
$tipo        = $_POST['tipo'];
$cantidad    = $_POST['cantidad'];
$motivo      = $_POST['motivo'];

$conn->begin_transaction();

try {
    $sql  = "SELECT stock_actual FROM Producto WHERE id_producto = ? FOR UPDATE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_producto);
    $stmt->execute();
    $result   = $stmt->get_result();
    $producto = $result->fetch_assoc();

    $nuevo_stock = $producto['stock_actual'];

    if ($tipo == 'entrada') {
        $nuevo_stock += $cantidad;
    } else {
        if ($producto['stock_actual'] < $cantidad) {
            throw new Exception("No hay suficiente stock para realizar esta operación");
        }
        $nuevo_stock -= $cantidad;
    }

    $sql  = "UPDATE Producto SET stock_actual = ?, ultima_actualizacion = NOW() WHERE id_producto = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $nuevo_stock, $id_producto);
    $stmt->execute();

    $sql   = "INSERT INTO MovimientoInventario (id_producto, tipo, cantidad, motivo, id_usuario) VALUES (?, ?, ?, ?, ?)";
    $stmt  = $conn->prepare($sql);
    $stmt->bind_param("isisi", $id_producto, $tipo, $cantidad, $motivo, $_SESSION['usuario_id']);
    $stmt->execute();

    $conn->commit();
    header("Location: ../modulos/ajustar_stock.php?mensaje=Movimiento registrado exitosamente");

} catch (Exception $e) {
    $conn->rollback();
    header("Location: ../modulos/ajustar_stock.php?error=" . urlencode($e->getMessage()));
}

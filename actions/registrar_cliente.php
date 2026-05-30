<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloRecepcionista();

$nombre    = trim($_POST['nombre'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$correo    = trim($_POST['correo'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');

// Validaciones
$errores = [];
if (empty($nombre)) {
    $errores[] = "El nombre es obligatorio";
}
if (! empty($telefono) && ! preg_match('/^[0-9]{10}$/', $telefono)) {
    $errores[] = "El teléfono debe tener 10 dígitos";
}
if (! empty($correo) && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El correo electrónico no es válido";
}

if (! empty($errores)) {
    $_SESSION['error'] = implode(", ", $errores);
    header("Location: ../modulos/clientes.php");
    exit;
}

// INSERT sin fecha_registro ni activo (la BD los pone automáticos)
$sql  = "INSERT INTO Cliente (nombre, telefono, correo, direccion) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $nombre, $telefono, $correo, $direccion);

if ($stmt->execute()) {
    $_SESSION['mensaje'] = "✅ Cliente registrado exitosamente";
} else {
    $_SESSION['error'] = "Error al registrar cliente: " . $stmt->error;
}

$stmt->close();
$conn->close();
header("Location: ../modulos/clientes.php");
exit;

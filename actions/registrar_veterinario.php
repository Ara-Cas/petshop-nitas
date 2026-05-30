<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloAdmin();

$nombre       = trim($_POST['nombre'] ?? '');
$especialidad = trim($_POST['especialidad'] ?? '');
$telefono     = trim($_POST['telefono'] ?? '');
$correo       = trim($_POST['correo'] ?? '');

if (empty($nombre)) {
    $_SESSION['error'] = "El nombre es obligatorio";
    header("Location: ../modulos/veterinarios.php");
    exit;
}

// INSERT sin activo (la BD lo pone automático en 1)
$sql  = "INSERT INTO Veterinario (nombre, especialidad, telefono, correo) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $nombre, $especialidad, $telefono, $correo);

if ($stmt->execute()) {
    $_SESSION['mensaje'] = "✅ Veterinario registrado exitosamente";
} else {
    $_SESSION['error'] = "Error al registrar veterinario: " . $stmt->error;
}

$stmt->close();
$conn->close();
header("Location: ../modulos/veterinarios.php");
exit;

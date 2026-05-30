<?php
// completar_cita.php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();

// Solo veterinarios y admin pueden completar citas
if (! in_array($_SESSION['rol'], ['admin', 'veterinario'])) {
    header("Location: ../modulos/citas.php?error=No tienes permisos para completar citas");
    exit;
}

$id_cita = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_cita <= 0) {
    header("Location: ../modulos/citas.php?error=ID de cita inválido");
    exit;
}

// Verificar que la cita existe y está confirmada
$check = $conn->prepare("SELECT estado FROM Cita WHERE id_cita = ?");
$check->bind_param("i", $id_cita);
$check->execute();
$cita = $check->get_result()->fetch_assoc();

if (! $cita) {
    header("Location: ../modulos/citas.php?error=Cita no encontrada");
    exit;
}

if ($cita['estado'] != 'Confirmada') {
    header("Location: ../modulos/citas.php?error=Solo se pueden completar citas confirmadas");
    exit;
}

// Actualizar estado a Completada
$update = $conn->prepare("UPDATE Cita SET estado = 'Completada' WHERE id_cita = ?");
$update->bind_param("i", $id_cita);

if ($update->execute()) {
    header("Location: ../modulos/citas.php?mensaje=Cita marcada como completada exitosamente");
} else {
    header("Location: ../modulos/citas.php?error=Error al completar la cita");
}

$update->close();
$check->close();
$conn->close();

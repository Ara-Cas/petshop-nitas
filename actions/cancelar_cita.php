<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloAdmin();

$id_cita = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_cita <= 0) {
    header("Location: ../modulos/citas.php?error=ID de cita inválido");
    exit;
}

// Verificar que la cita existe
$check = $conn->query("SELECT estado FROM Cita WHERE id_cita = $id_cita");
$cita  = $check->fetch_assoc();

if (! $cita) {
    header("Location: ../modulos/citas.php?error=Cita no encontrada");
    exit;
}

if ($cita['estado'] == 'Completada') {
    header("Location: ../modulos/citas.php?error=No se puede cancelar una cita ya completada");
    exit;
}

if ($cita['estado'] == 'Cancelada') {
    header("Location: ../modulos/citas.php?error=La cita ya está cancelada");
    exit;
}

$sql  = "UPDATE Cita SET estado = 'Cancelada' WHERE id_cita = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_cita);

if ($stmt->execute()) {
    header("Location: ../modulos/citas.php?mensaje=Cita cancelada exitosamente");
} else {
    header("Location: ../modulos/citas.php?error=Error al cancelar la cita");
}

<?php
require_once '../config/database.php';

$id_mascota     = $_POST['id_mascota'];
$id_veterinario = $_POST['id_veterinario'];
$fecha_ingreso  = $_POST['fecha_ingreso'];
$motivo         = $_POST['motivo'];
$tratamiento    = $_POST['tratamiento'];

$sql  = "INSERT INTO Hospitalizacion (id_mascota, id_veterinario, fecha_ingreso, motivo, tratamiento, estado) VALUES (?, ?, ?, ?, ?, 'Activo')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iisss", $id_mascota, $id_veterinario, $fecha_ingreso, $motivo, $tratamiento);

if ($stmt->execute()) {
    header("Location: ../modulos/hospitalizacion.php?mensaje=Hospitalización registrada exitosamente");
} else {
    header("Location: ../modulos/hospitalizacion.php?error=Error al registrar hospitalización");
}

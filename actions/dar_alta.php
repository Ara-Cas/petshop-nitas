<?php
require_once '../config/database.php';

$id_hosp    = $_GET['id'];
$fecha_alta = date('Y-m-d');

$sql  = "UPDATE Hospitalizacion SET fecha_alta = ?, estado = 'Dado de Alta' WHERE id_hosp = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $fecha_alta, $id_hosp);

if ($stmt->execute()) {
    header("Location: ../modulos/hospitalizacion.php?mensaje=Paciente dado de alta exitosamente");
} else {
    header("Location: ../modulos/hospitalizacion.php?error=Error al dar de alta");
}

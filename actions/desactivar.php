<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloAdmin();

$tabla = $_GET['tabla'];
$id    = $_GET['id'];

$tablas_permitidas = [
    'Cliente'     => 'id_cliente',
    'Mascota'     => 'id_mascota',
    'Producto'    => 'id_producto',
    'Veterinario' => 'id_veterinario',
];

if (! array_key_exists($tabla, $tablas_permitidas)) {
    die("Tabla no permitida");
}

$id_field = $tablas_permitidas[$tabla];

$sql  = "UPDATE $tabla SET activo = 0 WHERE $id_field = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

$redirect = strtolower($tabla);
if ($redirect == 'cliente') {
    $redirect = 'clientes';
} elseif ($redirect == 'mascota') {
    $redirect = 'mascotas';
} elseif ($redirect == 'producto') {
    $redirect = 'productos';
} else {
    $redirect .= 's';
}

if ($stmt->execute()) {
    header("Location: ../modulos/$redirect.php?mensaje=Registro desactivado");
} else {
    header("Location: ../modulos/$redirect.php?error=Error al desactivar");
}

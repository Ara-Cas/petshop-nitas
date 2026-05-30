<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloRecepcionista();

// ========== VALIDACIÓN DE CAMPOS ==========
$id_mascota = isset($_POST['id_mascota']) ? intval($_POST['id_mascota']) : 0;
$id_cliente = isset($_POST['id_cliente']) ? intval($_POST['id_cliente']) : 0;
$nombre     = trim($_POST['nombre'] ?? '');
$especie    = trim($_POST['especie'] ?? '');
$raza       = trim($_POST['raza'] ?? '');
$edad       = isset($_POST['edad']) ? floatval($_POST['edad']) : 0;
$peso       = isset($_POST['peso']) ? floatval($_POST['peso']) : 0;

// Validaciones básicas
$errores = [];

if ($id_mascota <= 0) {
    $errores[] = "ID de mascota inválido";
}

if ($id_cliente <= 0) {
    $errores[] = "Debe seleccionar un dueño válido";
}

if (empty($nombre)) {
    $errores[] = "El nombre de la mascota es obligatorio";
} elseif (strlen($nombre) > 50) {
    $errores[] = "El nombre no puede exceder los 50 caracteres";
}

if (empty($especie)) {
    $errores[] = "La especie es obligatoria";
}

if ($edad < 0 || $edad > 50) {
    $errores[] = "La edad debe estar entre 0 y 50 años";
}

if ($peso < 0 || $peso > 100) {
    $errores[] = "El peso debe estar entre 0 y 100 kg";
}

// ========== VERIFICAR QUE LA MASCOTA EXISTA ==========
$check_stmt = $conn->prepare("
    SELECT m.id_mascota, m.foto, m.activo, c.id_cliente
    FROM Mascota m
    JOIN Cliente c ON m.id_cliente = c.id_cliente
    WHERE m.id_mascota = ?
");
$check_stmt->bind_param("i", $id_mascota);
$check_stmt->execute();
$mascota_existente = $check_stmt->get_result()->fetch_assoc();
$check_stmt->close();

if (! $mascota_existente) {
    $_SESSION['error'] = "La mascota no existe";
    header("Location: ../modulos/mascotas.php");
    exit;
}

// Verificar que la mascota esté activa
if ($mascota_existente['activo'] == 0 && $_SESSION['rol'] !== 'admin') {
    $_SESSION['error'] = "No puedes editar una mascota desactivada";
    header("Location: ../modulos/mascotas.php");
    exit;
}

// Verificar que el cliente exista y esté activo
if ($id_cliente > 0) {
    $check_cliente = $conn->prepare("SELECT id_cliente FROM Cliente WHERE id_cliente = ? AND activo = 1");
    $check_cliente->bind_param("i", $id_cliente);
    $check_cliente->execute();
    $cliente_existe = $check_cliente->get_result()->num_rows > 0;
    $check_cliente->close();

    if (! $cliente_existe) {
        $errores[] = "El dueño seleccionado no existe o está inactivo";
    }
}

if (! empty($errores)) {
    $_SESSION['error'] = implode(", ", $errores);
    header("Location: ../modulos/mascotas.php");
    exit;
}

// ========== MANEJO DE FOTO ==========
$foto_nombre = null;
$foto_subida = false;

if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $archivo = $_FILES['foto'];

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Error al subir la foto";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    $max_size = 2 * 1024 * 1024;
    if ($archivo['size'] > $max_size) {
        $_SESSION['error'] = "La foto no puede superar los 2MB";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    $finfo     = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);

    $mimess_permitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    if (! in_array($mime_type, $mimess_permitidos)) {
        $_SESSION['error'] = "Formato de imagen no permitido";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    $extension = 'jpg';
    if ($mime_type == 'image/jpeg' || $mime_type == 'image/jpg') {
        $extension = 'jpg';
    } elseif ($mime_type == 'image/png') {
        $extension = 'png';
    } elseif ($mime_type == 'image/webp') {
        $extension = 'webp';
    }

    $foto_nombre  = 'mascota_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $ruta_destino = '../uploads/mascotas/' . $foto_nombre;

    if (! is_dir('../uploads/mascotas')) {
        mkdir('../uploads/mascotas', 0755, true);
    }

    move_uploaded_file($archivo['tmp_name'], $ruta_destino);
    $foto_subida = true;
}

// ========== ACTUALIZAR EN BASE DE DATOS ==========
$conn->begin_transaction();

try {
    if ($foto_subida) {
        $sql  = "UPDATE Mascota SET nombre=?, especie=?, raza=?, edad=?, peso=?, id_cliente=?, foto=? WHERE id_mascota=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssddssi", $nombre, $especie, $raza, $edad, $peso, $id_cliente, $foto_nombre, $id_mascota);
    } else {
        $sql  = "UPDATE Mascota SET nombre=?, especie=?, raza=?, edad=?, peso=?, id_cliente=? WHERE id_mascota=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssddsi", $nombre, $especie, $raza, $edad, $peso, $id_cliente, $id_mascota);
    }

    if (! $stmt->execute()) {
        throw new Exception("Error al actualizar mascota: " . $stmt->error);
    }

    if ($foto_subida && ! empty($mascota_existente['foto'])) {
        $foto_anterior = '../uploads/mascotas/' . $mascota_existente['foto'];
        if (file_exists($foto_anterior)) {
            unlink($foto_anterior);
        }
    }

    $conn->commit();
    $_SESSION['mensaje'] = "✅ Mascota actualizada exitosamente";
    header("Location: ../modulos/mascotas.php?mensaje=Mascota actualizada exitosamente");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    if ($foto_subida && file_exists($ruta_destino)) {
        unlink($ruta_destino);
    }
    $_SESSION['error'] = $e->getMessage();
    header("Location: ../modulos/mascotas.php?error=" . urlencode($e->getMessage()));
    exit;
}

$stmt->close();
$conn->close();

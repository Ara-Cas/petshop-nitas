<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloRecepcionista(); // Solo admin y recepcionista pueden registrar mascotas

// ========== VALIDACIÓN DE CAMPOS OBLIGATORIOS ==========
$id_cliente = isset($_POST['id_cliente']) ? intval($_POST['id_cliente']) : 0;
$nombre     = trim($_POST['nombre'] ?? '');
$especie    = trim($_POST['especie'] ?? '');
$raza       = trim($_POST['raza'] ?? '');
$edad       = isset($_POST['edad']) ? floatval($_POST['edad']) : 0;
$peso       = isset($_POST['peso']) ? floatval($_POST['peso']) : 0;

// Validaciones básicas
$errores = [];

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

// ========== MANEJO DE FOTO CON VALIDACIÓN MEJORADA ==========
$foto_nombre = null;

if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $archivo = $_FILES['foto'];

    // Verificar si hubo error en la subida
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $errores_upload = [
            UPLOAD_ERR_INI_SIZE   => "El archivo excede el tamaño máximo permitido por el servidor",
            UPLOAD_ERR_FORM_SIZE  => "El archivo excede el tamaño máximo permitido por el formulario",
            UPLOAD_ERR_PARTIAL    => "El archivo se subió parcialmente",
            UPLOAD_ERR_NO_FILE    => "No se seleccionó ningún archivo",
            UPLOAD_ERR_NO_TMP_DIR => "Falta la carpeta temporal",
            UPLOAD_ERR_CANT_WRITE => "Error al escribir el archivo en el disco",
            UPLOAD_ERR_EXTENSION  => "Extensión de archivo no permitida",
        ];
        $error_msg         = $errores_upload[$archivo['error']] ?? "Error desconocido en la subida";
        $_SESSION['error'] = "Error al subir la foto: " . $error_msg;
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    // 1. Verificar tamaño máximo (2MB)
    $max_size = 2 * 1024 * 1024;
    if ($archivo['size'] > $max_size) {
        $_SESSION['error'] = "La foto no puede superar los 2MB";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    // 2. Verificar tipo MIME real
    $finfo     = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);

    $mimess_permitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];

    if (! in_array($mime_type, $mimess_permitidos)) {
        $_SESSION['error'] = "Formato de imagen no permitido. Use JPG, PNG o WEBP.";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    // 3. Verificar que realmente sea una imagen
    $image_info = getimagesize($archivo['tmp_name']);
    if ($image_info === false) {
        $_SESSION['error'] = "El archivo no es una imagen válida";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    // 4. Verificar dimensiones máximas
    if ($image_info[0] > 2000 || $image_info[1] > 2000) {
        $_SESSION['error'] = "La imagen no puede superar los 2000x2000 píxeles";
        header("Location: ../modulos/mascotas.php");
        exit;
    }

    // 5. Generar nombre seguro
    $extension = match ($mime_type) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg'
    };

    $foto_nombre  = 'mascota_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $ruta_destino = '../uploads/mascotas/' . $foto_nombre;

    // Crear directorio si no existe
    if (! is_dir('../uploads/mascotas')) {
        mkdir('../uploads/mascotas', 0755, true);
    }

    // Optimizar imagen
    $optimizar = true;
    if ($optimizar) {
        $max_width  = 800;
        $max_height = 800;

        list($width, $height) = $image_info;

        if ($width > $max_width || $height > $max_height) {
            $ratio      = min($max_width / $width, $max_height / $height);
            $new_width  = round($width * $ratio);
            $new_height = round($height * $ratio);

            switch ($mime_type) {
                case 'image/jpeg':
                    $src = imagecreatefromjpeg($archivo['tmp_name']);
                    $dst = imagecreatetruecolor($new_width, $new_height);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    imagejpeg($dst, $ruta_destino, 85);
                    imagedestroy($src);
                    imagedestroy($dst);
                    break;
                case 'image/png':
                    $src = imagecreatefrompng($archivo['tmp_name']);
                    $dst = imagecreatetruecolor($new_width, $new_height);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    imagepng($dst, $ruta_destino, 8);
                    imagedestroy($src);
                    imagedestroy($dst);
                    break;
                case 'image/webp':
                    $src = imagecreatefromwebp($archivo['tmp_name']);
                    $dst = imagecreatetruecolor($new_width, $new_height);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    imagewebp($dst, $ruta_destino, 85);
                    imagedestroy($src);
                    imagedestroy($dst);
                    break;
                default:
                    move_uploaded_file($archivo['tmp_name'], $ruta_destino);
            }
        } else {
            move_uploaded_file($archivo['tmp_name'], $ruta_destino);
        }
    } else {
        move_uploaded_file($archivo['tmp_name'], $ruta_destino);
    }

    if (! file_exists($ruta_destino)) {
        $_SESSION['error'] = "Error al guardar la imagen";
        header("Location: ../modulos/mascotas.php");
        exit;
    }
}

// ========== REGISTRAR EN BASE DE DATOS ==========
// ========== REGISTRAR EN BASE DE DATOS ==========
$conn->begin_transaction();

try {
    if ($foto_nombre) {
        // Sin activo ni fecha_registro (la BD los pone automáticos)
        $sql = "INSERT INTO Mascota (id_cliente, nombre, especie, raza, edad, peso, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssdds", $id_cliente, $nombre, $especie, $raza, $edad, $peso, $foto_nombre);
    } else {
        $sql = "INSERT INTO Mascota (id_cliente, nombre, especie, raza, edad, peso)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssdd", $id_cliente, $nombre, $especie, $raza, $edad, $peso);
    }
    // ... resto igual

    // ========== REGISTRAR EN LOG DE AUDITORÍA ==========
    $log_stmt = $conn->prepare("
        INSERT INTO Auditoria (usuario_id, accion, tabla_afectada, registro_id, ip_address, fecha)
        VALUES (?, 'INSERT', 'Mascota', ?, ?, NOW())
    ");
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $log_stmt->bind_param("iis", $_SESSION['usuario_id'], $id_mascota, $ip);
    $log_stmt->execute();
    $log_stmt->close();

    $conn->commit();

    $_SESSION['mensaje'] = "✅ Mascota registrada exitosamente";
    header("Location: ../modulos/mascotas.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();

    if ($foto_nombre && file_exists($ruta_destino)) {
        unlink($ruta_destino);
    }

    $_SESSION['error'] = $e->getMessage();
    header("Location: ../modulos/mascotas.php");
    exit;
}

$stmt->close();
$conn->close();

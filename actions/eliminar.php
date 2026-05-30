<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloAdmin();

// Verificar parámetros
if (! isset($_GET['tabla']) || ! isset($_GET['id'])) {
    header("Location: ../modulos/dashboard.php?error=Parámetros inválidos");
    exit;
}

$tabla = $_GET['tabla'];
$id    = intval($_GET['id']);

// === TABLAS CONFIGURADAS PARA ELIMINACIÓN LÓGICA ===
$tablas_config = [
    'Cliente'     => [
        'id_field'     => 'id_cliente',
        'redirect'     => 'clientes.php',
        'tiene_activo' => true,        // Tiene campo 'activo'
        'dependencias' => ['Mascota'], // Verificar antes de desactivar
    ],
    'Mascota'     => [
        'id_field'     => 'id_mascota',
        'redirect'     => 'mascotas.php',
        'tiene_activo' => true,
        'dependencias' => ['Cita', 'Consulta', 'Hospitalizacion'],
    ],
    'Producto'    => [
        'id_field'     => 'id_producto',
        'redirect'     => 'productos.php',
        'tiene_activo' => true, // IMPORTANTE: Agrega columna 'activo' a Producto
        'dependencias' => ['DetalleVenta', 'MovimientoInventario'],
    ],
    'Veterinario' => [
        'id_field'     => 'id_veterinario',
        'redirect'     => 'veterinarios.php',
        'tiene_activo' => true,
        'dependencias' => ['Cita', 'Consulta', 'Hospitalizacion'],
    ],
    'Cita'        => [
        'id_field'     => 'id_cita',
        'redirect'     => 'citas.php',
        'tiene_activo' => false,
        'dependencias' => ['Consulta'],
    ],
    'Usuario'     => [
        'id_field'     => 'id_usuario',
        'redirect'     => 'usuarios.php',
        'tiene_activo' => true,
        'dependencias' => [], // No permitir eliminar el propio usuario
    ],
];

// Verificar que la tabla existe en la configuración
if (! array_key_exists($tabla, $tablas_config)) {
    header("Location: ../modulos/dashboard.php?error=Tabla no permitida");
    exit;
}

$config       = $tablas_config[$tabla];
$id_field     = $config['id_field'];
$redirect     = $config['redirect'];
$tiene_activo = $config['tiene_activo'];

// === VALIDACIONES ESPECIALES ===
$error = "";

// Caso especial: No permitir eliminar el propio usuario
if ($tabla == 'Usuario' && $id == $_SESSION['usuario_id']) {
    $error = "No puedes desactivar tu propia cuenta de usuario";
}

// Verificar dependencias (registros relacionados activos)
if (empty($error) && ! empty($config['dependencias'])) {
    foreach ($config['dependencias'] as $tabla_dependiente) {
        // Determinar el campo de relación
        $campo_relacion = '';
        switch ($tabla_dependiente) {
            case 'Mascota':
                $campo_relacion = 'id_cliente';
                break;
            case 'Cita':
            case 'Consulta':
            case 'Hospitalizacion':
                $campo_relacion = ($tabla == 'Mascota') ? 'id_mascota' : 'id_veterinario';
                break;
            case 'DetalleVenta':
                $campo_relacion = 'id_producto';
                break;
            case 'MovimientoInventario':
                $campo_relacion = 'id_producto';
                break;
            default:
                $campo_relacion = 'id_' . strtolower($tabla);
        }

        // Verificar si existen registros activos relacionados
        $check     = $conn->query("SELECT COUNT(*) as total FROM $tabla_dependiente WHERE $campo_relacion = $id");
        $resultado = $check->fetch_assoc();

        if ($resultado && $resultado['total'] > 0) {
            $error = "No se puede desactivar este registro porque tiene $resultado[total] registro(s) relacionado(s) en $tabla_dependiente. Primero debe desactivar o transferir esos registros.";
            break;
        }
    }
}

// Si hay error, redirigir
if (! empty($error)) {
    header("Location: ../modulos/$redirect?error=" . urlencode($error));
    exit;
}

// === REALIZAR LA DESACTIVACIÓN (eliminación lógica) ===
$conn->begin_transaction();

try {
    if ($tiene_activo) {
        // Eliminación lógica - solo marcar como inactivo
        $sql  = "UPDATE $tabla SET activo = 0 WHERE $id_field = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if (! $stmt->execute()) {
            throw new Exception("Error al desactivar: " . $stmt->error);
        }

        if ($stmt->affected_rows == 0) {
            throw new Exception("El registro no existe o ya está desactivado");
        }

        $mensaje = "Registro desactivado exitosamente";

    } else {
        // Para tablas sin campo 'activo' (usar DELETE con precaución)
        $sql  = "DELETE FROM $tabla WHERE $id_field = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if (! $stmt->execute()) {
            throw new Exception("Error al eliminar: " . $stmt->error);
        }

        if ($stmt->affected_rows == 0) {
            throw new Exception("El registro no existe");
        }

        $mensaje = "Registro eliminado exitosamente";
    }

    $conn->commit();
    header("Location: ../modulos/$redirect?mensaje=" . urlencode($mensaje));

} catch (Exception $e) {
    $conn->rollback();
    header("Location: ../modulos/$redirect?error=" . urlencode($e->getMessage()));
}

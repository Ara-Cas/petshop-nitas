
<?php
    /**
 * API para obtener datos de una mascota específica
 * Usado principalmente por el modal de edición en mascotas.php
 */

    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    // Establecer cabecera JSON
    header('Content-Type: application/json');

    // Verificar autenticación
    verificarSesion();

    // Verificar que se proporcionó ID
    if (! isset($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'error'   => 'ID de mascota no proporcionado',
    ]);
    exit;
    }

    $id_mascota = intval($_GET['id']);

    // ========== CORREGIDO: Verificar que el usuario tenga permiso para ver esta mascota ==========
    $rol            = $_SESSION['rol'];
    $usuario_id     = $_SESSION['usuario_id'];
    $id_veterinario = $_SESSION['id_veterinario'] ?? null;

    // Construir consulta según el rol
    if ($rol === 'admin') {
    // Admin puede ver todas las mascotas
    $stmt = $conn->prepare("
        SELECT m.id_mascota, m.nombre, m.especie, m.raza, m.edad, m.peso, m.id_cliente, m.foto, m.activo,
               c.nombre as dueno_nombre, c.telefono, c.correo
        FROM Mascota m
        JOIN Cliente c ON m.id_cliente = c.id_cliente
        WHERE m.id_mascota = ?
    ");
    $stmt->bind_param("i", $id_mascota);

    } elseif ($rol === 'veterinario') {
    // Veterinario solo puede ver mascotas que ha atendido (con consultas o citas)
    $stmt = $conn->prepare("
        SELECT DISTINCT m.id_mascota, m.nombre, m.especie, m.raza, m.edad, m.peso, m.id_cliente, m.foto, m.activo,
               c.nombre as dueno_nombre, c.telefono, c.correo
        FROM Mascota m
        JOIN Cliente c ON m.id_cliente = c.id_cliente
        LEFT JOIN Consulta con ON con.id_mascota = m.id_mascota
        LEFT JOIN Cita cit ON cit.id_mascota = m.id_mascota
        WHERE m.id_mascota = ?
        AND (con.id_veterinario = ? OR cit.id_veterinario = ? OR m.id_mascota IN (
            SELECT id_mascota FROM Cita WHERE id_veterinario = ?
        ))
    ");
    $stmt->bind_param("iiii", $id_mascota, $id_veterinario, $id_veterinario, $id_veterinario);

    } elseif ($rol === 'recepcionista') {
    // Recepcionista puede ver todas las mascotas activas
    $stmt = $conn->prepare("
        SELECT m.id_mascota, m.nombre, m.especie, m.raza, m.edad, m.peso, m.id_cliente, m.foto, m.activo,
               c.nombre as dueno_nombre, c.telefono, c.correo
        FROM Mascota m
        JOIN Cliente c ON m.id_cliente = c.id_cliente
        WHERE m.id_mascota = ? AND m.activo = 1
    ");
    $stmt->bind_param("i", $id_mascota);

    } elseif ($rol === 'inventario') {
    // Encargado de inventario NO debería ver mascotas (solo productos)
    echo json_encode([
        'success' => false,
        'error'   => 'No tienes permiso para acceder a los datos de mascotas',
    ]);
    exit;

    } else {
    echo json_encode([
        'success' => false,
        'error'   => 'Rol de usuario no válido',
    ]);
    exit;
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($mascota = $result->fetch_assoc()) {
    // Verificar si la mascota está activa
    if ($mascota['activo'] == 0 && $rol !== 'admin') {
        echo json_encode([
            'success' => false,
            'error'   => 'Esta mascota está desactivada',
        ]);
        $stmt->close();
        exit;
    }

    // Construir respuesta
    $response = [
        'success'        => true,
        'id_mascota'     => $mascota['id_mascota'],
        'nombre'         => $mascota['nombre'],
        'especie'        => $mascota['especie'],
        'raza'           => $mascota['raza'] ?? '',
        'edad'           => $mascota['edad'] ?? '',
        'peso'           => $mascota['peso'] ?? '',
        'id_cliente'     => $mascota['id_cliente'],
        'foto'           => $mascota['foto'],
        'dueno_nombre'   => $mascota['dueno_nombre'],
        'telefono_dueno' => $mascota['telefono'] ?? '',
        'correo_dueno'   => $mascota['correo'] ?? '',
    ];

    echo json_encode($response);

    } else {
    echo json_encode([
        'success' => false,
        'error'   => 'Mascota no encontrada o no tienes permiso para verla',
    ]);
    }

    $stmt->close();
$conn->close();
?>
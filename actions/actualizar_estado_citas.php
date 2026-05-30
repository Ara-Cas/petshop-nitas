<?php
/**
 * Script para actualizar automáticamente el estado de las citas
 *
 * Este script puede ejecutarse de dos formas:
 * 1. Automáticamente mediante CRON (recomendado: cada hora)
 * 2. Manualmente desde el panel de administración
 * 3. Con parámetro ?completar_id=ID para completar una cita específica
 */

if (isset($_GET['completar_id']) && is_numeric($_GET['completar_id'])) {
    $id_cita = intval($_GET['completar_id']);

    $es_cli_local = php_sapi_name() === 'cli';

    if (! $es_cli_local) {
        session_start();
        require_once '../config/database.php';
        require_once '../includes/auth.php';
        verificarSesion();

        if (! in_array($_SESSION['rol'], ['admin', 'veterinario'])) {
            header("Location: ../modulos/citas.php?error=No tienes permisos");
            exit;
        }
    } else {
        require_once '../config/database.php';
    }

    $check = $conn->prepare("SELECT estado FROM Cita WHERE id_cita = ?");
    $check->bind_param("i", $id_cita);
    $check->execute();
    $result = $check->get_result();
    $cita   = $result->fetch_assoc();
    $check->close();

    if (! $cita) {
        header("Location: ../modulos/citas.php?error=Cita no encontrada");
        exit;
    }

    if ($cita['estado'] != 'Confirmada') {
        header("Location: ../modulos/citas.php?error=Solo se pueden completar citas confirmadas");
        exit;
    }

    $update = $conn->prepare("UPDATE Cita SET estado = 'Completada' WHERE id_cita = ?");
    $update->bind_param("i", $id_cita);

    if ($update->execute()) {
        header("Location: ../modulos/citas.php?mensaje=Cita #$id_cita completada exitosamente");
    } else {
        header("Location: ../modulos/citas.php?error=Error al completar la cita");
    }

    $update->close();
    $conn->close();
    exit;
}

// ========== AGREGADO: Autenticación para ejecución manual ==========
$es_cli  = php_sapi_name() === 'cli';
$es_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

if (! $es_cli) {
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();

    if (! in_array($_SESSION['rol'], ['admin', 'veterinario'])) {
        if ($es_ajax) {
            echo json_encode(['success' => false, 'message' => 'No tienes permisos para ejecutar esta acción']);
        } else {
            $_SESSION['error'] = 'No tienes permisos para ejecutar esta acción';
            header("Location: ../modulos/citas.php");
        }
        exit;
    }
} else {
    require_once '../config/database.php';
}

// Configuración del script
$tiempo_limite      = 3600;
$citas_actualizadas = 0;
$errores            = [];

try {
    $conn->begin_transaction();

    $select_stmt = $conn->prepare("
        SELECT id_cita, id_mascota, id_veterinario, fecha, hora
        FROM Cita
        WHERE estado = 'Confirmada'
        AND CONCAT(fecha, ' ', hora) < DATE_SUB(NOW(), INTERVAL ? HOUR)
    ");
    $horas = 1;
    $select_stmt->bind_param("i", $horas);
    $select_stmt->execute();
    $citas_a_actualizar = $select_stmt->get_result();
    $citas_ids          = [];

    while ($cita = $citas_a_actualizar->fetch_assoc()) {
        $citas_ids[] = $cita['id_cita'];
    }
    $select_stmt->close();

    $total_a_actualizar = count($citas_ids);

    if ($total_a_actualizar > 0) {
        $update_stmt = $conn->prepare("
            UPDATE Cita
            SET estado = 'Completada'
            WHERE estado = 'Confirmada'
            AND CONCAT(fecha, ' ', hora) < DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $update_stmt->execute();
        $citas_actualizadas = $update_stmt->affected_rows;
        $update_stmt->close();

        if ($citas_actualizadas > 0 && ! $es_cli) {
            $log_stmt = $conn->prepare("
                INSERT INTO Auditoria (usuario_id, accion, tabla_afectada, registros_afectados, ip_address, fecha)
                VALUES (?, 'actualizacion_automatica', 'Cita', ?, ?, NOW())
            ");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $log_stmt->bind_param("iis", $_SESSION['usuario_id'], $citas_actualizadas, $ip);
            $log_stmt->execute();
            $log_stmt->close();
        }
    }

    $conn->commit();

    $mensaje = "✅ Se actualizaron $citas_actualizadas cita(s) a estado 'Completada'";
    if ($total_a_actualizar > 0 && $citas_actualizadas == 0) {
        $mensaje = "⚠️ Se encontraron $total_a_actualizar cita(s) para actualizar, pero no se pudo completar la operación";
    } elseif ($total_a_actualizar == 0) {
        $mensaje = "ℹ️ No hay citas pendientes de actualizar";
    }

    if ($es_cli) {
        echo date('Y-m-d H:i:s') . " - " . $mensaje . "\n";
        if ($citas_actualizadas > 0) {
            echo "IDs de citas actualizadas: " . implode(', ', $citas_ids) . "\n";
        }
        exit(0);

    } elseif ($es_ajax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success'           => true,
            'actualizadas'      => $citas_actualizadas,
            'total_encontradas' => $total_a_actualizar,
            'ids'               => $citas_ids,
            'message'           => $mensaje,
        ]);
        exit;

    } else {
        $_SESSION['mensaje'] = $mensaje;
        header("Location: ../modulos/citas.php");
        exit;
    }

} catch (Exception $e) {
    $conn->rollback();

    $error_msg = "❌ Error: " . $e->getMessage();

    if ($es_cli) {
        echo date('Y-m-d H:i:s') . " - " . $error_msg . "\n";
        exit(1);
    } elseif ($es_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $error_msg]);
        exit;
    } else {
        $_SESSION['error'] = $error_msg;
        header("Location: ../modulos/citas.php");
        exit;
    }
}

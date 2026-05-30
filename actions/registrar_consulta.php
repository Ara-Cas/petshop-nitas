<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

verificarSesion();
soloVeterinario();

$tipo_consulta  = $_POST['tipo_consulta'] ?? '';
$diagnostico    = trim($_POST['diagnostico'] ?? '');
$tratamiento    = trim($_POST['tratamiento'] ?? '');
$observaciones  = trim($_POST['observaciones'] ?? '');
$id_veterinario = intval($_POST['id_veterinario'] ?? 0);
$fecha          = $_POST['fecha'] ?? date('Y-m-d');

if (empty($tipo_consulta)) {
    header("Location: ../modulos/consultas.php?error=" . urlencode("Debe seleccionar el tipo de consulta"));
    exit;
}

if (empty($diagnostico) || empty($tratamiento) || $id_veterinario <= 0) {
    header("Location: ../modulos/consultas.php?error=" . urlencode("Diagnostico, tratamiento y veterinario son obligatorios"));
    exit;
}

$conn->begin_transaction();

try {
    $id_mascota = null;
    $id_cita    = null;

    // Se unifica la asignación usando los valores recibidos en MAYÚSCULAS
    $tipo_guardar = ($tipo_consulta === 'CITA') ? 'PROGRAMADA' : 'EMERGENCIA';

    if ($tipo_consulta === 'CITA') {

        // ===== CONSULTA PROGRAMADA =====
        $id_cita = intval($_POST['id_cita'] ?? 0);

        if ($id_cita <= 0) {
            throw new Exception("Debe seleccionar una cita");
        }

        // Obtener datos de la cita
        $sql = "
            SELECT
                id_mascota,
                id_veterinario,
                fecha,
                hora,
                estado
            FROM Cita
            WHERE id_cita = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();

        $result    = $stmt->get_result();
        $cita_data = $result->fetch_assoc();

        $stmt->close();

        if (! $cita_data) {
            throw new Exception("Cita no encontrada");
        }

        if ($cita_data['estado'] == 'Cancelada') {
            throw new Exception("No se puede registrar consulta porque la cita esta cancelada");
        }

        // Verificar que la cita ya tenga al menos 1 hora de haber pasado
        $fecha_hora_cita    = strtotime($cita_data['fecha'] . ' ' . $cita_data['hora']);
        $ahora              = time();
        $diferencia_minutos = round(($ahora - $fecha_hora_cita) / 60);

        if ($diferencia_minutos < 60) {
            $minutos_faltan = 60 - $diferencia_minutos;
            throw new Exception("No se puede registrar consulta. Deben pasar al menos 60 minutos despues de la hora programada de la cita. Faltan $minutos_faltan minutos.");
        }

        $id_mascota = intval($cita_data['id_mascota']);

        // Para cita programada, el veterinario queda como el asignado en la cita
        if (! empty($cita_data['id_veterinario'])) {
            $id_veterinario = intval($cita_data['id_veterinario']);
        }

        // Actualizar estado de la cita a Completada
        $sql  = "UPDATE Cita SET estado = 'Completada' WHERE id_cita = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $stmt->close();

    } else {

        // ===== EMERGENCIA / SIN CITA =====
        $paciente_tipo = $_POST['paciente_tipo'] ?? 'existente';

        if ($paciente_tipo == 'existente') {

            $id_mascota = intval($_POST['id_mascota_emergencia'] ?? 0);

            if ($id_mascota <= 0) {
                throw new Exception("Debe seleccionar una mascota");
            }

        } else {

            $nueva_mascota_nombre  = trim($_POST['nueva_mascota_nombre'] ?? '');
            $nueva_mascota_especie = trim($_POST['nueva_mascota_especie'] ?? '');
            $nuevo_dueno_nombre    = trim($_POST['nuevo_dueno_nombre'] ?? '');
            $nuevo_dueno_telefono  = trim($_POST['nuevo_dueno_telefono'] ?? '');

            if (
                empty($nueva_mascota_nombre) ||
                empty($nueva_mascota_especie) ||
                empty($nuevo_dueno_nombre) ||
                empty($nuevo_dueno_telefono)
            ) {
                throw new Exception("Complete todos los campos del nuevo paciente");
            }

            if (! preg_match('/^[0-9]{10}$/', $nuevo_dueno_telefono)) {
                throw new Exception("El telefono debe tener 10 digitos");
            }

            // Crear cliente
            $sql = "
                INSERT INTO Cliente
                (nombre, telefono, correo, direccion, activo)
                VALUES (?, ?, 'pendiente@temp.com', 'Pendiente', 1)
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $nuevo_dueno_nombre, $nuevo_dueno_telefono);
            $stmt->execute();

            $id_cliente = $conn->insert_id;

            $stmt->close();

            // Crear mascota
            $sql = "
                INSERT INTO Mascota
                (id_cliente, nombre, especie, raza, edad, peso, activo)
                VALUES (?, ?, ?, 'No especificada', 0, 0, 1)
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $id_cliente, $nueva_mascota_nombre, $nueva_mascota_especie);
            $stmt->execute();

            $id_mascota = $conn->insert_id;

            $stmt->close();
        }

        // Crear cita de emergencia para control interno
        // Aunque se cree una cita, la consulta se guarda como EMERGENCIA.
        $sql = "
            INSERT INTO Cita
            (id_mascota, id_veterinario, fecha, hora, motivo, estado)
            VALUES (?, ?, ?, CURTIME(), 'EMERGENCIA', 'Completada')
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $id_mascota, $id_veterinario, $fecha);
        $stmt->execute();

        $id_cita = $conn->insert_id;

        $stmt->close();
    }

    // Registrar consulta
    $sql = "
        INSERT INTO Consulta
        (
            id_cita,
            id_veterinario,
            id_mascota,
            fecha,
            diagnostico,
            tratamiento,
            observaciones,
            tipo_consulta
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "iiisssss",
        $id_cita,
        $id_veterinario,
        $id_mascota,
        $fecha,
        $diagnostico,
        $tratamiento,
        $observaciones,
        $tipo_guardar
    );

    if (! $stmt->execute()) {
        throw new Exception("Error al registrar consulta: " . $stmt->error);
    }

    $stmt->close();

    $conn->commit();

    header("Location: ../modulos/consultas.php?mensaje=" . urlencode("Consulta registrada exitosamente"));
    exit;

} catch (Exception $e) {

    $conn->rollback();

    header("Location: ../modulos/consultas.php?error=" . urlencode($e->getMessage()));
    exit;
}

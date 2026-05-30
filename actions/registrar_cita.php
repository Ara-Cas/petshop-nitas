<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    puedeGestionarCitas(); // Verifica que tenga permisos (admin, veterinario, recepcionista)

    // Obtener datos del formulario
    $id_mascota     = $_POST['id_mascota'] ?? null;
    $id_veterinario = $_POST['id_veterinario'] ?? null;
    $fecha          = $_POST['fecha'] ?? null;
    $hora           = $_POST['hora'] ?? null;
    $motivo         = $_POST['motivo'] ?? '';

    // Validar que los datos obligatorios no estén vacíos
    if (! $id_mascota || ! $id_veterinario || ! $fecha || ! $hora) {
    $_SESSION['error'] = "Todos los campos obligatorios deben estar completos";
    header("Location: ../modulos/citas.php");
    exit;
    }

    // =============================================
    // VERIFICAR DISPONIBILIDAD DE HORARIO
    // =============================================
    $sql_verificar = "SELECT COUNT(*) as total FROM Cita
                  WHERE id_veterinario = ?
                    AND fecha = ?
                    AND hora = ?
                    AND estado != 'Cancelada'";

    $stmt_verificar = $conn->prepare($sql_verificar);
    $stmt_verificar->bind_param("iss", $id_veterinario, $fecha, $hora);
    $stmt_verificar->execute();
    $result = $stmt_verificar->get_result();
    $existe = $result->fetch_assoc();

    if ($existe['total'] > 0) {
    $_SESSION['error'] = "El veterinario ya tiene una cita programada en ese horario";
    header("Location: ../modulos/citas.php");
    exit;
    }
    $stmt_verificar->close();

    // =============================================
    // REGISTRAR LA CITA
    // =============================================
    $sql_insert = "INSERT INTO Cita (id_mascota, id_veterinario, fecha, hora, motivo, estado)
               VALUES (?, ?, ?, ?, ?, 'Confirmada')";

    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("iisss", $id_mascota, $id_veterinario, $fecha, $hora, $motivo);

    if ($stmt_insert->execute()) {
    $_SESSION['mensaje'] = "Cita registrada exitosamente";
    header("Location: ../modulos/citas.php");
    } else {
    $_SESSION['error'] = "Error al registrar cita: " . $conn->error;
    header("Location: ../modulos/citas.php");
    }

    $stmt_insert->close();
$conn->close();

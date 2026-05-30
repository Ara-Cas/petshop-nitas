<?php

    session_start();
    require_once 'config/database.php';
    require_once 'includes/auth.php';

    // Verificar autenticación
    verificarSesion();

    header('Content-Type: application/json');

    $response = ['success' => true];

    // Obtener estadísticas según el rol
    $rol = $_SESSION['rol'];

    if (in_array($rol, ['admin', 'recepcionista'])) {
    $clientes   = $conn->query("SELECT COUNT(*) as total FROM Cliente WHERE activo = 1")->fetch_assoc()['total'];
    $mascotas   = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1")->fetch_assoc()['total'];
    $ventas_mes = $conn->query("SELECT SUM(total) as total FROM Venta WHERE MONTH(fecha) = MONTH(CURDATE())")->fetch_assoc()['total'] ?? 0;

    $response['clientes']   = $clientes;
    $response['mascotas']   = $mascotas;
    $response['ventas_mes'] = $ventas_mes;
    }

    if ($rol == 'admin') {
    $veterinarios             = $conn->query("SELECT COUNT(*) as total FROM Veterinario WHERE activo = 1")->fetch_assoc()['total'];
    $response['veterinarios'] = $veterinarios;
    }

    if (in_array($rol, ['admin', 'veterinario'])) {
    $consultas             = $conn->query("SELECT COUNT(*) as total FROM Consulta WHERE MONTH(fecha) = MONTH(CURDATE())")->fetch_assoc()['total'];
    $response['consultas'] = $consultas;
    }

    if (in_array($rol, ['admin', 'inventario'])) {
    $productos             = $conn->query("SELECT COUNT(*) as total FROM Producto WHERE activo = 1")->fetch_assoc()['total'];
    $response['productos'] = $productos;
    }

    // Actualizar citas del día
    if (in_array($rol, ['admin', 'veterinario', 'recepcionista'])) {
    if ($rol == 'veterinario') {
        $stmt = $conn->prepare("
            SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
            FROM Cita c
            JOIN Mascota m ON c.id_mascota = m.id_mascota
            JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
            WHERE c.fecha = CURDATE() AND c.estado != 'Cancelada' AND c.id_veterinario = ?
            ORDER BY c.hora
        ");
        $stmt->bind_param("i", $_SESSION['id_veterinario']);
        $stmt->execute();
        $citas_hoy = $stmt->get_result();
    } else {
        $citas_hoy = $conn->query("
            SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
            FROM Cita c
            JOIN Mascota m ON c.id_mascota = m.id_mascota
            JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
            WHERE c.fecha = CURDATE() AND c.estado != 'Cancelada'
            ORDER BY c.hora
        ");
    }

    if ($citas_hoy && $citas_hoy->num_rows > 0) {
        ob_start();
        ?>
        <div class="table-container">
            <h3><i class="fas fa-calendar-day"></i> Citas para hoy</h3>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr><th>Hora</th><th>Mascota</th><th>Veterinario</th><th>Motivo</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($cita = $citas_hoy->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('g:i A', strtotime($cita['hora'])); ?></td>
                            <td><?php echo htmlspecialchars($cita['mascota_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($cita['vet_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($cita['motivo'] ?: '—'); ?></td>
                            <td><span class="badge badge-info"><?php echo $cita['estado']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
            $response['citas_html'] = ob_get_clean();
                } else {
                    $response['citas_html'] = '';
                }
            }

            $conn->close();
        echo json_encode($response);
        ?>
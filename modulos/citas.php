<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    puedeGestionarCitas(); // admin, veterinario, recepcionista

    $rol_usuario  = $_SESSION['rol'];
    $fecha_actual = date('Y-m-d');

    // ========== CORREGIDO: Todos ven TODAS las citas ==========
    $citas = $conn->query("
    SELECT c.*,
           COALESCE(m.nombre, 'Mascota no registrada') as mascota_nombre,
           v.nombre as vet_nombre,
           cl.nombre as cliente_nombre,
           cl.telefono as cliente_telefono
    FROM Cita c
    LEFT JOIN Mascota m ON c.id_mascota = m.id_mascota
    LEFT JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    LEFT JOIN Cliente cl ON m.id_cliente = cl.id_cliente
    ORDER BY c.fecha DESC, c.hora DESC
");

    // Contar citas por estado
    $total_count       = $conn->query("SELECT COUNT(*) as total FROM Cita")->fetch_assoc()['total'];
    $confirmadas_count = $conn->query("SELECT COUNT(*) as total FROM Cita WHERE estado = 'Confirmada'")->fetch_assoc()['total'];
    $completadas_count = $conn->query("SELECT COUNT(*) as total FROM Cita WHERE estado = 'Completada'")->fetch_assoc()['total'];
    $canceladas_count  = $conn->query("SELECT COUNT(*) as total FROM Cita WHERE estado = 'Cancelada'")->fetch_assoc()['total'];

    // Datos para selects
    $mascotas     = $conn->query("SELECT id_mascota, nombre FROM Mascota WHERE activo = 1 ORDER BY nombre");
    $veterinarios = $conn->query("SELECT id_veterinario, nombre FROM Veterinario WHERE activo = 1 ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Citas - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-citas {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-cita-card {
            background: white;
            border-radius: 16px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-cita-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-cita-card h3 {
            font-size: 28px;
            margin: 0;
            color: var(--primary);
        }
        .stat-cita-card p {
            margin: 5px 0 0;
            color: #666;
            font-size: 14px;
        }
        .stat-cita-card.total { border-top: 4px solid var(--primary); }
        .stat-cita-card.confirmadas { border-top: 4px solid #F4A261; }
        .stat-cita-card.completadas { border-top: 4px solid #2A9D8F; }
        .stat-cita-card.canceladas { border-top: 4px solid #E76F51; }

        .data-table {
            min-width: 700px;
        }
        .data-table td, .data-table th {
            padding: 10px 8px;
            vertical-align: middle;
        }

        /* Botones compactos */
        .acciones-citas {
            display: flex;
            gap: 4px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }
        .btn-cita {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 4px 8px;
            font-size: 0.7rem;
            font-weight: 500;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-cita i { font-size: 0.65rem; }
        .btn-ver { background-color: #E3F2FD; color: #1565C0; }
        .btn-ver:hover { background-color: #1565C0; color: white; }
        .btn-completar { background-color: #E8F5E9; color: #2E7D32; }
        .btn-completar:hover { background-color: #2E7D32; color: white; }
        .btn-cancelar { background-color: #FFF0ED; color: #E76F51; }
        .btn-cancelar:hover { background-color: #E76F51; color: white; }
        .btn-eliminar { background-color: #FCE8E6; color: #C0392B; }
        .btn-eliminar:hover { background-color: #C0392B; color: white; }

        .cita-sin-mascota {
            color: #E76F51;
            font-style: italic;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .stats-citas { grid-template-columns: repeat(2, 1fr); }
            .acciones-citas { flex-direction: column; }
            .btn-cita { width: 100%; justify-content: center; }
        }
        @media (max-width: 480px) {
            .stats-citas { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php $menu_items = getMenuItems(); ?>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-paw"></i>
            <h2>PetShop Nitas</h2>
            <p>Sistema de Gestión Veterinaria</p>
        </div>
        <nav>
            <?php foreach ($menu_items as $item): ?>
            <a href="<?php echo $item['url']; ?>" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == basename($item['url']) ? 'active' : ''; ?>">
                <i class="<?php echo $item['icono']; ?>"></i>
                <span><?php echo $item['nombre']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-calendar-check"></i> Gestión de Citas</h1>
            <?php if (in_array($rol_usuario, ['admin', 'veterinario', 'recepcionista'])): ?>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nueva Cita</button>
            <?php endif; ?>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-citas">
            <div class="stat-cita-card total" onclick="filtrarPorEstado('todas')">
                <h3><?php echo $total_count; ?></h3><p>📋 Total Citas</p>
            </div>
            <div class="stat-cita-card confirmadas" onclick="filtrarPorEstado('Confirmada')">
                <h3><?php echo $confirmadas_count; ?></h3><p>⏰ Pendientes</p>
            </div>
            <div class="stat-cita-card completadas" onclick="filtrarPorEstado('Completada')">
                <h3><?php echo $completadas_count; ?></h3><p>✅ Completadas</p>
            </div>
            <div class="stat-cita-card canceladas" onclick="filtrarPorEstado('Cancelada')">
                <h3><?php echo $canceladas_count; ?></h3><p>❌ Canceladas</p>
            </div>
        </div>

        <!-- Formulario nueva cita -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-calendar-plus"></i> Programar Nueva Cita</h3>
                <form action="../actions/registrar_cita.php" method="POST" onsubmit="return validarCita()">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Mascota *</label>
                            <select name="id_mascota" id="cita_mascota" required>
                                <option value="">Seleccionar mascota</option>
                                <?php while ($m = $mascotas->fetch_assoc()): ?>
                                    <option value="<?php echo $m['id_mascota']; ?>"><?php echo htmlspecialchars($m['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Veterinario *</label>
                            <select name="id_veterinario" id="cita_veterinario" required>
                                <option value="">Seleccionar veterinario</option>
                                <?php while ($v = $veterinarios->fetch_assoc()): ?>
                                    <option value="<?php echo $v['id_veterinario']; ?>"><?php echo htmlspecialchars($v['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Fecha *</label>
                            <input type="date" name="fecha" id="cita_fecha" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Hora *</label>
                            <input type="time" name="hora" id="cita_hora" required>
                        </div>
                        <div class="form-group">
                            <label>Motivo</label>
                            <textarea name="motivo" rows="2" placeholder="Ej: Vacunación, Consulta general..." maxlength="200"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Programar Cita</button>
                    <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                </form>
            </div>
        </div>

        <!-- Tabla de citas -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> Agenda de Citas</h3>
            <?php if ($citas->num_rows > 0): ?>
            <table class="data-table" id="tablaCitas">
                <thead>
                    <tr><th>Fecha</th><th>Hora</th><th>Mascota</th><th>Dueño</th><th>Veterinario</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php while ($cita = $citas->fetch_assoc()):
                            $estado      = $cita['estado'];
                            $clase_badge = $estado == 'Confirmada' ? 'badge-info' : ($estado == 'Completada' ? 'badge-success' : 'badge-warning');
                            $icono       = $estado == 'Confirmada' ? '⏰' : ($estado == 'Completada' ? '✅' : '❌');
                    ?>
                    <tr data-estado="<?php echo $estado; ?>">
                        <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($cita['hora'])); ?></td>
                        <td>
                            <?php if ($cita['mascota_nombre'] == 'Mascota no registrada'): ?>
                                <span class="cita-sin-mascota"><?php echo htmlspecialchars($cita['mascota_nombre']); ?></span>
                            <?php else: ?>
                                <strong><?php echo htmlspecialchars($cita['mascota_nombre']); ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($cita['cliente_nombre'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($cita['vet_nombre'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($cita['motivo'] ?: '—'); ?></td>
                        <td><span class="badge <?php echo $clase_badge; ?>"><?php echo $icono; ?> <?php echo $estado; ?></span></td>
                        <td class="acciones-citas">
                            <!-- Ver - todos -->
                            <a href="detalle_cita.php?id=<?php echo $cita['id_cita']; ?>" class="btn-cita btn-ver" title="Ver"><i class="fas fa-eye"></i> Ver</a>

                            <!-- Completar - solo admin y veterinario (solo citas confirmadas) -->
                            <?php if (in_array($rol_usuario, ['admin', 'veterinario']) && $estado == 'Confirmada'): ?>
                                <button class="btn-cita btn-completar" onclick="completarCita(<?php echo $cita['id_cita']; ?>)" title="Completar"><i class="fas fa-check"></i> Completar</button>
                            <?php endif; ?>

                            <!-- Cancelar - admin, veterinario, recepcionista (solo citas confirmadas) -->
                            <?php if (in_array($rol_usuario, ['admin', 'veterinario', 'recepcionista']) && $estado == 'Confirmada'): ?>
                                <button class="btn-cita btn-cancelar" onclick="cancelarCita(<?php echo $cita['id_cita']; ?>)" title="Cancelar"><i class="fas fa-ban"></i> Cancelar</button>
                            <?php endif; ?>

                            <!-- Eliminar - solo admin -->
                            <?php if ($rol_usuario == 'admin'): ?>
                                <button class="btn-cita btn-eliminar" onclick="eliminarCita(<?php echo $cita['id_cita']; ?>)" title="Eliminar"><i class="fas fa-trash"></i> Eliminar</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">
                No hay citas registradas<br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">Programar primera cita</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('cita_fecha')?.setAttribute('min', new Date().toISOString().split('T')[0]);
        function toggleForm() {
            const form = document.getElementById('formContainer');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            if (form.style.display === 'block') form.scrollIntoView({ behavior: 'smooth' });
        }
        function filtrarPorEstado(estado) {
            document.querySelectorAll('#tablaCitas tbody tr').forEach(row => {
                row.style.display = (estado === 'todas' || row.dataset.estado === estado) ? '' : 'none';
            });
        }
        function cancelarCita(id) {
            if (confirm('⚠️ ¿Cancelar esta cita?')) window.location.href = '../actions/cancelar_cita.php?id=' + id;
        }
        function eliminarCita(id) {
            if (confirm('⚠️ ¿Eliminar permanentemente esta cita?')) window.location.href = '../actions/eliminar.php?tabla=Cita&id=' + id;
        }
        function completarCita(id) {
            if (confirm('✅ ¿Marcar esta cita como Completada?')) window.location.href = '../actions/actualizar_estado_citas.php?completar_id=' + id;
        }
        function validarCita() {
            if (!document.getElementById('cita_fecha').value) { alert('❌ Complete fecha'); return false; }
            if (!document.getElementById('cita_hora').value) { alert('❌ Complete hora'); return false; }
            if (!document.getElementById('cita_mascota').value) { alert('❌ Seleccione mascota'); return false; }
            if (!document.getElementById('cita_veterinario').value) { alert('❌ Seleccione veterinario'); return false; }
            return true;
        }
    </script>
</body>
</html>
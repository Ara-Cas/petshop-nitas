<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloRecepcionista(); // Solo admin y recepcionista pueden ver detalles de mascotas

    if (! isset($_GET['id'])) {
    $_SESSION['error'] = "ID de mascota no especificado";
    header("Location: mascotas.php");
    exit;
    }

    $id_mascota = intval($_GET['id']);

    $stmt = $conn->prepare("
    SELECT m.*, c.nombre as dueno, c.telefono, c.correo, c.direccion
    FROM Mascota m
    JOIN Cliente c ON m.id_cliente = c.id_cliente
    WHERE m.id_mascota = ?
");
    $stmt->bind_param("i", $id_mascota);
    $stmt->execute();
    $result  = $stmt->get_result();
    $mascota = $result->fetch_assoc();
    $stmt->close();

    if (! $mascota) {
    $_SESSION['error'] = "Mascota no encontrada";
    header("Location: mascotas.php");
    exit;
    }

    // Consultas
    $consultas_stmt = $conn->prepare("SELECT * FROM Consulta WHERE id_mascota = ? ORDER BY fecha DESC LIMIT 5");
    $consultas_stmt->bind_param("i", $id_mascota);
    $consultas_stmt->execute();
    $consultas = $consultas_stmt->get_result();

    // Citas
    $citas_stmt = $conn->prepare("SELECT * FROM Cita WHERE id_mascota = ? ORDER BY fecha DESC LIMIT 5");
    $citas_stmt->bind_param("i", $id_mascota);
    $citas_stmt->execute();
    $citas = $citas_stmt->get_result();

    // Estadísticas
    $total_consultas_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Consulta WHERE id_mascota = ?");
    $total_consultas_stmt->bind_param("i", $id_mascota);
    $total_consultas_stmt->execute();
    $total_consultas = $total_consultas_stmt->get_result()->fetch_assoc()['total'];

    $total_citas_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Cita WHERE id_mascota = ?");
    $total_citas_stmt->bind_param("i", $id_mascota);
    $total_citas_stmt->execute();
    $total_citas = $total_citas_stmt->get_result()->fetch_assoc()['total'];

    $hosp_activo_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Hospitalizacion WHERE id_mascota = ? AND estado = 'Activo'");
    $hosp_activo_stmt->bind_param("i", $id_mascota);
    $hosp_activo_stmt->execute();
    $hosp_activo = $hosp_activo_stmt->get_result()->fetch_assoc()['total'] > 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Detalles de <?php echo htmlspecialchars($mascota['nombre']); ?> - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .profile-header { display: flex; gap: 30px; align-items: center; flex-wrap: wrap; }
        .profile-photo { width: 180px; height: 180px; border-radius: 20px; object-fit: cover; border: 3px solid var(--primary); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .profile-photo-placeholder { width: 180px; height: 180px; background: linear-gradient(135deg, #E9ECEF 0%, #DEE2E6 100%); border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 80px; color: #6C757D; border: 3px solid var(--primary); }
        .info-grid { flex: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .info-card { background: #f8f9fa; padding: 20px; border-radius: 16px; transition: all 0.3s; }
        .info-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .info-card h4 { margin: 0 0 15px 0; color: var(--primary); border-bottom: 2px solid var(--primary); display: inline-block; padding-bottom: 5px; }
        .info-card p { margin: 10px 0; }
        .info-card i { width: 25px; color: var(--primary); }
        .stats-detalle { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-detalle-card { background: white; border-radius: 12px; padding: 15px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-detalle-card h3 { font-size: 28px; margin: 0; color: var(--primary); }
        .stat-detalle-card p { margin: 5px 0 0; color: #666; font-size: 12px; }
        .action-buttons { margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; }
        .data-table { min-width: 600px; }
        .data-table td, .data-table th { padding: 12px; vertical-align: middle; }
        .hosp-activo { background: #fee; color: #E76F51; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); cursor: pointer; }
        .modal img { margin: auto; display: block; max-width: 90%; max-height: 90%; margin-top: 50px; border-radius: 10px; }
        @media (max-width: 768px) {
            .profile-header { flex-direction: column; text-align: center; }
            .info-grid { width: 100%; }
            .action-buttons { justify-content: center; }
        }
    </style>
</head>
<body>
    <?php $menu_items = getMenuItems(); ?>
    <div class="sidebar">
        <div class="logo"><i class="fas fa-paw"></i><h2>PetShop Nitas</h2><p>Sistema de Gestión Veterinaria</p></div>
        <nav>
            <?php foreach ($menu_items as $item): ?>
            <a href="<?php echo $item['url']; ?>" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == basename($item['url']) ? 'active' : ''; ?>">
                <i class="<?php echo $item['icono']; ?>"></i><span><?php echo $item['nombre']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-dog"></i> Detalles de Mascota</h1>
            <a href="mascotas.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-detalle">
            <div class="stat-detalle-card"><h3><?php echo $total_consultas; ?></h3><p><i class="fas fa-stethoscope"></i> Consultas</p></div>
            <div class="stat-detalle-card"><h3><?php echo $total_citas; ?></h3><p><i class="fas fa-calendar-check"></i> Citas</p></div>
            <?php if ($hosp_activo): ?>
            <div class="stat-detalle-card"><h3><span class="hosp-activo"><i class="fas fa-heartbeat"></i> HOSPITALIZADO</span></h3><p><i class="fas fa-hospital-user"></i> Estado actual</p></div>
            <?php endif; ?>
        </div>

        <div class="form-card">
            <div class="profile-header">
                <?php if (! empty($mascota['foto']) && file_exists('../uploads/mascotas/' . $mascota['foto'])): ?>
                    <img src="../uploads/mascotas/<?php echo $mascota['foto']; ?>" alt="<?php echo htmlspecialchars($mascota['nombre']); ?>" class="profile-photo" onclick="verFoto(this.src)">
                <?php else: ?>
                    <div class="profile-photo-placeholder"><i class="fas fa-dog"></i></div>
                <?php endif; ?>
                <div class="info-grid">
                    <div class="info-card">
                        <h4><i class="fas fa-info-circle"></i> Datos de la Mascota</h4>
                        <p><i class="fas fa-tag"></i> <strong>ID:</strong> <?php echo $mascota['id_mascota']; ?></p>
                        <p><i class="fas fa-paw"></i> <strong>Nombre:</strong> <?php echo htmlspecialchars($mascota['nombre']); ?></p>
                        <p><i class="fas fa-dog"></i> <strong>Especie:</strong> <?php echo htmlspecialchars($mascota['especie']); ?></p>
                        <p><i class="fas fa-paw"></i> <strong>Raza:</strong> <?php echo htmlspecialchars($mascota['raza'] ?: 'No especificada'); ?></p>
                        <p><i class="fas fa-calendar"></i> <strong>Edad:</strong> <?php echo $mascota['edad'] ? $mascota['edad'] . ' años' : 'No registrada'; ?></p>
                        <p><i class="fas fa-weight-hanging"></i> <strong>Peso:</strong> <?php echo $mascota['peso'] ? $mascota['peso'] . ' kg' : 'No registrado'; ?></p>
                    </div>
                    <div class="info-card">
                        <h4><i class="fas fa-user"></i> Datos del Dueño</h4>
                        <p><i class="fas fa-user-circle"></i> <strong>Nombre:</strong> <?php echo htmlspecialchars($mascota['dueno']); ?></p>
                        <p><i class="fas fa-phone"></i> <strong>Teléfono:</strong> <?php echo htmlspecialchars($mascota['telefono'] ?: 'No registrado'); ?></p>
                        <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($mascota['correo'] ?: 'No registrado'); ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> <strong>Dirección:</strong> <?php echo htmlspecialchars($mascota['direccion'] ?: 'No registrada'); ?></p>
                    </div>
                </div>
            </div>
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="editarMascota()"><i class="fas fa-edit"></i> Editar Mascota</button>
                <a href="mascotas.php" class="btn btn-secondary">Volver</a>
            </div>
        </div>

        <div class="table-container">
            <h3><i class="fas fa-stethoscope"></i> Historial de Consultas</h3>
            <?php if ($consultas->num_rows > 0): ?>
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Diagnóstico</th><th>Tratamiento</th><th>Observaciones</th><th>Receta</th></tr></thead>
                <tbody>
                    <?php while ($c = $consultas->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($c['fecha'])); ?></td>
                        <td><?php echo htmlspecialchars(substr($c['diagnostico'], 0, 60)) . (strlen($c['diagnostico']) > 60 ? '...' : ''); ?></td>
                        <td><?php echo htmlspecialchars(substr($c['tratamiento'], 0, 60)) . (strlen($c['tratamiento']) > 60 ? '...' : ''); ?></td>
                        <td><?php echo htmlspecialchars(substr($c['observaciones'], 0, 50)) . (strlen($c['observaciones']) > 50 ? '...' : ''); ?></td>
                        <td><a href="../actions/generar_receta.php?id_consulta=<?php echo $c['id_consulta']; ?>" target="_blank" class="btn btn-small btn-primary"><i class="fas fa-file-pdf"></i> Ver</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="alert alert-info">No hay consultas registradas para esta mascota</div>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h3><i class="fas fa-calendar-check"></i> Historial de Citas</h3>
            <?php if ($citas->num_rows > 0): ?>
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Hora</th><th>Motivo</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php while ($c = $citas->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($c['fecha'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($c['hora'])); ?></td>
                        <td><?php echo htmlspecialchars($c['motivo'] ?: '—'); ?></td>
                        <td><span class="badge <?php echo $c['estado'] == 'Confirmada' ? 'badge-info' : ($c['estado'] == 'Completada' ? 'badge-success' : 'badge-warning'); ?>"><?php echo $c['estado']; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="alert alert-info">No hay citas registradas para esta mascota</div>
            <?php endif; ?>
        </div>
    </div>

    <div id="fotoModal" class="modal" onclick="cerrarFotoModal()"><span style="position:absolute; top:20px; right:35px; color:white; font-size:40px;">&times;</span><img id="modalImg"></div>

    <script>
        function verFoto(url) { const modal = document.getElementById('fotoModal'); const modalImg = document.getElementById('modalImg'); modal.style.display = 'block'; modalImg.src = url; }
        function cerrarFotoModal() { document.getElementById('fotoModal').style.display = 'none'; }
        function editarMascota() { window.location.href = 'mascotas.php?edit_id=<?php echo $id_mascota; ?>'; }
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape') cerrarFotoModal(); });
    </script>
</body>
</html>
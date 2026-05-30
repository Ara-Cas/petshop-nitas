<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    puedeGestionarCitas();

    $id_cita = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id_cita <= 0) {
    header("Location: citas.php?error=ID de cita inválido");
    exit;
    }

    // Obtener datos de la cita
    $stmt = $conn->prepare("
    SELECT c.*,
           m.nombre as mascota_nombre, m.especie, m.raza, m.edad, m.peso,
           v.nombre as vet_nombre, v.especialidad,
           cl.nombre as cliente_nombre, cl.telefono, cl.correo, cl.direccion
    FROM Cita c
    LEFT JOIN Mascota m ON c.id_mascota = m.id_mascota
    LEFT JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    LEFT JOIN Cliente cl ON m.id_cliente = cl.id_cliente
    WHERE c.id_cita = ?
");
    $stmt->bind_param("i", $id_cita);
    $stmt->execute();
    $cita = $stmt->get_result()->fetch_assoc();

    if (! $cita) {
    header("Location: citas.php?error=Cita no encontrada");
    exit;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle de Cita - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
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
            <a href="<?php echo $item['url']; ?>" class="nav-item">
                <i class="<?php echo $item['icono']; ?>"></i>
                <span><?php echo $item['nombre']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-calendar-check"></i> Detalle de Cita #<?php echo $id_cita; ?></h1>
            <a href="citas.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
        <div class="form-card">
            <div class="info-grid">
                <div class="info-card">
                    <h4><i class="fas fa-info-circle"></i> Información General</h4>
                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></p>
                    <p><strong>Hora:</strong> <?php echo date('g:i A', strtotime($cita['hora'])); ?></p>
                    <p><strong>Estado:</strong> <span class="badge badge-info"><?php echo $cita['estado']; ?></span></p>
                    <p><strong>Motivo:</strong> <?php echo nl2br(htmlspecialchars($cita['motivo'] ?: 'No especificado')); ?></p>
                </div>
                <div class="info-card">
                    <h4><i class="fas fa-dog"></i> Datos de la Mascota</h4>
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cita['mascota_nombre'] ?? 'No registrada'); ?></p>
                    <p><strong>Especie/Raza:</strong> <?php echo htmlspecialchars($cita['especie'] ?? '—'); ?> / <?php echo htmlspecialchars($cita['raza'] ?? '—'); ?></p>
                    <p><strong>Edad/Peso:</strong> <?php echo $cita['edad'] ?? '—'; ?> años / <?php echo $cita['peso'] ?? '—'; ?> kg</p>
                </div>
                <div class="info-card">
                    <h4><i class="fas fa-user-md"></i> Veterinario</h4>
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cita['vet_nombre'] ?? '—'); ?></p>
                    <p><strong>Especialidad:</strong> <?php echo htmlspecialchars($cita['especialidad'] ?? '—'); ?></p>
                </div>
                <div class="info-card">
                    <h4><i class="fas fa-user"></i> Datos del Dueño</h4>
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cita['cliente_nombre'] ?? '—'); ?></p>
                    <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cita['telefono'] ?? '—'); ?></p>
                    <p><strong>Correo:</strong> <?php echo htmlspecialchars($cita['correo'] ?? '—'); ?></p>
                    <p><strong>Dirección:</strong> <?php echo htmlspecialchars($cita['direccion'] ?? '—'); ?></p>
                </div>
            </div>
        </div>
    </div>
    <style>
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 16px;
        }
        .info-card h4 {
            color: var(--primary);
            margin-bottom: 15px;
            border-bottom: 2px solid var(--primary);
            display: inline-block;
            padding-bottom: 5px;
        }
        .info-card p {
            margin: 10px 0;
        }
    </style>
</body>
</html>
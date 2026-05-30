<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin(); // Solo administradores pueden ver reportes
    $menu_items = getMenuItems();

    // Obtener fechas del formulario o usar valores por defecto
    $fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
    $fecha_fin    = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

    // ========== CORREGIDO: Usando prepared statement ==========
    $stmt = $conn->prepare("
    SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
    FROM Cita c
    LEFT JOIN Mascota m ON c.id_mascota = m.id_mascota
    LEFT JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    WHERE DATE(c.fecha) BETWEEN ? AND ?
    ORDER BY c.fecha DESC, c.hora DESC
");
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $citas = $stmt->get_result();
    $stmt->close();

    // ========== CORREGIDO: Segundo query para estadísticas ==========
    $stats_stmt = $conn->prepare("
    SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
    FROM Cita c
    LEFT JOIN Mascota m ON c.id_mascota = m.id_mascota
    LEFT JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    WHERE DATE(c.fecha) BETWEEN ? AND ?
");
    $stats_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stats_stmt->execute();
    $citas_stats = $stats_stmt->get_result();

    $total_citas = 0;
    $confirmadas = 0;
    $completadas = 0;
    $canceladas  = 0;

    while ($c = $citas_stats->fetch_assoc()) {
    $total_citas++;
    if ($c['estado'] == 'Confirmada') {
        $confirmadas++;
    } elseif ($c['estado'] == 'Completada') {
        $completadas++;
    } elseif ($c['estado'] == 'Cancelada') {
        $canceladas++;
    }
    }
    $stats_stmt->close();

    // Obtener resumen por veterinario
    $vet_stmt = $conn->prepare("
    SELECT v.nombre as vet_nombre, COUNT(c.id_cita) as total_citas
    FROM Cita c
    JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    WHERE DATE(c.fecha) BETWEEN ? AND ?
    GROUP BY v.id_veterinario, v.nombre
    ORDER BY total_citas DESC
");
    $vet_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $vet_stmt->execute();
    $resumen_vets = $vet_stmt->get_result();
    $vet_stmt->close();

    // Obtener resumen por mes (para gráfico)
    $mes_stmt = $conn->prepare("
    SELECT
        DATE_FORMAT(c.fecha, '%Y-%m') as mes,
        COUNT(c.id_cita) as total,
        SUM(CASE WHEN c.estado = 'Confirmada' THEN 1 ELSE 0 END) as confirmadas,
        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as completadas,
        SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas
    FROM Cita c
    WHERE DATE(c.fecha) BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(c.fecha, '%Y-%m')
    ORDER BY mes DESC
");
    $mes_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $mes_stmt->execute();
    $resumen_meses = $mes_stmt->get_result();
    $mes_stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Reporte de Citas - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 0; }
            .main-content { margin: 0; padding: 10px; }
        }
        .report-header { text-align: center; margin-bottom: 20px; }
        .report-header h1 { color: var(--primary); }
        .filtros { background: #f5f5f5; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat { padding: 15px; border-radius: 10px; text-align: center; color: white; }
        .stat.confirmadas { background: #F4A261; }
        .stat.completadas { background: #2A9D8F; }
        .stat.canceladas { background: #E76F51; }
        .stat.total { background: var(--primary); }
        .stat h3 { font-size: 28px; margin: 0; }
        .stat p { margin: 5px 0 0; opacity: 0.9; }
        .data-table { min-width: 600px; }
        .data-table td, .data-table th { padding: 10px; }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .resumen-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .resumen-card h4 {
            color: var(--primary);
            margin-bottom: 15px;
            border-bottom: 2px solid var(--gray);
            padding-bottom: 10px;
        }
        .resumen-card table {
            width: 100%;
            font-size: 14px;
        }
        .resumen-card td {
            padding: 8px 0;
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        @media (max-width: 768px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .resumen-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php
        // Obtener elementos del menú dinámico según el rol del usuario
        $menu_items = getMenuItems();
    ?>

    <!-- ========== BARRA LATERAL DE NAVEGACIÓN ========== -->
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-paw"></i>
            <h2>PetShop Nitas</h2>
            <p>Sistema de Gestión Veterinaria</p>
        </div>
        <nav>
            <!-- Generar menú dinámico según permisos del usuario -->
            <?php foreach ($menu_items as $item): ?>
            <a href="<?php echo $item['url']; ?>" class="nav-item">
                <i class="<?php echo $item['icono']; ?>"></i>
                <span><?php echo $item['nombre']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- ========== CONTENIDO PRINCIPAL ========== -->
    <div class="main-content">
        <!-- Cabecera con botones de impresión y volver (no se imprime) -->
        <div class="header no-print">
            <h1><i class="fas fa-chart-bar"></i> Reporte de Citas</h1>
            <div style="display: flex; gap: 10px;">
                <!-- Botón para imprimir el reporte -->
                <button onclick="window.print()" class="btn btn-primary btn-print">
                    <i class="fas fa-print"></i> Imprimir
                </button>
                <!-- Botón para volver al menú de reportes -->
                <a href="../modulos/reportes.php" class="btn btn-secondary">← Volver</a>
            </div>
        </div>

        <!-- Mostrar mensajes de éxito/error desde la sesión -->
        <?php echo mostrarMensajes(); ?>

        <!-- ========== ENCABEZADO DEL REPORTE (IMPRIMIBLE) ========== -->
        <div class="report-header">
            <h1><i class="fas fa-paw"></i> PetShop Nitas</h1>
            <h2>Reporte de Citas Veterinarias</h2>
            <!-- Periodo seleccionado en los filtros -->
            <p>Periodo: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></p>
            <!-- Fecha y hora de generación del reporte -->
            <p>Fecha de generación: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>

        <!-- ========== FILTROS DE BÚSQUEDA (NO SE IMPRIMEN) ========== -->
        <div class="filtros no-print">
            <form method="GET" action="" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                <!-- Filtro: Fecha de inicio -->
                <div class="form-group" style="margin-bottom: 0;">
                    <label><i class="fas fa-calendar-alt"></i> Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>" required>
                </div>
                <!-- Filtro: Fecha de fin -->
                <div class="form-group" style="margin-bottom: 0;">
                    <label><i class="fas fa-calendar-alt"></i> Fecha Fin</label>
                    <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>" required>
                </div>
                <!-- Botón para aplicar filtros -->
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
            </form>
        </div>

        <!-- ========== TARJETAS DE ESTADÍSTICAS GLOBALES ========== -->
        <div class="stats">
            <!-- Tarjeta: Total de citas en el periodo -->
            <div class="stat total">
                <h3><?php echo $total_citas; ?></h3>
                <p><i class="fas fa-calendar-check"></i> Total Citas</p>
            </div>
            <!-- Tarjeta: Citas confirmadas -->
            <div class="stat confirmadas">
                <h3><?php echo $confirmadas; ?></h3>
                <p><i class="fas fa-clock"></i> Confirmadas</p>
            </div>
            <!-- Tarjeta: Citas completadas -->
            <div class="stat completadas">
                <h3><?php echo $completadas; ?></h3>
                <p><i class="fas fa-check-circle"></i> Completadas</p>
            </div>
            <!-- Tarjeta: Citas canceladas -->
            <div class="stat canceladas">
                <h3><?php echo $canceladas; ?></h3>
                <p><i class="fas fa-times-circle"></i> Canceladas</p>
            </div>
        </div>

        <!-- ========== RESUMEN POR VETERINARIO Y POR MES ========== -->
        <div class="resumen-grid">
            <!-- Tarjeta: Resumen de citas por veterinario -->
            <div class="resumen-card">
                <h4><i class="fas fa-user-md"></i> Citas por Veterinario</h4>
                <table>
                    <thead>
                        <tr><th>Veterinario</th><th>Citas</th><th>%</th></tr>
                    </thead>
                    <tbody>
                        <?php
                            // Reiniciar puntero del resultado
                            $resumen_vets->data_seek(0);
                            while ($vet = $resumen_vets->fetch_assoc()):
                                // Calcular porcentaje respecto al total de citas
                                $porcentaje = $total_citas > 0 ? round(($vet['total_citas'] / $total_citas) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($vet['vet_nombre']); ?></strong></td>
                            <td><?php echo $vet['total_citas']; ?></td>
                            <td><?php echo $porcentaje; ?>%</td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($resumen_vets->num_rows == 0): ?>
                        <tr><td colspan="3" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tarjeta: Resumen de citas por mes -->
            <div class="resumen-card">
                <h4><i class="fas fa-chart-line"></i> Resumen por Mes</h4>
                <table>
                    <thead>
                        <tr><th>Mes</th><th>Total</th><th>Completadas</th><th>Canceladas</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($mes = $resumen_meses->fetch_assoc()):
                                // Convertir número de mes a nombre (ej: 01 -> January)
                                $mes_nombre = date('F Y', strtotime($mes['mes'] . '-01'));
                        ?>
                        <tr>
                            <td><?php echo ucfirst($mes_nombre); ?></td>
                            <td><?php echo $mes['total']; ?></td>
                            <td style="color: #2A9D8F;"><?php echo $mes['completadas']; ?></td>
                            <td style="color: #E76F51;"><?php echo $mes['canceladas']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($resumen_meses->num_rows == 0): ?>
                        <tr><td colspan="4" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== TABLA DETALLADA DE CITAS ========== -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> Detalle de Citas</h3>
            <?php if ($citas->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Mascota</th>
                            <th>Veterinario</th>
                            <th>Motivo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            // Reiniciar puntero del resultado
                            $citas->data_seek(0);
                            while ($c = $citas->fetch_assoc()):
                                // Determinar clase CSS según estado para el badge
                                $estado_class = $c['estado'] == 'Confirmada' ? 'badge-info' : ($c['estado'] == 'Completada' ? 'badge-success' : 'badge-warning');
                        ?>
                        <tr>
                            <!-- Fecha formateada DD/MM/YYYY -->
                            <td><?php echo date('d/m/Y', strtotime($c['fecha'])); ?></td>
                            <!-- Hora formateada 12h AM/PM -->
                            <td><?php echo date('g:i A', strtotime($c['hora'])); ?></td>
                            <!-- Nombre de la mascota -->
                            <td><?php echo htmlspecialchars($c['mascota_nombre'] ?? '—'); ?></td>
                            <!-- Nombre del veterinario -->
                            <td><?php echo htmlspecialchars($c['vet_nombre'] ?? '—'); ?></td>
                            <!-- Motivo de la cita -->
                            <td><?php echo htmlspecialchars($c['motivo'] ?: '—'); ?></td>
                            <!-- Estado con badge de color -->
                            <td><span class="badge <?php echo $estado_class; ?>"><?php echo $c['estado']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <!-- Mensaje cuando no hay citas en el periodo seleccionado -->
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay citas en el periodo seleccionado
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== JAVASCRIPT PARA FUNCIONALIDADES ========== -->
    <script>
        /**
         * Auto-ocultar mensajes de alerta (éxito/error) después de 5 segundos
         * Los mensajes se desvanecen con opacidad y luego se eliminan del DOM
         */
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';           // Efecto de desvanecimiento
                    setTimeout(() => alert.remove(), 500); // Eliminar después de la animación
                }, 5000); // 5 segundos visibles
            });
        }, 100);
    </script>
</body>
</html>
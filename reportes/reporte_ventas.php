<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin(); // Solo administradores pueden ver reportes
    $menu_items = getMenuItems();
    $productos  = $conn->query("SELECT * FROM Producto WHERE activo = 1 ORDER BY nombre");

    // Obtener fechas del formulario o usar valores por defecto
    $fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
    $fecha_fin    = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

    // ========== CORREGIDO: Usando prepared statement ==========
    $stmt = $conn->prepare("
    SELECT v.*, c.nombre as cliente_nombre
    FROM Venta v
    LEFT JOIN Cliente c ON v.id_cliente = c.id_cliente
    WHERE DATE(v.fecha) BETWEEN ? AND ?
    ORDER BY v.fecha DESC
");
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $ventas = $stmt->get_result();
    $stmt->close();

    // Calcular totales
    $total_ventas    = 0;
    $total_ganancias = 0;
    $ventas_array    = [];

    // Primero recogemos los datos para estadísticas
    $ventas_stats = $conn->prepare("
    SELECT v.*, c.nombre as cliente_nombre
    FROM Venta v
    LEFT JOIN Cliente c ON v.id_cliente = c.id_cliente
    WHERE DATE(v.fecha) BETWEEN ? AND ?
");
    $ventas_stats->bind_param("ss", $fecha_inicio, $fecha_fin);
    $ventas_stats->execute();
    $ventas_stats_result = $ventas_stats->get_result();

    while ($venta = $ventas_stats_result->fetch_assoc()) {
    $total_ventas++;
    $total_ganancias += $venta['total'];
    }
    $ventas_stats->close();

    // Obtener productos más vendidos
    $productos_stmt = $conn->prepare("
    SELECT p.nombre as producto_nombre, SUM(dv.cantidad) as total_vendido, SUM(dv.subtotal) as total_recaudado
    FROM DetalleVenta dv
    JOIN Venta v ON dv.id_venta = v.id_venta
    JOIN Producto p ON dv.id_producto = p.id_producto
    WHERE DATE(v.fecha) BETWEEN ? AND ?
    GROUP BY p.id_producto, p.nombre
    ORDER BY total_vendido DESC
    LIMIT 10
");
    $productos_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $productos_stmt->execute();
    $productos_mas_vendidos = $productos_stmt->get_result();
    $productos_stmt->close();

    // Obtener clientes con más compras
    $clientes_stmt = $conn->prepare("
    SELECT c.nombre as cliente_nombre, COUNT(v.id_venta) as total_compras, SUM(v.total) as total_gastado
    FROM Venta v
    JOIN Cliente c ON v.id_cliente = c.id_cliente
    WHERE DATE(v.fecha) BETWEEN ? AND ?
    GROUP BY c.id_cliente, c.nombre
    ORDER BY total_gastado DESC
    LIMIT 10
");
    $clientes_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $clientes_stmt->execute();
    $clientes_top = $clientes_stmt->get_result();
    $clientes_stmt->close();

    // Obtener resumen por mes
    $mes_stmt = $conn->prepare("
    SELECT
        DATE_FORMAT(v.fecha, '%Y-%m') as mes,
        COUNT(v.id_venta) as total_ventas,
        SUM(v.total) as total_recaudado
    FROM Venta v
    WHERE DATE(v.fecha) BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(v.fecha, '%Y-%m')
    ORDER BY mes DESC
");
    $mes_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $mes_stmt->execute();
    $resumen_meses = $mes_stmt->get_result();
    $mes_stmt->close();

    // Obtener método de pago (si tienes campo, si no, mostrar sugerencia)
    // Por ahora mostramos estadísticas de ventas por día
    $dia_stmt = $conn->prepare("
    SELECT
        DATE(v.fecha) as dia,
        COUNT(v.id_venta) as total_ventas,
        SUM(v.total) as total_recaudado
    FROM Venta v
    WHERE DATE(v.fecha) BETWEEN ? AND ?
    GROUP BY DATE(v.fecha)
    ORDER BY dia DESC
    LIMIT 30
");
    $dia_stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $dia_stmt->execute();
    $resumen_dias = $dia_stmt->get_result();
    $dia_stmt->close();

    // Calcular promedio por día
    $promedio_diario = $total_ventas > 0 ? round($total_ganancias / $total_ventas, 2) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Reporte de Ventas - PetShop Nitas</title>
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
        .stat.ventas { background: var(--primary); }
        .stat.ganancias { background: #2A9D8F; }
        .stat.promedio { background: #F4A261; }
        .stat.productos { background: #9C27B0; }
        .stat h3 { font-size: 28px; margin: 0; }
        .stat p { margin: 5px 0 0; opacity: 0.9; }
        .data-table { min-width: 600px; }
        .data-table td, .data-table th { padding: 10px; }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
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
        .resumen-card td:last-child {
            text-align: right;
            font-weight: bold;
        }
        .total-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            margin-top: 20px;
        }
        .total-card h3 {
            font-size: 24px;
            margin: 0;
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
            <h1><i class="fas fa-chart-bar"></i> Reporte de Ventas</h1>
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
            <h2>Reporte de Ventas</h2>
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
            <!-- Tarjeta: Total de ventas en el periodo -->
            <div class="stat ventas">
                <h3><?php echo $total_ventas; ?></h3>
                <p><i class="fas fa-receipt"></i> Total Ventas</p>
            </div>
            <!-- Tarjeta: Total recaudado (suma de todas las ventas) -->
            <div class="stat ganancias">
                <h3>$<?php echo number_format($total_ganancias, 2); ?></h3>
                <p><i class="fas fa-dollar-sign"></i> Total Recaudado</p>
            </div>
            <!-- Tarjeta: Promedio por venta -->
            <div class="stat promedio">
                <h3>$<?php echo number_format($promedio_diario, 2); ?></h3>
                <p><i class="fas fa-chart-line"></i> Promedio por Venta</p>
            </div>
            <!-- Tarjeta: Cantidad de productos diferentes vendidos -->
            <div class="stat productos">
                <h3><?php echo $productos_mas_vendidos->num_rows; ?></h3>
                <p><i class="fas fa-box"></i> Productos Vendidos</p>
            </div>
        </div>

        <!-- ========== RESUMEN POR MES Y PRODUCTOS MÁS VENDIDOS ========== -->
        <div class="resumen-grid">
            <!-- Tarjeta: Resumen de ventas por mes -->
            <div class="resumen-card">
                <h4><i class="fas fa-chart-line"></i> Resumen por Mes</h4>
                <table>
                    <thead>
                        <tr><th>Mes</th><th>Ventas</th><th>Recaudado</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($mes = $resumen_meses->fetch_assoc()):
                                // Convertir número de mes a nombre (ej: 01 -> January)
                                $mes_nombre = date('F Y', strtotime($mes['mes'] . '-01'));
                        ?>
                        <tr>
                            <td><strong><?php echo ucfirst($mes_nombre); ?></strong></td>
                            <td><?php echo $mes['total_ventas']; ?> ventas</td>
                            <td>$<?php echo number_format($mes['total_recaudado'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($resumen_meses->num_rows == 0): ?>
                        <tr><td colspan="3" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tarjeta: Productos más vendidos (top) -->
            <div class="resumen-card">
                <h4><i class="fas fa-star"></i> Productos Más Vendidos</h4>
                <table>
                    <thead>
                        <tr><th>Producto</th><th>Cantidad</th><th>Recaudado</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($prod = $productos_mas_vendidos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prod['producto_nombre']); ?></td>
                            <td><?php echo $prod['total_vendido']; ?> und.</td>
                            <td>$<?php echo number_format($prod['total_recaudado'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($productos_mas_vendidos->num_rows == 0): ?>
                        <tr><td colspan="3" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== TOP CLIENTES Y ÚLTIMOS 30 DÍAS ========== -->
        <div class="resumen-grid">
            <!-- Tarjeta: Top 10 clientes (mayores compradores) -->
            <div class="resumen-card">
                <h4><i class="fas fa-trophy"></i> Top 10 Clientes</h4>
                <table>
                    <thead>
                        <tr><th>Cliente</th><th>Compras</th><th>Total Gastado</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($cli = $clientes_top->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cli['cliente_nombre']); ?></td>
                            <td><?php echo $cli['total_compras']; ?> compras</td>
                            <td>$<?php echo number_format($cli['total_gastado'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($clientes_top->num_rows == 0): ?>
                        <tr><td colspan="3" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tarjeta: Resumen de ventas por día (últimos 30 días) -->
            <div class="resumen-card">
                <h4><i class="fas fa-calendar-day"></i> Últimos 30 días</h4>
                <table>
                    <thead>
                        <tr><th>Fecha</th><th>Ventas</th><th>Recaudado</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($dia = $resumen_dias->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($dia['dia'])); ?></td>
                            <td><?php echo $dia['total_ventas']; ?> ventas</td>
                            <td>$<?php echo number_format($dia['total_recaudado'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($resumen_dias->num_rows == 0): ?>
                        <tr><td colspan="3" style="text-align: center;">No hay datos</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== TABLA DETALLADA DE VENTAS ========== -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> Detalle de Ventas</h3>
            <?php if ($ventas->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Ticket</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            // Reiniciar puntero del resultado
                            $ventas->data_seek(0);
                            while ($venta = $ventas->fetch_assoc()):
                        ?>
                        <tr>
                            <!-- ID de la venta -->
                            <td>#<?php echo $venta['id_venta']; ?></td>
                            <!-- Fecha y hora formateada -->
                            <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td>
                            <!-- Cliente (o "Público general" si es venta anónima) -->
                            <td>
                                <?php if ($venta['cliente_nombre']): ?>
                                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($venta['cliente_nombre']); ?>
                                <?php else: ?>
                                    <span style="color:#999;"><i class="fas fa-globe"></i> Público general</span>
                                <?php endif; ?>
                            </td>
                            <!-- Total de la venta -->
                            <td><span style="font-weight: bold; color: var(--primary);">$<?php echo number_format($venta['total'], 2); ?></span></td>
                            <!-- Botón para generar ticket PDF -->
                            <td>
                                <a href="../actions/generar_ticket.php?id_venta=<?php echo $venta['id_venta']; ?>" target="_blank" class="btn btn-small btn-primary">
                                    <i class="fas fa-print"></i> Ticket
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <!-- Pie de tabla con total general -->
                    <tfoot>
                        <tr style="background: var(--gray); font-weight: bold;">
                            <td colspan="3" style="text-align: right;">TOTALES:</td>
                            <td>$<?php echo number_format($total_ganancias, 2); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php else: ?>
            <!-- Mensaje cuando no hay ventas en el periodo seleccionado -->
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay ventas en el periodo seleccionado
            </div>
            <?php endif; ?>
        </div>

        <!-- ========== RESUMEN FINAL (TARJETA ADICIONAL) ========== -->
        <div class="total-card">
            <h3><i class="fas fa-chart-line"></i> Resumen Final</h3>
            <p style="font-size: 18px; margin-top: 10px;">
                Total de Ventas: <strong><?php echo $total_ventas; ?></strong> |
                Total Recaudado: <strong>$<?php echo number_format($total_ganancias, 2); ?></strong> |
                Promedio por Venta: <strong>$<?php echo number_format($promedio_diario, 2); ?></strong>
            </p>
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
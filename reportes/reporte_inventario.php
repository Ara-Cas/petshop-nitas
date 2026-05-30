
<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();

    $productos = $conn->query("SELECT * FROM Producto WHERE activo = 1 ORDER BY nombre");

    $total_productos  = 0;
    $stock_total      = 0;
    $valor_inventario = 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Reporte de Inventario - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        @media print { .no-print { display: none; } }
        .report-header { text-align: center; margin-bottom: 20px; }
        .stock-bajo { background: #fff3cd; color: #856404; }
        .stock-critico { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <!-- ========== CONTENIDO PRINCIPAL DEL REPORTE ========== -->
    <!-- margin-left: 0 para ocultar sidebar al imprimir, padding para espaciado -->
    <div class="main-content" style="margin-left: 0; padding: 20px;">

        <!-- ========== BOTONES DE ACCIÓN (NO SE IMPRIMEN) ========== -->
        <div class="no-print" style="margin-bottom: 20px;">
            <!-- Botón para volver al menú de reportes -->
            <a href="../modulos/reportes.php" class="btn btn-secondary">← Volver</a>
            <!-- Botón para imprimir el reporte (dispara print de navegador) -->
            <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimir</button>
        </div>

        <!-- ========== ENCABEZADO DEL REPORTE ========== -->
        <div class="report-header">
            <h1>🐾 PetShop Nitas</h1>
            <h2>Reporte de Inventario</h2>
            <!-- Fecha y hora de generación del reporte -->
            <p>Fecha: <?php echo date('d/m/Y H:i'); ?></p>
        </div>

        <!-- ========== TABLA DE INVENTARIO ========== -->
        <div class="table-container">
            <table class="data-table">
                <!-- Encabezados de columnas -->
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Valor Total</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        // Recorrer todos los productos obtenidos de la base de datos
                        while ($p = $productos->fetch_assoc()):
                            // Contador total de productos
                            $total_productos++;
                            // Acumulador total de unidades en stock
                            $stock_total += $p['stock_actual'];
                            // Calcular valor individual del producto (precio × stock)
                            $valor  = $p['precio'] * $p['stock_actual'];
                            // Acumular al valor total del inventario
                            $valor_inventario += $valor;

                            // Clase CSS y estado según nivel de stock
                            $clase  = '';
                            $estado = '✅ Disponible';

                            if ($p['stock_actual'] <= 0) {
                                // Sin stock: crítico
                                $clase  = 'stock-critico';
                                $estado = '❌ Sin stock';
                            } elseif ($p['stock_actual'] <= 5) {
                            // Stock bajo (≤5 unidades)
                            $clase  = 'stock-bajo';
                            $estado = '⚠️ Stock bajo';
                        }
                    ?>
                    <!-- Fila con clase condicional según estado del stock -->
                    <tr class="<?php echo $clase; ?>">
                        <!-- ID del producto -->
                        <td><?php echo $p['id_producto']; ?></td>
                        <!-- Nombre del producto (escapado por seguridad) -->
                        <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                        <!-- Precio formateado -->
                        <td>$<?php echo number_format($p['precio'], 2); ?></td>
                        <!-- Cantidad en stock con unidad -->
                        <td><?php echo $p['stock_actual']; ?> und.</td>
                        <!-- Valor total de este producto (precio × stock) -->
                        <td>$<?php echo number_format($valor, 2); ?></td>
                        <!-- Badge de estado según nivel de stock -->
                        <td><?php echo $estado; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <!-- ========== PIE DE TABLA CON TOTALES ========== -->
                <tfoot>
                    <!-- Fila de totales con fondo azul y texto blanco -->
                    <tr style="background: #00BCD4; color: white;">
                        <th colspan="3">Totales</th>          <!-- Ocupa 3 columnas: ID, Producto, Precio -->
                        <th><?php echo $stock_total; ?> und.</th>  <!-- Total de unidades en stock -->
                        <th>$<?php echo number_format($valor_inventario, 2); ?></th> <!-- Valor total inventario -->
                        <th><?php echo $total_productos; ?> productos</th> <!-- Total de productos -->
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</body>
</html>
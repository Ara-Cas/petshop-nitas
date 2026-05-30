<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin();

    $productos = $conn->query("SELECT * FROM Producto ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajustar Stock - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo"><i class="fas fa-paw"></i><h2>PetShop Nitas</h2><p>Sistema de Gestión Veterinaria</p></div>
        <nav>
            <a href="../index.php" class="nav-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
            <a href="clientes.php" class="nav-item"><i class="fas fa-users"></i><span>Clientes</span></a>
            <a href="mascotas.php" class="nav-item"><i class="fas fa-dog"></i><span>Mascotas</span></a>
            <a href="productos.php" class="nav-item active"><i class="fas fa-boxes"></i><span>Productos</span></a>
            <a href="ventas.php" class="nav-item"><i class="fas fa-shopping-cart"></i><span>Ventas</span></a>
            <?php if ($_SESSION['rol'] == 'admin'): ?>
            <a href="veterinarios.php" class="nav-item"><i class="fas fa-user-md"></i><span>Veterinarios</span></a>
            <?php endif; ?>
            <a href="citas.php" class="nav-item"><i class="fas fa-calendar-check"></i><span>Citas</span></a>
            <a href="consultas.php" class="nav-item"><i class="fas fa-stethoscope"></i><span>Consultas</span></a>
            <a href="hospitalizacion.php" class="nav-item"><i class="fas fa-hospital-user"></i><span>Hospitalización</span></a>
            <a href="reportes.php" class="nav-item"><i class="fas fa-chart-bar"></i><span>Reportes</span></a>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-exchange-alt"></i> Ajustar Inventario</h1>
            <a href="productos.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php if (isset($_GET['mensaje'])) {
                echo '<div class="alert alert-success">' . htmlspecialchars($_GET['mensaje']) . '</div>';
            }
        ?>
        <?php if (isset($_GET['error'])) {
                echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
            }
        ?>

        <div class="form-card">
            <h3><i class="fas fa-boxes"></i> Movimiento de Inventario</h3>
            <form action="../actions/ajustar_stock_action.php" method="POST" id="stockForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Producto *</label>
                        <select name="id_producto" id="id_producto" required onchange="cargarStock()">
                            <option value="">Seleccionar producto</option>
                            <?php while ($p = $productos->fetch_assoc()): ?>
                                <option value="<?php echo $p['id_producto']; ?>" data-stock="<?php echo $p['stock_actual']; ?>">
                                    <?php echo htmlspecialchars($p['nombre']); ?> (Stock: <?php echo $p['stock_actual']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tipo de Movimiento *</label>
                        <select name="tipo" id="tipo" required onchange="cambiarTipo()">
                            <option value="">Seleccionar</option>
                            <option value="entrada">📦 Entrada (Agregar stock)</option>
                            <option value="salida_defectuoso">⚠️ Salida por Defectuoso</option>
                            <option value="ajuste">📊 Ajuste de inventario</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad *</label>
                        <input type="number" name="cantidad" id="cantidad" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Motivo / Observación</label>
                        <textarea name="motivo" rows="2" placeholder="Ej: Devolución a proveedor, producto dañado, etc."></textarea>
                    </div>
                </div>
                <div id="stockActual" class="alert alert-info" style="margin-bottom: 20px; padding: 10px; background: #e0f0ed; border-radius: 10px;"></div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Movimiento</button>
            </form>
        </div>

        <div class="table-container">
            <h3><i class="fas fa-history"></i> Últimos Movimientos</h3>
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Cantidad</th><th>Motivo</th><th>Usuario</th></tr>
                </thead>
                <tbody>
                    <?php
                        $movimientos = $conn->query("
                        SELECT m.*, p.nombre as producto_nombre, u.username
                        FROM MovimientoInventario m
                        JOIN Producto p ON m.id_producto = p.id_producto
                        JOIN Usuario u ON m.id_usuario = u.id_usuario
                        ORDER BY m.fecha DESC LIMIT 20
                    ");
                        while ($mov = $movimientos->fetch_assoc()):
                            $tipoClass = ['entrada' => 'badge-success', 'salida_venta' => 'badge-warning', 'salida_defectuoso' => 'badge-error', 'ajuste' => 'badge-info'];
                            $signo     = $mov['tipo'] == 'entrada' ? '+' : '-';
                    ?>
                    <tr>
                        <td><?php echo $mov['fecha']; ?></td>
                        <td><?php echo htmlspecialchars($mov['producto_nombre']); ?></td>
                        <td><span class="badge <?php echo $tipoClass[$mov['tipo']] ?? 'badge-info'; ?>"><?php echo $mov['tipo']; ?></span></td>
                        <td><?php echo $signo; ?> <?php echo $mov['cantidad']; ?></td>
                        <td><?php echo htmlspecialchars($mov['motivo']); ?></td>
                        <td><?php echo $mov['username']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function cargarStock() {
            const select = document.getElementById('id_producto');
            const stockDiv = document.getElementById('stockActual');
            const option = select.options[select.selectedIndex];
            const stock = option.dataset.stock;
            if(stock) {
                stockDiv.innerHTML = `<i class="fas fa-box"></i> Stock actual: ${stock} unidades`;
            } else {
                stockDiv.innerHTML = '';
            }
        }

        function cambiarTipo() {
            const tipo = document.getElementById('tipo').value;
            const cantidadInput = document.getElementById('cantidad');
            if(tipo === 'entrada') {
                cantidadInput.placeholder = 'Cantidad a agregar';
            } else {
                cantidadInput.placeholder = 'Cantidad a retirar';
            }
        }
    </script>
</body>
</html>
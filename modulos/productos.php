<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloInventario();

    // Obtener productos activos
    $productos_stmt = $conn->prepare("SELECT * FROM Producto WHERE activo = 1 ORDER BY id_producto DESC");
    $productos_stmt->execute();
    $productos = $productos_stmt->get_result();

    // Estadísticas
    $stock_bajo_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Producto WHERE activo = 1 AND stock_actual <= 5");
    $stock_bajo_stmt->execute();
    $stock_bajo = $stock_bajo_stmt->get_result()->fetch_assoc()['total'];

    $total_productos_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Producto WHERE activo = 1");
    $total_productos_stmt->execute();
    $total_productos = $total_productos_stmt->get_result()->fetch_assoc()['total'];

    $valor_inventario_stmt = $conn->prepare("SELECT SUM(precio * stock_actual) as total FROM Producto WHERE activo = 1");
    $valor_inventario_stmt->execute();
    $valor_inventario = $valor_inventario_stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $sin_stock_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Producto WHERE activo = 1 AND stock_actual = 0");
    $sin_stock_stmt->execute();
    $sin_stock = $sin_stock_stmt->get_result()->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Inventario - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-productos {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-prod-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-prod-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-prod-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        .stat-prod-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .stat-prod-card.total { border-top: 4px solid var(--primary); }
        .stat-prod-card.stock-bajo { border-top: 4px solid #F4A261; }
        .stat-prod-card.valor { border-top: 4px solid #2A9D8F; }
        .stat-prod-card.sin-stock { border-top: 4px solid #E76F51; }

        /* Buscador */
        .buscador-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .buscador-container input {
            flex: 1;
            min-width: 200px;
            padding: 10px 15px;
            border: 2px solid var(--gray);
            border-radius: 40px;
            font-size: 0.9rem;
        }
        .buscador-container input:focus {
            border-color: var(--primary);
            outline: none;
        }
        .buscador-container .btn-limpiar {
            background: var(--gray);
            color: var(--text-primary);
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .buscador-container .btn-limpiar:hover {
            background: #c8d6e5;
        }
        .resultado-busqueda {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-left: 10px;
        }

        .stock-bajo-badge {
            background: #fff3cd;
            color: #856404;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }
        .stock-normal-badge {
            background: #d4edda;
            color: #155724;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }
        .stock-critico-badge {
            background: #f8d7da;
            color: #721c24;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.6; }
            100% { opacity: 1; }
        }
        .precio {
            font-weight: bold;
            color: var(--primary);
            font-size: 1rem;
        }
        .producto-nombre {
            font-weight: 600;
            color: #2D3436;
        }
        .data-table {
            min-width: 700px;
        }
        .data-table td, .data-table th {
            padding: 12px;
            vertical-align: middle;
        }
        .descripcion-cell {
            max-width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .descripcion-cell:hover {
            white-space: normal;
            word-break: break-word;
            background: white;
            position: relative;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 8px;
            border-radius: 8px;
        }
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-small {
            padding: 5px 12px;
            font-size: 0.75rem;
        }
        @media (max-width: 768px) {
            .stats-productos {
                grid-template-columns: repeat(2, 1fr);
            }
            .actions {
                flex-direction: column;
                align-items: center;
            }
            .buscador-container {
                flex-direction: column;
            }
            .buscador-container input {
                width: 100%;
            }
        }
        @media (max-width: 480px) {
            .stats-productos {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php
        $menu_items = getMenuItems();
    ?>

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
            <h1><i class="fas fa-boxes"></i> Control de Inventario</h1>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nuevo Producto</button>
                <?php if ($_SESSION['rol'] == 'admin'): ?>
                <a href="ajustar_stock.php" class="btn btn-secondary"><i class="fas fa-exchange-alt"></i> Ajustar Stock</a>
                <?php endif; ?>
            </div>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-productos">
            <div class="stat-prod-card total" onclick="filtrarPorEstado('todos')">
                <h3><?php echo $total_productos; ?></h3>
                <p><i class="fas fa-box"></i> Total Productos</p>
            </div>
            <div class="stat-prod-card stock-bajo" onclick="filtrarPorEstado('bajo')">
                <h3><?php echo $stock_bajo; ?></h3>
                <p><i class="fas fa-exclamation-triangle"></i> Stock Bajo (≤5)</p>
            </div>
            <div class="stat-prod-card sin-stock" onclick="filtrarPorEstado('sin')">
                <h3><?php echo $sin_stock; ?></h3>
                <p><i class="fas fa-times-circle"></i> Sin Stock</p>
            </div>
            <div class="stat-prod-card valor">
                <h3>$<?php echo number_format($valor_inventario, 2); ?></h3>
                <p><i class="fas fa-dollar-sign"></i> Valor del Inventario</p>
            </div>
        </div>

        <!-- Formulario nuevo producto -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-box"></i> Registrar Nuevo Producto</h3>
                <form action="../actions/registrar_producto.php" method="POST" onsubmit="return validarProducto()">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" id="prod_nombre" required maxlength="100" placeholder="Ej: Alimento para perro">
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <textarea name="descripcion" id="prod_descripcion" rows="2" placeholder="Descripción del producto" maxlength="500"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Precio *</label>
                            <input type="number" name="precio" id="prod_precio" step="0.01" min="0" required placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Stock Inicial *</label>
                            <input type="number" name="stock_actual" id="prod_stock" min="0" required placeholder="0">
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Producto</button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de productos con buscador -->
        <div class="table-container">
            <div class="buscador-container">
                <input type="text" id="buscadorProductos" placeholder="🔍 Buscar producto por nombre, descripción o ID..." autocomplete="off">
                <button class="btn-limpiar" onclick="limpiarBusqueda()">Limpiar</button>
                <span id="resultadoBusqueda" class="resultado-busqueda"></span>
            </div>

            <h3><i class="fas fa-boxes"></i> Catálogo de Productos</h3>
            <?php if ($productos->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table" id="tablaProductos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $productos->data_seek(0);
                            while ($producto = $productos->fetch_assoc()):
                                $stock = $producto['stock_actual'];
                                if ($stock <= 0) {
                                    $stock_class   = 'stock-critico-badge';
                                    $stock_text    = '❌ Sin stock';
                                    $estado_filtro = 'sin';
                                } elseif ($stock <= 5) {
                                $stock_class   = 'stock-bajo-badge';
                                $stock_text    = '⚠️ Stock bajo';
                                $estado_filtro = 'bajo';
                            } else {
                                $stock_class   = 'stock-normal-badge';
                                $stock_text    = '✅ Disponible';
                                $estado_filtro = 'normal';
                            }
                        ?>
                        <tr data-estado="<?php echo $estado_filtro; ?>"
                            data-id="<?php echo $producto['id_producto']; ?>"
                            data-nombre="<?php echo strtolower(htmlspecialchars($producto['nombre'])); ?>"
                            data-descripcion="<?php echo strtolower(htmlspecialchars($producto['descripcion'] ?: '')); ?>">
                            <td>#<?php echo $producto['id_producto']; ?></td>
                            <td><span class="producto-nombre"><?php echo htmlspecialchars($producto['nombre']); ?></span></td>
                            <td class="descripcion-cell" title="<?php echo htmlspecialchars($producto['descripcion'] ?: 'Sin descripción'); ?>">
                                <?php echo htmlspecialchars(substr($producto['descripcion'] ?: '—', 0, 60)) . (strlen($producto['descripcion'] ?? '') > 60 ? '...' : ''); ?>
                            </td>
                            <td><span class="precio">$<?php echo number_format($producto['precio'], 2); ?></span></td>
                            <td><?php echo $stock; ?> und.</td>
                            <td><span class="<?php echo $stock_class; ?>"><?php echo $stock_text; ?></span></td>
                            <td class="actions">
                                <a href="editar_producto.php?id=<?php echo $producto['id_producto']; ?>" class="btn btn-small btn-primary">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                <?php if ($_SESSION['rol'] == 'admin'): ?>
                                <button class="btn btn-small btn-danger" onclick="eliminarProducto(<?php echo $producto['id_producto']; ?>, '<?php echo htmlspecialchars($producto['nombre']); ?>')">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay productos registrados
                <br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i> Registrar primer producto
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Buscador en tiempo real
        const buscador = document.getElementById('buscadorProductos');
        const filas = document.querySelectorAll('#tablaProductos tbody tr');
        const resultadoSpan = document.getElementById('resultadoBusqueda');

        function buscarProductos() {
            const termino = buscador.value.toLowerCase().trim();
            let contador = 0;

            if (termino === '') {
                filas.forEach(fila => {
                    fila.style.display = '';
                });
                resultadoSpan.textContent = '';
                return;
            }

            filas.forEach(fila => {
                const id = fila.getAttribute('data-id') || '';
                const nombre = fila.getAttribute('data-nombre') || '';
                const descripcion = fila.getAttribute('data-descripcion') || '';

                const coincide = id.includes(termino) ||
                                 nombre.includes(termino) ||
                                 descripcion.includes(termino);

                if (coincide) {
                    fila.style.display = '';
                    contador++;
                } else {
                    fila.style.display = 'none';
                }
            });

            resultadoSpan.textContent = `📊 ${contador} producto(s) encontrado(s)`;
        }

        function limpiarBusqueda() {
            buscador.value = '';
            buscarProductos();
            buscador.focus();
        }

        buscador.addEventListener('input', buscarProductos);
        buscador.addEventListener('keyup', buscarProductos);

        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                document.getElementById('prod_nombre').focus();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.style.display = 'none';
                document.getElementById('prod_nombre').value = '';
                document.getElementById('prod_descripcion').value = '';
                document.getElementById('prod_precio').value = '';
                document.getElementById('prod_stock').value = '';
            }
        }

        function eliminarProducto(id, nombre) {
            if (confirm(`⚠️ ¿Eliminar el producto "${nombre}"?\n\nEsta acción NO se puede deshacer.`)) {
                window.location.href = '../actions/eliminar.php?tabla=Producto&id=' + id;
            }
        }

        function filtrarPorEstado(estado) {
            const rows = document.querySelectorAll('#tablaProductos tbody tr');
            let count = 0;
            rows.forEach(row => {
                if (estado === 'todos') {
                    row.style.display = '';
                    count++;
                } else {
                    const rowEstado = row.getAttribute('data-estado');
                    if (rowEstado === estado) {
                        row.style.display = '';
                        count++;
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
            limpiarBusqueda();
        }

        function validarProducto() {
            const nombre = document.getElementById('prod_nombre').value.trim();
            const precio = parseFloat(document.getElementById('prod_precio').value);
            const stock = parseInt(document.getElementById('prod_stock').value);
            if (nombre === '') {
                alert('❌ El nombre del producto es obligatorio');
                return false;
            }
            if (isNaN(precio) || precio < 0) {
                alert('❌ El precio debe ser un número válido mayor o igual a 0');
                return false;
            }
            if (isNaN(stock) || stock < 0) {
                alert('❌ El stock debe ser un número válido mayor o igual a 0');
                return false;
            }
            return true;
        }

        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });
        }, 100);
    </script>
</body>
</html>
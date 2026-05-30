<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    puedeVender();

    // Obtener ventas
    $ventas_stmt = $conn->prepare("
SELECT v.*, c.nombre as cliente_nombre
FROM Venta v
LEFT JOIN Cliente c ON v.id_cliente = c.id_cliente
ORDER BY v.fecha DESC
");
    $ventas_stmt->execute();
    $ventas = $ventas_stmt->get_result();

    // Obtener TODOS los clientes activos para el buscador
    $clientes_stmt = $conn->prepare("SELECT id_cliente, nombre, telefono, correo FROM Cliente WHERE activo = 1 ORDER BY nombre");
    $clientes_stmt->execute();
    $clientes_result = $clientes_stmt->get_result();

    // Convertir clientes a array para JavaScript
    $clientes_array = [];
    while ($cli = $clientes_result->fetch_assoc()) {
    $clientes_array[] = $cli;
    }

    // Obtener TODOS los productos activos con stock > 0 para el buscador
    $productos_stmt = $conn->prepare("SELECT id_producto, nombre, precio, stock_actual FROM Producto WHERE activo = 1 AND stock_actual > 0 ORDER BY nombre");
    $productos_stmt->execute();
    $productos_result = $productos_stmt->get_result();

    // Convertir productos a array para JavaScript
    $productos_array = [];
    while ($prod = $productos_result->fetch_assoc()) {
    $productos_array[] = $prod;
    }

    // Estadísticas del mes
    $total_mes_stmt = $conn->prepare("SELECT SUM(total) as total FROM Venta WHERE MONTH(fecha) = MONTH(CURDATE())");
    $total_mes_stmt->execute();
    $total_mes = $total_mes_stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $ventas_mes_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Venta WHERE MONTH(fecha) = MONTH(CURDATE())");
    $ventas_mes_stmt->execute();
    $ventas_mes = $ventas_mes_stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $productos_vendidos_stmt = $conn->prepare("
SELECT SUM(cantidad) as total FROM DetalleVenta dv
JOIN Venta v ON dv.id_venta = v.id_venta
WHERE MONTH(v.fecha) = MONTH(CURDATE())
");
    $productos_vendidos_stmt->execute();
    $productos_vendidos = $productos_vendidos_stmt->get_result()->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Ventas - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-ventas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-venta-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-venta-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-venta-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        .stat-venta-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .stat-venta-card.total { border-top: 4px solid var(--primary); }
        .stat-venta-card.ventas { border-top: 4px solid #2A9D8F; }
        .stat-venta-card.productos { border-top: 4px solid #F4A261; }

        /* Buscador en tabla de ventas */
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
            cursor: pointer;
            border: none;
        }
        .buscador-container .btn-limpiar:hover {
            background: #c8d6e5;
        }
        .resultado-busqueda {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-left: 10px;
        }

        /* Estilos para buscadores en el formulario */
        .buscador-container-form {
            position: relative;
        }
        .resultados-busqueda {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 1000;
            background: white;
            border: 1px solid var(--gray);
            border-radius: 12px;
            max-height: 250px;
            overflow-y: auto;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: none;
        }
        .resultado-item {
            padding: 10px 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        .resultado-item:hover {
            background-color: #f0f7f5;
        }
        .resultado-item .item-nombre {
            font-weight: bold;
        }
        .resultado-item .item-detalle {
            font-size: 0.75rem;
            color: #666;
        }
        .seleccionado-info {
            background: #E8F5E9;
            border-radius: 12px;
            padding: 12px;
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn-cambiar {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-size: 0.75rem;
        }
        .btn-cambiar:hover {
            text-decoration: underline;
        }

        /* Cliente anónimo */
        .cliente-anonimo-card {
            background: #FFF3CD;
            border-radius: 12px;
            padding: 12px;
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        /* Productos en venta */
        .producto-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: start;
            margin-bottom: 15px;
            background: var(--gray-light);
            padding: 15px;
            border-radius: 12px;
        }
        .btn-remove {
            background: #fee;
            border: none;
            color: #E76F51;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 30px;
            transition: all 0.2s;
        }
        .btn-remove:hover {
            background: #E76F51;
            color: white;
        }
        .data-table {
            min-width: 600px;
        }
        .data-table td, .data-table th {
            padding: 12px;
            vertical-align: middle;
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
        .badge-anonimo {
            background: #f1f2f6;
            color: #636e72;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        @media (max-width: 768px) {
            .stats-ventas {
                grid-template-columns: 1fr;
            }
            .producto-row {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            .btn-remove {
                margin-top: 0;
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
            <h1><i class="fas fa-shopping-cart"></i> Módulo de Ventas</h1>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nueva Venta</button>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-ventas">
            <div class="stat-venta-card total" onclick="window.location.href='#ventasTable'">
                <h3>$<?php echo number_format($total_mes, 2); ?></h3>
                <p><i class="fas fa-chart-line"></i> Total Recaudado (Mes)</p>
            </div>
            <div class="stat-venta-card ventas" onclick="window.location.href='#ventasTable'">
                <h3><?php echo $ventas_mes; ?></h3>
                <p><i class="fas fa-receipt"></i> Ventas este mes</p>
            </div>
            <div class="stat-venta-card productos" onclick="window.location.href='#ventasTable'">
                <h3><?php echo $productos_vendidos; ?></h3>
                <p><i class="fas fa-box"></i> Productos vendidos</p>
            </div>
        </div>

        <!-- FORMULARIO DE NUEVA VENTA -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-shopping-cart"></i> Registrar Venta</h3>
                <form action="../actions/registrar_venta.php" method="POST" id="ventaForm" onsubmit="return validarVenta()">
                    <!-- Selección de cliente CON BUSCADOR -->
                    <div class="form-group">
                        <label>Cliente</label>
                        <div class="buscador-container-form">
                            <input type="text"
                                   id="buscadorCliente"
                                   class="form-control"
                                   placeholder="🔍 Buscar cliente por nombre o teléfono..."
                                   autocomplete="off"
                                   style="padding:12px; border-radius:12px;">
                            <div id="resultadosCliente" class="resultados-busqueda"></div>
                            <input type="hidden" name="id_cliente" id="id_cliente" value="">
                        </div>

                        <!-- Cliente seleccionado -->
                        <div id="clienteSeleccionado" style="display: none;">
                            <div class="seleccionado-info">
                                <div>
                                    <i class="fas fa-user-circle" style="color: var(--primary);"></i>
                                    <strong><span id="clienteSeleccionadoNombre"></span></strong><br>
                                    <small><i class="fas fa-phone"></i> <span id="clienteSeleccionadoTelefono"></span> |
                                    <i class="fas fa-envelope"></i> <span id="clienteSeleccionadoCorreo"></span></small>
                                </div>
                                <button type="button" class="btn-cambiar" onclick="cambiarCliente()">Cambiar</button>
                            </div>
                        </div>

                        <!-- Opción público general -->
                        <div id="clienteAnonimo" style="display: none;">
                            <div class="cliente-anonimo-card">
                                <div>
                                    <i class="fas fa-globe" style="color: #E76F51;"></i>
                                    <strong>Público general / Venta anónima</strong><br>
                                    <small>No se registrará el cliente para esta venta</small>
                                </div>
                                <button type="button" class="btn-cambiar" onclick="cambiarCliente()">Cambiar</button>
                            </div>
                        </div>

                        <!-- Botón para venta anónima -->
                        <button type="button" id="btnVentaAnonima" class="btn btn-secondary" style="margin-top: 10px; padding: 8px 16px; font-size: 0.8rem;">
                            Venta al público (sin cliente)
                        </button>
                        <small><i class="fas fa-info-circle"></i> Busque un cliente o seleccione "Venta al público"</small>
                    </div>

                    <!-- Contenedor dinámico para productos con BUSCADOR -->
                    <div id="productosContainer">
                        <div class="producto-row" id="producto-row-0">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Producto *</label>
                                <div class="buscador-container-form">
                                    <input type="text"
                                           class="buscador-producto"
                                           placeholder="🔍 Escriba el nombre del producto..."
                                           autocomplete="off"
                                           style="width:100%; padding:10px; border-radius:12px;">
                                    <div class="resultados-producto resultados-busqueda"></div>
                                    <input type="hidden" name="productos_id[]" class="producto-id-hidden" value="">
                                </div>
                                <div class="producto-seleccionado-info" style="display: none;">
                                    <span><strong class="prod-nombre"></strong> - <span class="prod-precio"></span> | Stock: <span class="prod-stock"></span></span>
                                    <button type="button" class="btn-cambiar" onclick="cambiarProducto(this)">Cambiar</button>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Cantidad *</label>
                                <input type="number" name="cantidades[]" class="cantidad" min="1" value="1" required style="width:100%;">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Subtotal</label>
                                <input type="text" class="subtotal" readonly style="background:#f5f5f5; width:100%;">
                            </div>
                            <div>
                                <button type="button" class="btn-remove" onclick="eliminarProducto(this)">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-secondary" onclick="agregarProducto()" style="margin-bottom: 20px;">
                        <i class="fas fa-plus"></i> Agregar otro producto
                    </button>

                    <div class="form-group" style="background: #f0f7f5; padding: 15px; border-radius: 12px;">
                        <label style="font-size: 1.2rem;"><strong>Total de la Venta</strong></label>
                        <input type="number" name="total" id="total" readonly step="0.01" style="font-size: 1.5rem; font-weight: bold; background: white;">
                    </div>

                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Venta</button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABLA DE VENTAS -->
        <div class="table-container" id="ventasTable">
            <div class="buscador-container">
                <input type="text" id="buscadorVentas" placeholder="🔍 Buscar por #ID, cliente o monto..." autocomplete="off">
                <button class="btn-limpiar" onclick="limpiarBusquedaVentas()">Limpiar</button>
                <span id="resultadoBusquedaVentas" class="resultado-busqueda"></span>
            </div>

            <h3><i class="fas fa-history"></i> Historial de Ventas</h3>
            <?php if ($ventas->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table" id="tablaVentas">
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
                            $ventas->data_seek(0);
                            while ($venta = $ventas->fetch_assoc()):
                                $cliente_texto = $venta['cliente_nombre'] ? htmlspecialchars($venta['cliente_nombre']) : 'Público general';
                        ?>
                        <tr data-id="<?php echo $venta['id_venta']; ?>"
                            data-cliente="<?php echo strtolower($cliente_texto); ?>"
                            data-total="<?php echo $venta['total']; ?>">
                            <td>#<?php echo $venta['id_venta']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td>
                            <td>
                                <?php if ($venta['cliente_nombre']): ?>
                                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($venta['cliente_nombre']); ?>
                                <?php else: ?>
                                    <span class="badge-anonimo"><i class="fas fa-globe"></i> Público general</span>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-weight: bold; color: var(--primary);">$<?php echo number_format($venta['total'], 2); ?></span></td>
                            <td>
                                <a href="../actions/generar_ticket.php?id_venta=<?php echo $venta['id_venta']; ?>" target="_blank" class="btn btn-small btn-primary">
                                    <i class="fas fa-print"></i> Ticket
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay ventas registradas
                <br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i> Registrar primera venta
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Datos de clientes y productos
        const clientesData = <?php echo json_encode($clientes_array); ?>;
        const productosData = <?php echo json_encode($productos_array); ?>;

        let contadorFilas = 1;
        let clienteSeleccionadoId = null;

        // ========== BUSCADOR DE CLIENTES ==========
        const buscadorCliente = document.getElementById('buscadorCliente');
        const resultadosClienteDiv = document.getElementById('resultadosCliente');
        const idClienteHidden = document.getElementById('id_cliente');
        const clienteSeleccionadoDiv = document.getElementById('clienteSeleccionado');
        const clienteAnonimoDiv = document.getElementById('clienteAnonimo');
        const btnVentaAnonima = document.getElementById('btnVentaAnonima');

        let timeoutCliente;

        function filtrarClientes(termino) {
            if (!termino || termino.length < 2) return [];
            termino = termino.toLowerCase();
            return clientesData.filter(c =>
                c.nombre.toLowerCase().includes(termino) ||
                (c.telefono && c.telefono.includes(termino))
            );
        }

        function mostrarResultadosClientes(resultados) {
            resultadosClienteDiv.innerHTML = '';
            if (resultados.length === 0) {
                resultadosClienteDiv.style.display = 'none';
                return;
            }
            resultadosClienteDiv.style.display = 'block';
            resultados.forEach(c => {
                const item = document.createElement('div');
                item.className = 'resultado-item';
                item.innerHTML = `
                    <div class="item-nombre">👤 ${c.nombre}</div>
                    <div class="item-detalle">📞 ${c.telefono || 'Sin teléfono'} | ✉️ ${c.correo || 'Sin correo'}</div>
                `;
                item.onclick = () => seleccionarCliente(c);
                resultadosClienteDiv.appendChild(item);
            });
        }

        function seleccionarCliente(cliente) {
            clienteSeleccionadoId = cliente.id_cliente;
            idClienteHidden.value = cliente.id_cliente;
            buscadorCliente.value = cliente.nombre;
            document.getElementById('clienteSeleccionadoNombre').innerHTML = cliente.nombre;
            document.getElementById('clienteSeleccionadoTelefono').innerHTML = cliente.telefono || 'No registrado';
            document.getElementById('clienteSeleccionadoCorreo').innerHTML = cliente.correo || 'No registrado';
            buscadorCliente.style.display = 'none';
            clienteSeleccionadoDiv.style.display = 'block';
            clienteAnonimoDiv.style.display = 'none';
            resultadosClienteDiv.style.display = 'none';
        }

        function seleccionarClienteAnonimo() {
            clienteSeleccionadoId = null;
            idClienteHidden.value = '';
            buscadorCliente.value = 'Público general';
            buscadorCliente.style.display = 'none';
            clienteSeleccionadoDiv.style.display = 'none';
            clienteAnonimoDiv.style.display = 'block';
            resultadosClienteDiv.style.display = 'none';
        }

        function cambiarCliente() {
            clienteSeleccionadoId = null;
            idClienteHidden.value = '';
            buscadorCliente.value = '';
            buscadorCliente.style.display = 'block';
            clienteSeleccionadoDiv.style.display = 'none';
            clienteAnonimoDiv.style.display = 'none';
            buscadorCliente.focus();
        }

        if (buscadorCliente) {
            buscadorCliente.addEventListener('input', function(e) {
                clearTimeout(timeoutCliente);
                const termino = e.target.value.trim();
                if (termino.length < 2) {
                    resultadosClienteDiv.style.display = 'none';
                    return;
                }
                timeoutCliente = setTimeout(() => {
                    const resultados = filtrarClientes(termino);
                    mostrarResultadosClientes(resultados);
                }, 300);
            });

            document.addEventListener('click', function(e) {
                if (!buscadorCliente.contains(e.target) && !resultadosClienteDiv.contains(e.target)) {
                    resultadosClienteDiv.style.display = 'none';
                }
            });
        }

        if (btnVentaAnonima) {
            btnVentaAnonima.addEventListener('click', () => seleccionarClienteAnonimo());
        }

        // ========== BUSCADOR DE PRODUCTOS ==========
        function configurarBuscadorProducto(row) {
            const inputBusqueda = row.querySelector('.buscador-producto');
            const resultadosDiv = row.querySelector('.resultados-producto');
            const hiddenId = row.querySelector('.producto-id-hidden');
            const infoDiv = row.querySelector('.producto-seleccionado-info');
            const cantidadInput = row.querySelector('.cantidad');

            if (!inputBusqueda) return;

            let timeoutProducto;
            let productoSeleccionado = null;

            function filtrarProductos(termino) {
                if (!termino || termino.length < 2) return [];
                termino = termino.toLowerCase();
                return productosData.filter(p => p.nombre.toLowerCase().includes(termino));
            }

            function mostrarResultados(resultados) {
                resultadosDiv.innerHTML = '';
                if (resultados.length === 0) {
                    resultadosDiv.style.display = 'none';
                    return;
                }
                resultadosDiv.style.display = 'block';
                resultados.forEach(p => {
                    const item = document.createElement('div');
                    item.className = 'resultado-item';
                    item.innerHTML = `
                        <div class="item-nombre">📦 ${p.nombre}</div>
                        <div class="item-detalle">💰 $${parseFloat(p.precio).toFixed(2)} | 📊 Stock: ${p.stock_actual} und.</div>
                    `;
                    item.onclick = () => seleccionarProducto(p);
                    resultadosDiv.appendChild(item);
                });
            }

            function seleccionarProducto(producto) {
                productoSeleccionado = producto;
                hiddenId.value = producto.id_producto;
                inputBusqueda.value = producto.nombre;
                inputBusqueda.style.display = 'none';
                infoDiv.querySelector('.prod-nombre').textContent = producto.nombre;
                infoDiv.querySelector('.prod-precio').textContent = `$${parseFloat(producto.precio).toFixed(2)}`;
                infoDiv.querySelector('.prod-stock').textContent = producto.stock_actual;
                infoDiv.style.display = 'flex';
                resultadosDiv.style.display = 'none';

                cantidadInput.setAttribute('data-max-stock', producto.stock_actual);
                cantidadInput.setAttribute('data-precio', producto.precio);

                calcularTotal();
            }

            inputBusqueda.addEventListener('input', function(e) {
                clearTimeout(timeoutProducto);
                const termino = e.target.value.trim();
                if (termino.length < 2) {
                    resultadosDiv.style.display = 'none';
                    return;
                }
                timeoutProducto = setTimeout(() => {
                    const resultados = filtrarProductos(termino);
                    mostrarResultados(resultados);
                }, 300);
            });

            document.addEventListener('click', function(e) {
                if (!inputBusqueda.contains(e.target) && !resultadosDiv.contains(e.target)) {
                    resultadosDiv.style.display = 'none';
                }
            });

            cantidadInput.addEventListener('input', function() {
                const maxStock = parseInt(this.getAttribute('data-max-stock') || 0);
                const valor = parseInt(this.value) || 0;
                if (valor > maxStock) {
                    this.value = maxStock;
                    alert(`Stock máximo disponible: ${maxStock} unidades`);
                }
                calcularTotal();
            });
        }

        window.cambiarProducto = function(btn) {
            const row = btn.closest('.producto-row');
            const inputBusqueda = row.querySelector('.buscador-producto');
            const hiddenId = row.querySelector('.producto-id-hidden');
            const infoDiv = row.querySelector('.producto-seleccionado-info');
            const cantidadInput = row.querySelector('.cantidad');

            hiddenId.value = '';
            inputBusqueda.value = '';
            inputBusqueda.style.display = 'block';
            infoDiv.style.display = 'none';
            cantidadInput.value = 1;
            cantidadInput.removeAttribute('data-max-stock');
            cantidadInput.removeAttribute('data-precio');
            calcularTotal();
            inputBusqueda.focus();
        };

        function agregarProducto() {
            const container = document.getElementById('productosContainer');
            const newId = contadorFilas++;
            const newRow = document.createElement('div');
            newRow.className = 'producto-row';
            newRow.id = `producto-row-${newId}`;
            newRow.innerHTML = `
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Producto *</label>
                    <div class="buscador-container-form">
                        <input type="text"
                               class="buscador-producto"
                               placeholder="🔍 Escriba el nombre del producto..."
                               autocomplete="off"
                               style="width:100%; padding:10px; border-radius:12px;">
                        <div class="resultados-producto resultados-busqueda"></div>
                        <input type="hidden" name="productos_id[]" class="producto-id-hidden" value="">
                    </div>
                    <div class="producto-seleccionado-info" style="display: none;">
                        <span><strong class="prod-nombre"></strong> - <span class="prod-precio"></span> | Stock: <span class="prod-stock"></span></span>
                        <button type="button" class="btn-cambiar" onclick="cambiarProducto(this)">Cambiar</button>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Cantidad *</label>
                    <input type="number" name="cantidades[]" class="cantidad" min="1" value="1" required style="width:100%;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Subtotal</label>
                    <input type="text" class="subtotal" readonly style="background:#f5f5f5; width:100%;">
                </div>
                <div>
                    <button type="button" class="btn-remove" onclick="eliminarProducto(this)">
                        <i class="fas fa-trash-alt"></i> Eliminar
                    </button>
                </div>
            `;
            container.appendChild(newRow);
            configurarBuscadorProducto(newRow);
        }

        function eliminarProducto(btn) {
            const row = btn.closest('.producto-row');
            if (document.querySelectorAll('.producto-row').length > 1) {
                row.remove();
                calcularTotal();
            } else {
                alert('Debe haber al menos un producto en la venta');
            }
        }

        function calcularSubtotal(row) {
            const hiddenId = row.querySelector('.producto-id-hidden');
            const cantidad = row.querySelector('.cantidad');
            const subtotalInput = row.querySelector('.subtotal');

            if (!hiddenId.value) {
                if (subtotalInput) subtotalInput.value = '$0.00';
                return 0;
            }

            const producto = productosData.find(p => p.id_producto == hiddenId.value);
            if (!producto) return 0;

            const cant = parseInt(cantidad.value) || 0;
            const subtotal = parseFloat(producto.precio) * cant;

            if (subtotalInput) {
                subtotalInput.value = '$' + subtotal.toFixed(2);
            }

            return subtotal;
        }

        function calcularTotal() {
            let total = 0;
            document.querySelectorAll('.producto-row').forEach(row => {
                total += calcularSubtotal(row);
            });
            document.getElementById('total').value = total.toFixed(2);
        }

        function validarVenta() {
            const rows = document.querySelectorAll('.producto-row');
            let hayProducto = false;

            for (let row of rows) {
                const hiddenId = row.querySelector('.producto-id-hidden');
                const cantidad = row.querySelector('.cantidad');

                if (!hiddenId.value) {
                    alert('❌ Debe seleccionar un producto para cada fila');
                    return false;
                }

                const producto = productosData.find(p => p.id_producto == hiddenId.value);
                if (!producto) {
                    alert('❌ Producto no válido');
                    return false;
                }

                const cant = parseInt(cantidad.value) || 0;
                if (cant <= 0) {
                    alert('❌ La cantidad debe ser mayor a 0');
                    return false;
                }
                if (cant > producto.stock_actual) {
                    alert(`❌ Stock insuficiente para "${producto.nombre}". Stock disponible: ${producto.stock_actual}`);
                    return false;
                }
                hayProducto = true;
            }

            if (!hayProducto) {
                alert('❌ Debe agregar al menos un producto a la venta');
                return false;
            }

            const total = parseFloat(document.getElementById('total').value);
            if (total <= 0) {
                alert('❌ El total de la venta debe ser mayor a 0');
                return false;
            }

            return confirm(`✅ ¿Confirmar venta por $${total.toFixed(2)}?`);
        }

        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                calcularTotal();
                // Resetear cliente
                cambiarCliente();
            } else {
                form.style.display = 'none';
                const container = document.getElementById('productosContainer');
                container.innerHTML = '';
                contadorFilas = 1;
                agregarProducto();
                cambiarCliente();
            }
        }

        // Buscador de ventas en la tabla
        const buscadorVentas = document.getElementById('buscadorVentas');
        const filasVentas = document.querySelectorAll('#tablaVentas tbody tr');
        const resultadoVentasSpan = document.getElementById('resultadoBusquedaVentas');

        function buscarVentas() {
            const termino = buscadorVentas.value.toLowerCase().trim();
            let contador = 0;

            if (termino === '') {
                filasVentas.forEach(fila => fila.style.display = '');
                resultadoVentasSpan.textContent = '';
                return;
            }

            filasVentas.forEach(fila => {
                const id = fila.getAttribute('data-id') || '';
                const cliente = fila.getAttribute('data-cliente') || '';
                const total = fila.getAttribute('data-total') || '';
                const coincide = id.includes(termino) || cliente.includes(termino) || total.includes(termino);
                if (coincide) {
                    fila.style.display = '';
                    contador++;
                } else {
                    fila.style.display = 'none';
                }
            });
            resultadoVentasSpan.textContent = `📊 ${contador} venta(s) encontrada(s)`;
        }

        function limpiarBusquedaVentas() {
            buscadorVentas.value = '';
            buscarVentas();
            buscadorVentas.focus();
        }

        if (buscadorVentas) {
            buscadorVentas.addEventListener('input', buscarVentas);
        }

        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            const filaInicial = document.querySelector('#productosContainer .producto-row');
            if (filaInicial) configurarBuscadorProducto(filaInicial);
            calcularTotal();
        });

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
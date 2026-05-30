<?php
    /**
 * Página para ajustar el inventario de productos (entradas, salidas por defectuoso o ajustes)
 * Solo accesible para roles: admin e inventario
 * Muestra un formulario para registrar movimientos y una tabla con los últimos 20 movimientos
 */

    // Iniciar sesión para mantener la sesión del usuario
    session_start();

    // Cargar configuración de base de datos y funciones de autenticación
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    // Verificar que el usuario esté autenticado
    verificarSesion();

    // Verificar que el usuario tenga permiso de inventario (solo admin e inventario pueden ajustar stock)
    soloInventario();

    // Obtener los elementos del menú dinámico según el rol del usuario
    $menu_items = getMenuItems();

    // Consultar todos los productos para el buscador (con todos los datos)
    $productos_query = $conn->query("SELECT id_producto, nombre, stock_actual FROM Producto WHERE activo = 1 ORDER BY nombre");
    $productos       = [];
    while ($p = $productos_query->fetch_assoc()) {
    $productos[] = $p;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Ajustar Stock - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        /* Estilos para el buscador */
        #resultadosBusqueda {
            position: relative;
            z-index: 1000;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }
        #resultadosLista tr td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
        }
        #resultadosLista tr:hover td {
            background-color: #f0f7f5;
            cursor: pointer;
        }
        #buscar_producto:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(0,188,212,0.2);
        }
        .producto-seleccionado-card {
            background: #E8F5E9;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .stock-actual-info {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--primary);
        }
        @media (max-width: 768px) {
            .producto-seleccionado-card {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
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
            <h1><i class="fas fa-boxes"></i> Ajustar Inventario</h1>
            <a href="productos.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php echo mostrarMensajes(); ?>

        <!-- FORMULARIO PARA REGISTRAR MOVIMIENTO -->
        <div class="form-card">
            <h3><i class="fas fa-exchange-alt"></i> Movimiento de Inventario</h3>
            <form action="../actions/ajustar_stock_action.php" method="POST" id="stockForm" onsubmit="return validarFormulario()">
                <div class="form-grid">
                    <!-- Buscador de producto -->
                    <div class="form-group">
                        <label>Buscar Producto *</label>
                        <input type="text"
                               id="buscar_producto"
                               class="form-control"
                               placeholder="Escriba el nombre del producto..."
                               autocomplete="off"
                               style="padding:12px; border-radius:12px;">
                        <small><i class="fas fa-search"></i> Busque por nombre del producto</small>

                        <!-- Resultados de búsqueda -->
                        <div id="resultadosBusqueda" style="display: none; margin-top: 10px; border: 1px solid var(--gray); border-radius: 12px; max-height: 250px; overflow-y: auto; background: white;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tbody id="resultadosLista"></tbody>
                            </table>
                        </div>

                        <!-- Campo oculto para almacenar el ID seleccionado -->
                        <input type="hidden" name="id_producto" id="id_producto" value="">

                        <!-- Mensaje cuando no hay resultados -->
                        <div id="noResultadosMsg" style="display: none; margin-top: 10px; padding: 10px; background: #FFF3CD; border-radius: 8px; color: #856404;">
                            <i class="fas fa-exclamation-triangle"></i> No se encontraron productos.
                        </div>
                    </div>

                    <!-- Producto seleccionado -->
                    <div id="productoSeleccionado" style="display: none;">
                        <div class="producto-seleccionado-card">
                            <div>
                                <i class="fas fa-box" style="color: var(--primary);"></i>
                                <strong><span id="productoSeleccionadoNombre"></span></strong><br>
                                <small><i class="fas fa-cubes"></i> Stock actual: <span id="productoSeleccionadoStock" class="stock-actual-info"></span> unidades</small>
                            </div>
                            <button type="button" class="btn btn-small btn-secondary" onclick="limpiarSeleccion()">
                                <i class="fas fa-times"></i> Cambiar producto
                            </button>
                        </div>
                    </div>

                    <!-- Tipo de movimiento -->
                    <div class="form-group">
                        <label>Tipo de Movimiento *</label>
                        <select name="tipo" id="tipo" required onchange="cambiarTipo()">
                            <option value="">Seleccionar</option>
                            <option value="entrada">📦 Entrada (Agregar stock)</option>
                            <option value="salida_defectuoso">⚠️ Salida por Defectuoso</option>
                            <option value="ajuste">📊 Ajuste de inventario</option>
                        </select>
                    </div>

                    <!-- Cantidad a mover -->
                    <div class="form-group">
                        <label>Cantidad *</label>
                        <input type="number" name="cantidad" id="cantidad" min="1" required>
                    </div>

                    <!-- Motivo u observación -->
                    <div class="form-group">
                        <label>Motivo / Observación</label>
                        <textarea name="motivo" rows="2" placeholder="Ej: Devolución a proveedor, producto dañado, etc."></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Movimiento</button>
            </form>
        </div>

        <!-- TABLA DE ÚLTIMOS MOVIMIENTOS -->
        <div class="table-container">
            <h3><i class="fas fa-history"></i> Últimos Movimientos</h3>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Motivo</th>
                            <th>Usuario</th>
                        </tr>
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
                            $tipoClass = ['entrada' => 'badge-success', 'salida_venta' => 'badge-warning', 'salida_defectuoso' => 'badge-error', 'ajuste' => 'badge-info'];
                            while ($mov = $movimientos->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?php echo $mov['fecha']; ?></td>
                            <td><?php echo htmlspecialchars($mov['producto_nombre']); ?></td>
                            <td><span class="badge <?php echo $tipoClass[$mov['tipo']] ?? 'badge-info'; ?>"><?php echo $mov['tipo']; ?></span></td>
                            <td><?php echo $mov['tipo'] == 'entrada' ? '+' : '-'; ?> <?php echo $mov['cantidad']; ?></td>
                            <td><?php echo htmlspecialchars($mov['motivo']); ?></td>
                            <td><?php echo $mov['username']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // ========== DATOS DE PRODUCTOS PARA EL BUSCADOR ==========
        const productosData = <?php echo json_encode($productos); ?>;

        // ========== FUNCIONES DEL BUSCADOR ==========
        let timeoutBusqueda;
        let productoActualStock = 0;

        const busquedaInput = document.getElementById('buscar_producto');
        const resultadosDiv = document.getElementById('resultadosBusqueda');
        const resultadosLista = document.getElementById('resultadosLista');
        const noResultadosMsg = document.getElementById('noResultadosMsg');
        const productoSeleccionadoDiv = document.getElementById('productoSeleccionado');
        const idProductoHidden = document.getElementById('id_producto');

        function filtrarProductos(termino) {
            if (!termino || termino.length < 2) return [];
            termino = termino.toLowerCase();
            return productosData.filter(p =>
                p.nombre.toLowerCase().includes(termino)
            );
        }

        function mostrarResultados(resultados) {
            resultadosLista.innerHTML = '';
            if (resultados.length === 0) {
                resultadosDiv.style.display = 'none';
                noResultadosMsg.style.display = 'block';
                return;
            }
            noResultadosMsg.style.display = 'none';
            resultadosDiv.style.display = 'block';
            resultados.forEach(p => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td onclick="seleccionarProducto(${p.id_producto}, '${p.nombre.replace(/'/g, "\\'")}', ${p.stock_actual})">
                        <strong>📦 ${p.nombre}</strong><br>
                        <small style="color: #666;">Stock: ${p.stock_actual} unidades</small>
                    </td>
                `;
                resultadosLista.appendChild(row);
            });
        }

        function seleccionarProducto(id, nombre, stock) {
            idProductoHidden.value = id;
            productoActualStock = stock;
            document.getElementById('productoSeleccionadoNombre').innerHTML = nombre;
            document.getElementById('productoSeleccionadoStock').innerHTML = stock;
            busquedaInput.style.display = 'none';
            resultadosDiv.style.display = 'none';
            noResultadosMsg.style.display = 'none';
            productoSeleccionadoDiv.style.display = 'block';

            // Mostrar stock en el div de información
            const stockDiv = document.getElementById('stockActual');
            if(stockDiv) {
                stockDiv.innerHTML = `<i class="fas fa-box"></i> Stock actual: ${stock} unidades`;
            }
        }

        function limpiarSeleccion() {
            idProductoHidden.value = '';
            productoActualStock = 0;
            busquedaInput.value = '';
            busquedaInput.style.display = 'block';
            productoSeleccionadoDiv.style.display = 'none';
            resultadosDiv.style.display = 'none';
            busquedaInput.focus();

            const stockDiv = document.getElementById('stockActual');
            if(stockDiv) {
                stockDiv.innerHTML = '';
            }
        }

        if (busquedaInput) {
            busquedaInput.addEventListener('input', function(e) {
                clearTimeout(timeoutBusqueda);
                const termino = e.target.value.trim();
                if (termino.length < 2) {
                    resultadosDiv.style.display = 'none';
                    noResultadosMsg.style.display = 'none';
                    return;
                }
                timeoutBusqueda = setTimeout(() => {
                    const resultados = filtrarProductos(termino);
                    mostrarResultados(resultados);
                }, 300);
            });

            document.addEventListener('click', function(e) {
                if (!busquedaInput.contains(e.target) && !resultadosDiv.contains(e.target)) {
                    resultadosDiv.style.display = 'none';
                }
            });
        }

        // ========== FUNCIONES ORIGINALES ==========
        function cambiarTipo() {
            const tipo = document.getElementById('tipo').value;
            const cantidadInput = document.getElementById('cantidad');
            if(tipo === 'entrada') {
                cantidadInput.placeholder = 'Cantidad a agregar';
            } else {
                cantidadInput.placeholder = 'Cantidad a retirar';
            }
        }

        function validarFormulario() {
            const idProducto = document.getElementById('id_producto').value;
            const tipo = document.getElementById('tipo').value;
            const cantidad = parseInt(document.getElementById('cantidad').value);

            if (!idProducto) {
                alert('❌ Por favor seleccione un producto de la lista');
                return false;
            }

            if (!tipo) {
                alert('❌ Por favor seleccione el tipo de movimiento');
                return false;
            }

            if (!cantidad || cantidad <= 0) {
                alert('❌ Por favor ingrese una cantidad válida mayor a 0');
                return false;
            }

            // Validar stock suficiente para salidas
            if (tipo !== 'entrada' && cantidad > productoActualStock) {
                alert(`❌ Stock insuficiente. Stock actual: ${productoActualStock} unidades`);
                return false;
            }

            return true;
        }

        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert:not(#stockActual)');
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
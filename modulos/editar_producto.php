<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin(); // Solo administradores pueden editar productos

    if (! isset($_GET['id'])) {
    $_SESSION['error'] = "ID de producto no especificado";
    header("Location: productos.php");
    exit;
    }

    $id_producto = intval($_GET['id']); // Sanitizar como entero

    // ========== CORREGIDO: Usando prepared statement ==========
    $stmt = $conn->prepare("SELECT * FROM Producto WHERE id_producto = ?");
    $stmt->bind_param("i", $id_producto);
    $stmt->execute();
    $result   = $stmt->get_result();
    $producto = $result->fetch_assoc();
    $stmt->close();

    if (! $producto) {
    $_SESSION['error'] = "Producto no encontrado";
    header("Location: productos.php");
    exit;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Editar Producto - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .preview-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .stock-actual {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary);
        }
        @media (max-width: 768px) {
            .form-grid {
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
            <a href="<?php echo $item['url']; ?>" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == basename($item['url']) ? 'active' : ''; ?>">
                <i class="<?php echo $item['icono']; ?>"></i>
                <span><?php echo $item['nombre']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- ========== CONTENIDO PRINCIPAL ========== -->
    <div class="main-content">
        <!-- Cabecera con título y botón volver -->
        <div class="header">
            <h1><i class="fas fa-edit"></i> Editar Producto</h1>
            <a href="productos.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <!-- Mostrar mensajes de éxito/error desde la sesión -->
        <?php echo mostrarMensajes(); ?>

        <!-- ========== TARJETA PRINCIPAL: FORMULARIO DE EDICIÓN ========== -->
        <div class="form-card">
            <h3><i class="fas fa-box"></i> Editar: <?php echo htmlspecialchars($producto['nombre']); ?></h3>

            <!-- ========== INFORMACIÓN DEL STOCK ACTUAL ========== -->
            <!-- Tarjeta de previsualización con datos del inventario -->
            <div class="preview-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                    <!-- Stock actual en unidades -->
                    <div>
                        <i class="fas fa-boxes" style="color: var(--primary); font-size: 1.5rem;"></i>
                        <strong>Stock actual:</strong>
                        <span class="stock-actual"><?php echo $producto['stock_actual']; ?></span> unidades
                    </div>
                    <!-- Valor total del inventario (precio × stock) -->
                    <div>
                        <i class="fas fa-dollar-sign" style="color: var(--primary); font-size: 1.5rem;"></i>
                        <strong>Valor en inventario:</strong>
                        $<?php echo number_format($producto['precio'] * $producto['stock_actual'], 2); ?>
                    </div>
                    <!-- Fecha de última modificación del producto -->
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong>Última actualización:</strong>
                        <?php echo $producto['ultima_actualizacion'] ? date('d/m/Y H:i', strtotime($producto['ultima_actualizacion'])) : 'Nunca'; ?>
                    </div>
                </div>
            </div>

            <!-- ========== FORMULARIO DE EDICIÓN DE PRODUCTO ========== -->
            <form action="../actions/actualizar_producto.php" method="POST" onsubmit="return validarFormulario()">
                <!-- ID del producto (campo oculto para enviar al backend) -->
                <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">

                <div class="form-grid">
                    <!-- Campo: Nombre del producto -->
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required maxlength="100">
                    </div>

                    <!-- Campo: Descripción del producto (textarea) -->
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" id="descripcion" rows="3" maxlength="500"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
                        <small>Máximo 500 caracteres</small>
                    </div>

                    <!-- Campo: Precio unitario -->
                    <div class="form-group">
                        <label>Precio *</label>
                        <input type="number" name="precio" id="precio" step="0.01" min="0" value="<?php echo $producto['precio']; ?>" required>
                    </div>

                    <!-- Campo: Stock actual -->
                    <div class="form-group">
                        <label>Stock Actual *</label>
                        <input type="number" name="stock_actual" id="stock_actual" min="0" value="<?php echo $producto['stock_actual']; ?>" required>
                        <!-- Enlace al módulo de ajuste de stock para cambios importantes -->
                        <small>Para ajustes de stock use el módulo de <a href="ajustar_stock.php">Ajustar Stock</a></small>
                    </div>
                </div>

                <!-- ========== INFORMACIÓN ADICIONAL (SOLO LECTURA) ========== -->
                <!-- Sección con datos de solo lectura: ID y fecha de creación -->
                <div style="background: #f0f7f5; border-radius: 12px; padding: 15px; margin: 15px 0;">
                    <h4><i class="fas fa-info-circle"></i> Información adicional</h4>
                    <div class="form-grid" style="margin-bottom: 0;">
                        <!-- ID del producto (solo lectura) -->
                        <div class="form-group">
                            <label>ID del Producto</label>
                            <input type="text" value="#<?php echo $producto['id_producto']; ?>" readonly disabled style="background: #e9ecef;">
                        </div>
                        <!-- Fecha de creación (solo lectura) -->
                        <div class="form-group">
                            <label>Fecha de Creación</label>
                            <input type="text" value="<?php echo $producto['fecha_creacion'] ? date('d/m/Y H:i', strtotime($producto['fecha_creacion'])) : 'No registrada'; ?>" readonly disabled style="background: #e9ecef;">
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar Producto</button>
                    <a href="productos.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>

        <!-- ========== ADVERTENCIA SOBRE AJUSTES DE STOCK ========== -->
        <!-- Mensaje informativo recordando usar el módulo de ajuste de stock -->
        <div class="alert alert-info" style="margin-top: 20px;">
            <i class="fas fa-info-circle"></i>
            <strong>Nota:</strong> Si necesita hacer un ajuste de stock (entrada, salida por defectuoso, etc.),
            utilice el módulo <a href="ajustar_stock.php" style="color: var(--primary);">Ajustar Stock</a> que registra
            un historial de movimientos.
        </div>
    </div>

    <!-- ========== JAVASCRIPT PARA VALIDACIONES Y FUNCIONALIDADES ========== -->
    <script>
        /**
         * Validación del formulario antes de enviar
         * Verifica: nombre no vacío, precio válido, stock válido
         * Si se modifica el stock, muestra advertencia recomendando usar el módulo de ajuste
         * @returns {boolean} true si la validación pasa, false si hay errores
         */
        function validarFormulario() {
            // Obtener valores del formulario
            const nombre = document.getElementById('nombre').value.trim();
            const precio = parseFloat(document.getElementById('precio').value);
            const stock = parseInt(document.getElementById('stock_actual').value);

            // Validar que el nombre no esté vacío
            if (nombre === '') {
                alert('❌ El nombre del producto es obligatorio');
                document.getElementById('nombre').focus();
                return false;
            }

            // Validar que el precio sea un número válido y no negativo
            if (isNaN(precio) || precio < 0) {
                alert('❌ El precio debe ser un número válido mayor o igual a 0');
                document.getElementById('precio').focus();
                return false;
            }

            // Validar que el stock sea un número válido y no negativo
            if (isNaN(stock) || stock < 0) {
                alert('❌ El stock debe ser un número válido mayor o igual a 0');
                document.getElementById('stock_actual').focus();
                return false;
            }

            // Obtener stock actual desde PHP (valor antes de editar)
            const stockActual = <?php echo $producto['stock_actual']; ?>;
            const nuevoStock = stock;

            // Si el stock cambió, mostrar advertencia recomendando usar módulo de ajuste
            if (nuevoStock !== stockActual) {
                return confirm(`⚠️ ¿Está seguro de cambiar el stock de ${stockActual} a ${nuevoStock} unidades?\n\nPara ajustes de inventario se recomienda usar el módulo "Ajustar Stock" que registra un historial.`);
            }

            // Si todo está bien, enviar formulario
            return true;
        }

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
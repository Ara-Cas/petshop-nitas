<?php
    /**
 * Página principal de gestión de clientes
 * Muestra listado de clientes, estadísticas y formulario para crear nuevos clientes
 * Accesible para: admin y recepcionista
 */

    // Iniciar sesión para mantener la sesión del usuario
    session_start();

    // Cargar configuración de base de datos y funciones de autenticación
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    // Verificar que el usuario esté autenticado
    verificarSesion();

    // Verificar permisos: Solo admin y recepcionista pueden acceder a gestión de clientes
    soloRecepcionista();

    /**
 * Obtener listado de clientes activos (activo = 1)
 * Ordenados por ID descendente (más recientes primero)
 * Usando prepared statement para seguridad
 */
    $stmt = $conn->prepare("SELECT * FROM Cliente WHERE activo = 1 ORDER BY id_cliente DESC");
    $stmt->execute();
    $clientes = $stmt->get_result();

    /**
 * Obtener lista básica de clientes (id + nombre) para el select del formulario
 * Solo clientes activos, ordenados por nombre
 */
    $clientes_select = $conn->prepare("SELECT id_cliente, nombre FROM Cliente WHERE activo = 1 ORDER BY nombre");
    $clientes_select->execute();
    $clientes_lista = $clientes_select->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Clientes - PetShop Nitas</title>
    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Estilos globales del sistema -->
    <link rel="stylesheet" href="../assets/style.css">
    <!-- Estilos específicos para la página de clientes -->
    <style>
        /* Estilo para la foto del cliente (circular) */
        .foto-cliente {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--primary);
        }
        /* Placeholder cuando no hay foto */
        .foto-placeholder {
            width: 50px;
            height: 50px;
            background: var(--gray-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            font-size: 20px;
        }
        /* Contenedor de tarjetas de estadísticas - grid responsive */
        .stats-clientes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        /* Estilo base para cada tarjeta de estadística */
        .stat-cliente-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        /* Efecto hover para las tarjetas */
        .stat-cliente-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        /* Número grande dentro de cada tarjeta */
        .stat-cliente-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        /* Texto descriptivo de cada tarjeta */
        .stat-cliente-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        /* Colores de borde superior según tipo de estadística */
        .stat-cliente-card.total { border-top: 4px solid var(--primary); }
        .stat-cliente-card.activos { border-top: 4px solid #2A9D8F; }
        .stat-cliente-card.mascotas { border-top: 4px solid #F4A261; }

        /* Contenedor de tabla con scroll horizontal en móviles */
        .table-container {
            overflow-x: auto;
        }
        /* Tabla responsive - ancho mínimo */
        .data-table {
            min-width: 600px;
        }
        /* Padding para celdas de tabla */
        .data-table td, .data-table th {
            padding: 12px;
            vertical-align: middle;
        }
        /* Contenedor de acciones (botones) */
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }
        /* Botones pequeños */
        .btn-small {
            padding: 5px 12px;
            font-size: 0.75rem;
        }
        /* Responsive: móvil */
        @media (max-width: 768px) {
            .stats-clientes {
                grid-template-columns: 1fr;
            }
            .actions {
                flex-direction: column;
                align-items: center;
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
            <!-- Generar menú dinámico según permisos -->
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
        <!-- Cabecera con título y botón nuevo cliente -->
        <div class="header">
            <h1><i class="fas fa-users"></i> Gestión de Clientes</h1>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nuevo Cliente</button>
        </div>

        <!-- Mostrar mensajes de éxito/error desde la sesión -->
        <?php echo mostrarMensajes(); ?>

        <!-- ========== TARJETAS DE ESTADÍSTICAS ========== -->
        <div class="stats-clientes">
            <!-- Tarjeta: Total de clientes activos -->
            <div class="stat-cliente-card total">
                <h3><?php echo $clientes->num_rows; ?></h3>
                <p><i class="fas fa-users"></i> Total Clientes</p>
            </div>
            <!-- Tarjeta: Clientes activos (estado activo = 1) -->
            <div class="stat-cliente-card activos">
                <h3><?php
                        // Consulta específica para contar solo clientes con activo = 1
                        $activos = $conn->query("SELECT COUNT(*) as total FROM Cliente WHERE activo = 1")->fetch_assoc()['total'];
                    echo $activos;
                    ?></h3>
                <p><i class="fas fa-user-check"></i> Clientes Activos</p>
            </div>
            <!-- Tarjeta: Mascotas activas registradas -->
            <div class="stat-cliente-card mascotas">
                <h3><?php
                        $mascotas = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1")->fetch_assoc()['total'];
                    echo $mascotas;
                    ?></h3>
                <p><i class="fas fa-paw"></i> Mascotas Registradas</p>
            </div>
        </div>

        <!-- ========== FORMULARIO PARA NUEVO CLIENTE ========== -->
        <!-- Oculto por defecto, se muestra al hacer clic en "Nuevo Cliente" -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-user-plus"></i> Registrar Nuevo Cliente</h3>
                <form action="../actions/registrar_cliente.php" method="POST" onsubmit="return validarFormulario()">
                    <div class="form-grid">
                        <!-- Nombre completo del cliente -->
                        <div class="form-group">
                            <label>Nombre Completo *</label>
                            <input type="text" name="nombre" id="nombre" required maxlength="100">
                        </div>
                        <!-- Teléfono con validación de 10 dígitos -->
                        <div class="form-group">
                            <label>Teléfono *</label>
                            <input type="tel" name="telefono" id="telefono" required pattern="[0-9]{10}" maxlength="10">
                            <small>Formato: 10 dígitos (ej: 5512345678)</small>
                        </div>
                        <!-- Correo electrónico -->
                        <div class="form-group">
                            <label>Correo Electrónico *</label>
                            <input type="email" name="correo" id="correo" required maxlength="100">
                        </div>
                        <!-- Dirección (opcional) -->
                        <div class="form-group">
                            <label>Dirección</label>
                            <input type="text" name="direccion" maxlength="200">
                        </div>
                    </div>
                    <!-- Botones del formulario -->
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Cliente</button>
                    <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                </form>
            </div>
        </div>

        <!-- ========== TABLA DE CLIENTES ========== -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> Listado de Clientes</h3>
            <?php if ($clientes->num_rows > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Teléfono</th>
                        <th>Correo</th>
                        <th>Dirección</th>
                        <th>Mascotas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cliente = $clientes->fetch_assoc()):
                            /**
                             * Contar mascotas activas de cada cliente
                             * Usando prepared statement para seguridad
                             */
                            $stmt_mascotas = $conn->prepare("SELECT COUNT(*) as total FROM Mascota WHERE id_cliente = ? AND activo = 1");
                            $stmt_mascotas->bind_param("i", $cliente['id_cliente']);
                            $stmt_mascotas->execute();
                            $mascotas_count = $stmt_mascotas->get_result()->fetch_assoc()['total'];
                            $stmt_mascotas->close();
                    ?>
                    <tr>
                        <!-- ID del cliente -->
                        <td>#<?php echo $cliente['id_cliente']; ?></td>
                        <!-- Nombre del cliente -->
                        <td>
                            <strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong>
                        </td>
                        <!-- Teléfono con ícono -->
                        <td>
                            <i class="fas fa-phone-alt" style="color: var(--primary);"></i>
                            <?php echo htmlspecialchars($cliente['telefono']); ?>
                        </td>
                        <!-- Correo con ícono -->
                        <td>
                            <i class="fas fa-envelope" style="color: var(--primary);"></i>
                            <?php echo htmlspecialchars($cliente['correo']); ?>
                        </td>
                        <!-- Dirección con ícono (o guión si está vacía) -->
                        <td>
                            <?php if (! empty($cliente['direccion'])): ?>
                                <i class="fas fa-map-marker-alt" style="color: var(--primary);"></i>
                                <?php echo htmlspecialchars($cliente['direccion']); ?>
                            <?php else: ?>
                                <span style="color: #999;">—</span>
                            <?php endif; ?>
                        </td>
                        <!-- Contador de mascotas -->
                        <td style="text-align: center;">
                            <span class="badge badge-info">
                                <i class="fas fa-paw"></i> <?php echo $mascotas_count; ?>
                            </span>
                        </td>
                        <!-- Botones de acción -->
                        <td class="actions">
                            <!-- Enlace para ver mascotas del cliente -->
                            <a href="mascotas.php?cliente_id=<?php echo $cliente['id_cliente']; ?>"
                               class="btn btn-small btn-primary" title="Ver mascotas">
                                <i class="fas fa-dog"></i> Mascotas
                            </a>
                            <!-- Botón eliminar (solo para administradores) -->
                            <?php if ($_SESSION['rol'] == 'admin'): ?>
                            <button class="btn btn-small btn-danger"
                                    onclick="eliminar(<?php echo $cliente['id_cliente']; ?>, '<?php echo htmlspecialchars($cliente['nombre']); ?>')"
                                    title="Eliminar cliente">
                                <i class="fas fa-trash-alt"></i> Eliminar
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <!-- Mensaje cuando no hay clientes registrados -->
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay clientes registrados
                <br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i> Registrar primer cliente
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== JAVASCRIPT PARA FUNCIONALIDADES DINÁMICAS ========== -->
    <script>
        /**
         * Muestra u oculta el formulario de nuevo cliente
         * Si se muestra, enfoca el campo nombre y hace scroll suave hacia el formulario
         * Si se oculta, limpia todos los campos del formulario
         */
        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                document.getElementById('nombre').focus();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.style.display = 'none';
                // Limpiar campos al cerrar
                document.getElementById('nombre').value = '';
                document.getElementById('telefono').value = '';
                document.getElementById('correo').value = '';
                document.getElementById('direccion').value = '';
            }
        }

        /**
         * Elimina un cliente (y todas sus mascotas asociadas)
         * Solo disponible para administradores
         * @param {number} id - ID del cliente a eliminar
         * @param {string} nombre - Nombre del cliente para mostrar en confirmación
         */
        function eliminar(id, nombre) {
            if (confirm(`⚠️ ¿Estás seguro de eliminar a "${nombre}"?\n\nSe eliminarán también todas sus mascotas. Esta acción no se puede deshacer.`)) {
                window.location.href = '../actions/eliminar.php?tabla=Cliente&id=' + id;
            }
        }

        /**
         * Valida que el teléfono tenga exactamente 10 dígitos numéricos
         * @param {string} telefono - Número de teléfono a validar
         * @returns {boolean} true si es válido, false si no
         */
        function validarTelefono(telefono) {
            const regex = /^[0-9]{10}$/;
            return regex.test(telefono);
        }

        /**
         * Valida que el correo tenga formato válido (usuario@dominio.com)
         * @param {string} correo - Correo electrónico a validar
         * @returns {boolean} true si es válido, false si no
         */
        function validarCorreo(correo) {
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return regex.test(correo);
        }

        /**
         * Valida todos los campos del formulario antes de enviar
         * Verifica: nombre no vacío, teléfono de 10 dígitos, correo válido
         * @returns {boolean} true si la validación pasa, false si hay errores
         */
        function validarFormulario() {
            const telefono = document.getElementById('telefono').value;
            const correo = document.getElementById('correo').value;
            const nombre = document.getElementById('nombre').value;

            if (nombre.trim() === '') {
                alert('❌ El nombre es obligatorio');
                return false;
            }

            if (!validarTelefono(telefono)) {
                alert('❌ Teléfono inválido. Debe tener exactamente 10 dígitos numéricos');
                return false;
            }

            if (!validarCorreo(correo)) {
                alert('❌ Correo electrónico inválido. Ejemplo: usuario@dominio.com');
                return false;
            }

            return true;
        }

        /**
         * Auto-ocultar mensajes de alerta (éxito/error) después de 5 segundos
         */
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
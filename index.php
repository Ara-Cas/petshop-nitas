<?php
    /**
 * Página principal del sistema (Dashboard)
 * Muestra estadísticas, accesos rápidos y citas del día según el rol del usuario
 * Cada rol tiene acceso a diferentes módulos y estadísticas
 */

    // ========== INICIALIZACIÓN Y AUTENTICACIÓN ==========
    session_start();
    require_once 'config/database.php';
    require_once 'includes/auth.php';

    // Verificar que el usuario esté autenticado
    verificarSesion();

    // ========== INICIALIZACIÓN DE VARIABLES DE ESTADÍSTICAS ==========
    $clientes_count     = 0;
    $mascotas_count     = 0;
    $veterinarios_count = 0;
    $consultas_count    = 0;
    $productos_count    = 0;
    $ventas_mes         = 0;

    // ========== ESTADÍSTICAS SEGÚN EL ROL ==========
    // Forzar limpieza de caché
    if (isset($_GET['refresh'])) {
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    }

    // Admin y Recepcionista: pueden ver clientes y mascotas activos
    if (in_array($_SESSION['rol'], ['admin', 'recepcionista'])) {
    $clientes_count = $conn->query("SELECT COUNT(*) as total FROM Cliente WHERE activo = 1")->fetch_assoc()['total'];
    $mascotas_count = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1")->fetch_assoc()['total'];
    }

    // Admin y Veterinario: pueden ver consultas del mes actual
    if (in_array($_SESSION['rol'], ['admin', 'veterinario'])) {
    $consultas_count = $conn->query("SELECT COUNT(*) as total FROM Consulta WHERE MONTH(fecha) = MONTH(CURDATE())")->fetch_assoc()['total'];
    }

    // Admin: puede ver veterinarios activos
    if ($_SESSION['rol'] == 'admin') {
    $veterinarios_count = $conn->query("SELECT COUNT(*) as total FROM Veterinario WHERE activo = 1")->fetch_assoc()['total'];
    }

    // Admin e Inventario: pueden ver productos activos
    if (in_array($_SESSION['rol'], ['admin', 'inventario'])) {
    $productos_count = $conn->query("SELECT COUNT(*) as total FROM Producto WHERE activo = 1")->fetch_assoc()['total'];
    }

    // Admin y Recepcionista: pueden ver ventas del mes
    if (in_array($_SESSION['rol'], ['admin', 'recepcionista'])) {
    $ventas_mes_result = $conn->query("SELECT SUM(total) as total FROM Venta WHERE MONTH(fecha) = MONTH(CURDATE())");
    $ventas_mes        = $ventas_mes_result->fetch_assoc()['total'] ?? 0;
    }

    // ========== CITAS DEL DÍA - FILTRADAS POR ROL ==========
    $citas_hoy = null;
    if (in_array($_SESSION['rol'], ['admin', 'veterinario', 'recepcionista'])) {
    if ($_SESSION['rol'] == 'veterinario') {
        $stmt = $conn->prepare("
            SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
            FROM Cita c
            JOIN Mascota m ON c.id_mascota = m.id_mascota
            JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
            WHERE c.fecha = CURDATE() AND c.estado != 'Cancelada' AND c.id_veterinario = ?
            ORDER BY c.hora
        ");
        $stmt->bind_param("i", $_SESSION['id_veterinario']);
        $stmt->execute();
        $citas_hoy = $stmt->get_result();
    } else {
        $citas_hoy = $conn->query("
            SELECT c.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
            FROM Cita c
            JOIN Mascota m ON c.id_mascota = m.id_mascota
            JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
            WHERE c.fecha = CURDATE() AND c.estado != 'Cancelada'
            ORDER BY c.hora
        ");
    }
    }

    // ========== OBTENER MENÚ DINÁMICO SEGÚN EL ROL ==========
    $menu_items = getMenuItems();

    // Pasar datos a JavaScript para actualización dinámica
    $stats_data = [
    'clientes'     => $clientes_count,
    'mascotas'     => $mascotas_count,
    'veterinarios' => $veterinarios_count,
    'consultas'    => $consultas_count,
    'productos'    => $productos_count,
    'ventas_mes'   => $ventas_mes,
    'rol'          => $_SESSION['rol'],
    ];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetShop Nitas - Sistema de Gestión Veterinaria</title>
    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Estilos globales del sistema -->
    <link rel="stylesheet" href="assets/style.css">
    <!-- Estilos específicos para el dashboard -->
    <style>
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .welcome-banner h2 {
            margin: 0 0 5px 0;
            font-size: 1.5rem;
        }
        .welcome-banner p {
            margin: 0;
            opacity: 0.9;
        }
        .rol-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .stat-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .header-date {
            background: var(--gray-light);
            padding: 8px 16px;
            border-radius: 40px;
            font-size: 0.9rem;
        }

        /* Botón de actualización */
        .btn-refresh {
            background: var(--gray);
            color: var(--text-primary);
            padding: 8px 16px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-refresh:hover {
            background: #c8d6e5;
        }
        .btn-refresh i {
            font-size: 0.9rem;
        }

        /* Indicador de actualización */
        .updating {
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        /* Badge de última actualización */
        .last-update {
            font-size: 0.7rem;
            color: var(--text-secondary);
            margin-left: 10px;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .welcome-banner {
                flex-direction: column;
                text-align: center;
            }
            .header .btn-refresh {
                padding: 6px 12px;
                font-size: 0.75rem;
            }
        }
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-paw" style="font-size: 2rem; color: var(--primary);"></i>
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
        <?php echo mostrarMensajes(); ?>

        <div class="header">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard Principal</h1>
            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div class="header-date">
                    <i class="fas fa-calendar"></i> <span id="fechaActual"></span>
                </div>
                <div class="rol-badge">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                    (<span style="color: var(--primary); font-weight:600;"><?php echo getRolNombre(); ?></span>)
                </div>
                <!-- Botón actualizar manual -->
                <button class="btn-refresh" onclick="actualizarDashboard()" id="btnRefresh">
                    <i class="fas fa-sync-alt"></i> Actualizar
                </button>
                <a href="logout.php" style="background:var(--danger); padding:8px 16px; border-radius:40px; color:white; text-decoration:none;">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>

        <div class="welcome-banner">
            <div>
                <h2><i class="fas fa-paw"></i> ¡Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                <p>Hoy es un gran día para cuidar de nuestras mascotas.</p>
            </div>
            <div>
                <i class="fas fa-<?php echo $_SESSION['rol'] == 'admin' ? 'user' : ($_SESSION['rol'] == 'veterinario' ? 'stethoscope' : ($_SESSION['rol'] == 'recepcionista' ? 'concierge-bell' : 'box')); ?>" style="font-size: 2rem;"></i>
            </div>
        </div>

        <!-- ========== TARJETAS DE ESTADÍSTICAS CON IDs DINÁMICOS ========== -->
        <div class="stats-grid" id="statsGrid">
            <!-- Clientes -->
            <?php if (in_array($_SESSION['rol'], ['admin', 'recepcionista'])): ?>
            <div class="stat-card" onclick="location.href='modulos/clientes.php'">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <h3>Clientes Registrados</h3>
                    <div class="stat-number" id="statClientes"><?php echo $clientes_count; ?></div>
                </div>
            </div>

            <!-- Mascotas -->
            <div class="stat-card" onclick="location.href='modulos/mascotas.php'">
                <div class="stat-icon"><i class="fas fa-paw"></i></div>
                <div class="stat-info">
                    <h3>Mascotas</h3>
                    <div class="stat-number" id="statMascotas"><?php echo $mascotas_count; ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Veterinarios -->
            <?php if ($_SESSION['rol'] == 'admin'): ?>
            <div class="stat-card" onclick="location.href='modulos/veterinarios.php'">
                <div class="stat-icon"><i class="fas fa-user-md"></i></div>
                <div class="stat-info">
                    <h3>Veterinarios</h3>
                    <div class="stat-number" id="statVeterinarios"><?php echo $veterinarios_count; ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Consultas -->
            <?php if (in_array($_SESSION['rol'], ['admin', 'veterinario'])): ?>
            <div class="stat-card" onclick="location.href='modulos/consultas.php'">
                <div class="stat-icon"><i class="fas fa-stethoscope"></i></div>
                <div class="stat-info">
                    <h3>Consultas (Mes)</h3>
                    <div class="stat-number" id="statConsultas"><?php echo $consultas_count; ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Productos -->
            <?php if (in_array($_SESSION['rol'], ['admin', 'inventario'])): ?>
            <div class="stat-card" onclick="location.href='modulos/productos.php'">
                <div class="stat-icon"><i class="fas fa-boxes"></i></div>
                <div class="stat-info">
                    <h3>Productos</h3>
                    <div class="stat-number" id="statProductos"><?php echo $productos_count; ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Ventas -->
            <?php if (in_array($_SESSION['rol'], ['admin', 'recepcionista'])): ?>
            <div class="stat-card" onclick="location.href='modulos/ventas.php'">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-info">
                    <h3>Ventas del Mes</h3>
                    <div class="stat-number" id="statVentas">$<?php echo number_format($ventas_mes, 2); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Tabla de citas del día con ID dinámico -->
        <div id="citasContainer">
            <?php if (in_array($_SESSION['rol'], ['admin', 'veterinario', 'recepcionista']) && $citas_hoy && $citas_hoy->num_rows > 0): ?>
            <div class="table-container">
                <h3><i class="fas fa-calendar-day"></i> Citas para hoy</h3>
                <div style="overflow-x: auto;">
                    <table class="data-table" id="tablaCitasHoy">
                        <thead>
                            <tr><th>Hora</th><th>Mascota</th><th>Veterinario</th><th>Motivo</th><th>Estado</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($cita = $citas_hoy->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('g:i A', strtotime($cita['hora'])); ?></td>
                                <td><?php echo htmlspecialchars($cita['mascota_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($cita['vet_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($cita['motivo'] ?: '—'); ?></td>
                                <td><span class="badge badge-info"><?php echo $cita['estado']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Accesos rápidos -->
        <div class="modules-grid">
            <?php foreach ($menu_items as $item): ?>
                <?php if ($item['nombre'] != 'Dashboard'): ?>
                <div class="module-card" onclick="location.href='<?php echo $item['url']; ?>'">
                    <i class="<?php echo $item['icono']; ?>"></i>
                    <h3><?php echo $item['nombre']; ?></h3>
                    <p>Acceso directo</p>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        // Datos iniciales para actualización
        const rolUsuario = '<?php echo $_SESSION['rol']; ?>';
        let timerAutoActualizacion;

        /**
         * Actualiza todas las estadísticas vía AJAX
         */
        function actualizarDashboard() {
            const btnRefresh = document.getElementById('btnRefresh');
            const icono = btnRefresh.querySelector('i');

            // Mostrar animación de carga
            icono.classList.add('fa-spin');
            btnRefresh.disabled = true;

            fetch('ajax_actualizar_dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar cada estadística según el rol
                        if (rolUsuario === 'admin' || rolUsuario === 'recepcionista') {
                            if (document.getElementById('statClientes')) {
                                document.getElementById('statClientes').textContent = data.clientes;
                            }
                            if (document.getElementById('statMascotas')) {
                                document.getElementById('statMascotas').textContent = data.mascotas;
                            }
                            if (document.getElementById('statVentas')) {
                                document.getElementById('statVentas').textContent = '$' + parseFloat(data.ventas_mes).toFixed(2);
                            }
                        }

                        if (rolUsuario === 'admin') {
                            if (document.getElementById('statVeterinarios')) {
                                document.getElementById('statVeterinarios').textContent = data.veterinarios;
                            }
                        }

                        if (rolUsuario === 'admin' || rolUsuario === 'veterinario') {
                            if (document.getElementById('statConsultas')) {
                                document.getElementById('statConsultas').textContent = data.consultas;
                            }
                        }

                        if (rolUsuario === 'admin' || rolUsuario === 'inventario') {
                            if (document.getElementById('statProductos')) {
                                document.getElementById('statProductos').textContent = data.productos;
                            }
                        }

                        // Actualizar tabla de citas
                        if (data.citas_html) {
                            const citasContainer = document.getElementById('citasContainer');
                            if (citasContainer) {
                                citasContainer.innerHTML = data.citas_html;
                            }
                        }

                        // Mostrar mensaje de éxito
                        const lastUpdate = document.createElement('span');
                        lastUpdate.className = 'last-update';
                        lastUpdate.innerHTML = '<i class="fas fa-check-circle"></i> Actualizado ' + new Date().toLocaleTimeString();

                        const oldUpdate = document.querySelector('.last-update');
                        if (oldUpdate) oldUpdate.remove();
                        btnRefresh.parentElement.appendChild(lastUpdate);
                        setTimeout(() => lastUpdate.remove(), 3000);

                    } else {
                        console.error('Error:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error en la petición:', error);
                })
                .finally(() => {
                    icono.classList.remove('fa-spin');
                    btnRefresh.disabled = false;
                });
        }

        /**
         * Inicia el temporizador de actualización automática
         */
        function iniciarAutoActualizacion() {
            if (timerAutoActualizacion) clearInterval(timerAutoActualizacion);
            // Actualizar cada 30 segundos (30000 ms)
            timerAutoActualizacion = setInterval(() => {
                actualizarDashboard();
            }, 30000);
        }

        /**
         * Muestra la fecha actual en formato español
         */
        function mostrarFechaActual() {
            const fecha = new Date();
            const opciones = {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                weekday: 'long'
            };
            let fechaFormateada = fecha.toLocaleDateString('es-ES', opciones);
            fechaFormateada = fechaFormateada.charAt(0).toUpperCase() + fechaFormateada.slice(1);
            const fechaElement = document.getElementById('fechaActual');
            if (fechaElement) fechaElement.textContent = fechaFormateada;
        }

        /**
         * Timeout automático de cierre de sesión por inactividad (30 minutos)
         */
        let timeout;
        function resetTimer() {
            clearTimeout(timeout);
            timeout = setTimeout(() => { window.location.href = 'logout.php'; }, 1800000);
        }

        // Inicializar eventos
        window.onload = () => {
            mostrarFechaActual();
            resetTimer();
            iniciarAutoActualizacion();
        };
        window.onmousemove = resetTimer;
        window.onkeypress = resetTimer;
    </script>
</body>
</html>

<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin(); // Solo administradores pueden gestionar veterinarios

    // Obtener veterinarios activos con prepared statement
    $veterinarios_stmt = $conn->prepare("SELECT * FROM Veterinario WHERE activo = 1 ORDER BY id_veterinario DESC");
    $veterinarios_stmt->execute();
    $veterinarios = $veterinarios_stmt->get_result();

    // Obtener estadísticas
    $total_veterinarios_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Veterinario WHERE activo = 1");
    $total_veterinarios_stmt->execute();
    $total_veterinarios = $total_veterinarios_stmt->get_result()->fetch_assoc()['total'];

    // Veterinarios con especialidad
    $con_especialidad_stmt = $conn->prepare("SELECT COUNT(*) as total FROM Veterinario WHERE activo = 1 AND especialidad IS NOT NULL AND especialidad != ''");
    $con_especialidad_stmt->execute();
    $con_especialidad = $con_especialidad_stmt->get_result()->fetch_assoc()['total'];

    // Citas atendidas en el mes
    $citas_mes_stmt = $conn->prepare("
    SELECT COUNT(*) as total FROM Cita c
    JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    WHERE v.activo = 1 AND MONTH(c.fecha) = MONTH(CURDATE())
");
    $citas_mes_stmt->execute();
    $citas_mes = $citas_mes_stmt->get_result()->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Veterinarios - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-veterinarios {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-vet-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-vet-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-vet-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        .stat-vet-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .stat-vet-card.total { border-top: 4px solid var(--primary); }
        .stat-vet-card.especialidad { border-top: 4px solid #9C27B0; }
        .stat-vet-card.citas { border-top: 4px solid #2A9D8F; }

        .especialidad-badge {
            background: rgba(156, 39, 176, 0.1);
            color: #9C27B0;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        .data-table {
            min-width: 700px;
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
        @media (max-width: 768px) {
            .stats-veterinarios {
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
        <!-- Cabecera con título y botón nuevo veterinario -->
        <div class="header">
            <h1><i class="fas fa-user-md"></i> Equipo Veterinario</h1>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nuevo Veterinario</button>
        </div>

        <!-- Mostrar mensajes de éxito/error desde la sesión -->
        <?php echo mostrarMensajes(); ?>

        <!-- ========== TARJETAS DE ESTADÍSTICAS ========== -->
        <div class="stats-veterinarios">
            <!-- Tarjeta: Total de veterinarios activos -->
            <div class="stat-vet-card total">
                <h3><?php echo $total_veterinarios; ?></h3>
                <p><i class="fas fa-user-md"></i> Veterinarios Activos</p>
            </div>

            <!-- Tarjeta: Total de citas realizadas en el mes actual -->
            <div class="stat-vet-card citas">
                <h3><?php echo $citas_mes; ?></h3>
                <p><i class="fas fa-calendar-check"></i> Citas este mes</p>
            </div>
        </div>

        <!-- ========== FORMULARIO PARA NUEVO VETERINARIO ========== -->
        <!-- Oculto por defecto, se muestra al hacer clic en "Nuevo Veterinario" -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-user-plus"></i> Registrar Nuevo Veterinario</h3>
                <form action="../actions/registrar_veterinario.php" method="POST" onsubmit="return validarVeterinario()">
                    <div class="form-grid">
                        <!-- Nombre completo del veterinario (obligatorio) -->
                        <div class="form-group">
                            <label>Nombre Completo *</label>
                            <input type="text" name="nombre" id="vet_nombre" required maxlength="100">
                        </div>
                        <!-- Especialidad médica (opcional) -->
                        <div class="form-group">
                            <label>Especialidad</label>
                            <input type="text" name="especialidad" id="vet_especialidad" maxlength="100" placeholder="Ej: Cirujano, Dermatólogo, etc.">
                        </div>
                        <!-- Teléfono de contacto (opcional, con validación de 10 dígitos) -->
                        <div class="form-group">
                            <label>Teléfono</label>
                            <input type="tel" name="telefono" id="vet_telefono" placeholder="10 dígitos" maxlength="10" pattern="[0-9]{10}">
                            <small>Formato: 10 dígitos (opcional)</small>
                        </div>
                        <!-- Correo electrónico (opcional) -->
                        <div class="form-group">
                            <label>Correo Electrónico</label>
                            <input type="email" name="correo" id="vet_correo" placeholder="correo@ejemplo.com" maxlength="100">
                        </div>
                    </div>
                    <!-- Botones del formulario -->
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Veterinario</button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== TABLA DE VETERINARIOS ========== -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> 👨‍⚕️ Listado de Veterinarios</h3>
            <?php if ($veterinarios->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Especialidad</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($vet = $veterinarios->fetch_assoc()): ?>
                        <tr>
                            <!-- ID del veterinario -->
                            <td>#<?php echo $vet['id_veterinario']; ?></td>
                            <!-- Nombre -->
                            <td><strong><?php echo htmlspecialchars($vet['nombre']); ?></strong></td>
                            <!-- Especialidad (con badge si existe) -->
                            <td>
                                <?php if (! empty($vet['especialidad'])): ?>
                                    <span class="especialidad-badge">
    <?php echo htmlspecialchars($vet['especialidad']); ?>
</span>
                                <?php else: ?>
                                    <span style="color: #999;">—</span>
                                <?php endif; ?>
                            </td>
                            <!-- Teléfono (o guión si no tiene) -->
                            <td><?php echo htmlspecialchars($vet['telefono'] ?: '—'); ?></td>
                            <!-- Correo (o guión si no tiene) -->
                            <td><?php echo htmlspecialchars($vet['correo'] ?: '—'); ?></td>
                            <!-- Estado (siempre activo por ahora) -->
                            <td><span class="badge badge-success"><i class="fas fa-check-circle"></i> Activo</span></td>
                            <!-- Botones de acción -->
                            <td class="actions">
                                <!-- Botón eliminar (solo administradores) -->
                                <button class="btn btn-small btn-danger" onclick="eliminarVeterinario(<?php echo $vet['id_veterinario']; ?>, '<?php echo htmlspecialchars($vet['nombre']); ?>')">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <!-- Mensaje cuando no hay veterinarios registrados -->
            <div class="alert alert-info" style="text-align: center;">
                <i class="fas fa-info-circle"></i> No hay veterinarios registrados
                <br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i> Registrar primer veterinario
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== JAVASCRIPT PARA FUNCIONALIDADES INTERACTIVAS ========== -->
    <script>
        /**
         * Muestra u oculta el formulario de nuevo veterinario
         * Cuando se muestra, enfoca el campo nombre y hace scroll suave
         * Cuando se oculta, limpia todos los campos del formulario
         */
        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                document.getElementById('vet_nombre').focus();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.style.display = 'none';
                // Limpiar campos al cerrar
                document.getElementById('vet_nombre').value = '';
                document.getElementById('vet_especialidad').value = '';
                document.getElementById('vet_telefono').value = '';
                document.getElementById('vet_correo').value = '';
            }
        }

        /**
         * Elimina un veterinario del sistema (solo administradores)
         * También elimina citas y consultas asociadas (por FK CASCADE)
         * Muestra confirmación antes de proceder
         * @param {number} id - ID del veterinario a eliminar
         * @param {string} nombre - Nombre del veterinario para mostrar en confirmación
         */
        function eliminarVeterinario(id, nombre) {
            if (confirm(`⚠️ ¿Eliminar al veterinario "${nombre}"?\n\nEsta acción NO se puede deshacer.\nSe eliminarán también sus citas y consultas asociadas.`)) {
                window.location.href = '../actions/eliminar.php?tabla=Veterinario&id=' + id;
            }
        }

        /**
         * Valida el formulario de nuevo veterinario antes de enviar
         * Verifica: nombre no vacío, teléfono (si se ingresa) de 10 dígitos,
         * correo (si se ingresa) con formato válido
         * @returns {boolean} true si la validación pasa, false si hay errores
         */
        function validarVeterinario() {
            const nombre = document.getElementById('vet_nombre').value.trim();
            const telefono = document.getElementById('vet_telefono').value.trim();
            const correo = document.getElementById('vet_correo').value.trim();

            // Validar que el nombre no esté vacío
            if (nombre === '') {
                alert('❌ El nombre del veterinario es obligatorio');
                return false;
            }

            // Validar teléfono (solo si se proporcionó)
            if (telefono !== '' && !/^[0-9]{10}$/.test(telefono)) {
                alert('❌ El teléfono debe tener 10 dígitos numéricos');
                return false;
            }

            // Validar correo electrónico (solo si se proporcionó)
            if (correo !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
                alert('❌ Ingrese un correo electrónico válido');
                return false;
            }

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
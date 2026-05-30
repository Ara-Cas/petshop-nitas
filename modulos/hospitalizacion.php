<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloVeterinario(); // admin y veterinario

    $rol_usuario = $_SESSION['rol'];

    // Admin y veterinario ven TODAS las hospitalizaciones ==========

    // Mascotas para buscador
    $mascotas_existentes = $conn->query("
    SELECT m.id_mascota, m.nombre, c.nombre as dueno
    FROM Mascota m
    JOIN Cliente c ON m.id_cliente = c.id_cliente
    WHERE m.activo = 1
    ORDER BY m.nombre
");

    // Veterinarios
    $veterinarios = $conn->query("SELECT id_veterinario, nombre FROM Veterinario WHERE activo = 1 ORDER BY nombre");

    //Pacientes activos
    $activos = $conn->query("
    SELECT h.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
    FROM Hospitalizacion h
    JOIN Mascota m ON h.id_mascota = m.id_mascota
    JOIN Veterinario v ON h.id_veterinario = v.id_veterinario
    WHERE h.estado = 'Activo'
    ORDER BY h.id_hosp DESC
");

    // Historial
    $historial = $conn->query("
    SELECT h.*, m.nombre as mascota_nombre, v.nombre as vet_nombre
    FROM Hospitalizacion h
    JOIN Mascota m ON h.id_mascota = m.id_mascota
    JOIN Veterinario v ON h.id_veterinario = v.id_veterinario
    WHERE h.estado = 'Dado de Alta'
    ORDER BY h.fecha_alta DESC LIMIT 20
");

    // Estadísticas
    $activos_count = $conn->query("SELECT COUNT(*) as total FROM Hospitalizacion WHERE estado = 'Activo'")->fetch_assoc()['total'];
    $altas_mes     = $conn->query("SELECT COUNT(*) as total FROM Hospitalizacion WHERE estado = 'Dado de Alta' AND MONTH(fecha_alta) = MONTH(CURDATE())")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Hospitalización - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-hospitalizacion {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-hosp-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .stat-hosp-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        .stat-hosp-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .stat-hosp-card.activos { border-top: 4px solid #E76F51; }
        .stat-hosp-card.altas { border-top: 4px solid #2A9D8F; }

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
        .estado-activo {
            background: #fee;
            color: #E76F51;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        .estado-alta {
            background: #d4edda;
            color: #155724;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        /* Buscador */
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
        #buscar_mascota:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(0,188,212,0.2);
        }
        .mascota-seleccionada-card {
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

        @media (max-width: 768px) {
            .stats-hospitalizacion { grid-template-columns: 1fr; }
            .actions { flex-direction: column; align-items: center; }
            .mascota-seleccionada-card { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
    <?php $menu_items = getMenuItems(); ?>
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
            <h1><i class="fas fa-hospital-user"></i> Gestión de Hospitalización</h1>
            <?php if (in_array($rol_usuario, ['admin', 'veterinario'])): ?>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nuevo Ingreso</button>
            <?php endif; ?>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-hospitalizacion">
            <div class="stat-hosp-card activos">
                <h3><?php echo $activos_count; ?></h3>
                <p><i class="fas fa-heartbeat"></i> Pacientes Hospitalizados</p>
            </div>
            <div class="stat-hosp-card altas">
                <h3><?php echo $altas_mes; ?></h3>
                <p><i class="fas fa-check-circle"></i> Altas este mes</p>
            </div>
        </div>

        <!-- Formulario nuevo ingreso -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-procedures"></i> Registrar Hospitalización</h3>
                <form action="../actions/registrar_hospitalizacion.php" method="POST" id="hospForm" onsubmit="return validarFormulario()">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="required">Buscar Mascota</label>
                            <input type="text" id="buscar_mascota" class="form-control" placeholder="Escriba nombre de mascota o dueño..." autocomplete="off">
                            <small><i class="fas fa-search"></i> Busque por nombre de mascota o nombre del dueño</small>
                            <div id="resultadosBusqueda" style="display: none; margin-top: 10px; border: 1px solid var(--gray); border-radius: 12px; max-height: 250px; overflow-y: auto; background: white;">
                                <table style="width: 100%;"><tbody id="resultadosLista"></tbody></table>
                            </div>
                            <input type="hidden" name="id_mascota" id="id_mascota" value="">
                            <div id="noResultadosMsg" style="display: none; margin-top: 10px; padding: 10px; background: #FFF3CD; border-radius: 8px; color: #856404;">
                                <i class="fas fa-exclamation-triangle"></i> No se encontraron mascotas.
                            </div>
                        </div>
                        <div id="mascotaSeleccionada" style="display: none;">
                            <div class="mascota-seleccionada-card">
                                <div><i class="fas fa-paw" style="color: var(--primary);"></i> <strong><span id="mascotaSeleccionadaNombre"></span></strong><br><small><i class="fas fa-user"></i> Dueño: <span id="mascotaSeleccionadaDueno"></span></small></div>
                                <button type="button" class="btn btn-small btn-secondary" onclick="limpiarSeleccion()"><i class="fas fa-times"></i> Cambiar mascota</button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Veterinario *</label>
                            <select name="id_veterinario" id="id_veterinario" required>
                                <option value="">Seleccionar veterinario</option>
                                <?php $veterinarios->data_seek(0);while ($v = $veterinarios->fetch_assoc()): ?>
                                    <option value="<?php echo $v['id_veterinario']; ?>">👨‍⚕️ <?php echo htmlspecialchars($v['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Fecha Ingreso *</label>
                            <input type="date" name="fecha_ingreso" id="fecha_ingreso" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Motivo *</label>
                            <textarea name="motivo" id="motivo" rows="3" required maxlength="500" placeholder="Ej: Cirugía, enfermedad, observación..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>Tratamiento Inicial</label>
                            <textarea name="tratamiento" id="tratamiento" rows="3" maxlength="500" placeholder="Medicamentos, cuidados, etc."></textarea>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Ingreso</button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla pacientes activos -->
        <div class="table-container">
            <h3><i class="fas fa-heartbeat"></i> Pacientes Hospitalizados <span style="background:#E76F51; color:white; padding:2px 8px; border-radius:20px; font-size:12px;"><?php echo $activos->num_rows; ?> activos</span></h3>
            <?php if ($activos->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead><tr><th>Mascota</th><th>Veterinario</th><th>Ingreso</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php while ($h = $activos->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($h['mascota_nombre']); ?></strong></td>
                            <td><i class="fas fa-user-md"></i> <?php echo htmlspecialchars($h['vet_nombre']); ?></td>
                            <td><i class="fas fa-calendar-plus"></i> <?php echo date('d/m/Y', strtotime($h['fecha_ingreso'])); ?></td>
                            <td><?php echo htmlspecialchars(substr($h['motivo'], 0, 50)) . (strlen($h['motivo']) > 50 ? '...' : ''); ?></td>
                            <td><span class="estado-activo"><i class="fas fa-heartbeat"></i> Activo</span></td>
                            <td class="actions">
                                <?php if (in_array($rol_usuario, ['admin', 'veterinario'])): ?>
                                <a href="../actions/dar_alta.php?id=<?php echo $h['id_hosp']; ?>" class="btn btn-small btn-success" onclick="return confirmarAlta('<?php echo htmlspecialchars($h['mascota_nombre']); ?>')"><i class="fas fa-check-circle"></i> Dar Alta</a>
                                <?php endif; ?>
                                <?php if ($rol_usuario == 'admin'): ?>
                                <button class="btn btn-small btn-danger" onclick="eliminarHosp(<?php echo $h['id_hosp']; ?>, '<?php echo htmlspecialchars($h['mascota_nombre']); ?>')"><i class="fas fa-trash-alt"></i> Eliminar</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">No hay pacientes hospitalizados actualmente</div>
            <?php endif; ?>
        </div>

        <!-- Tabla historial -->
        <div class="table-container">
            <h3><i class="fas fa-history"></i> Historial de Hospitalizaciones</h3>
            <?php if ($historial->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead><tr style="background: #1E6F5C; color: white;"><th>Mascota</th><th>Veterinario</th><th>Fecha Ingreso</th><th>Fecha Alta</th><th>Motivo</th><th>Tratamiento</th></tr></thead>
                    <tbody>
                        <?php while ($h = $historial->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($h['mascota_nombre']); ?></strong></td>
                            <td><i class="fas fa-user-md"></i> <?php echo htmlspecialchars($h['vet_nombre']); ?></td>
                            <td><i class="fas fa-calendar-plus"></i> <?php echo date('d/m/Y', strtotime($h['fecha_ingreso'])); ?></td>
                            <td><i class="fas fa-calendar-check"></i> <?php echo $h['fecha_alta'] ? date('d/m/Y', strtotime($h['fecha_alta'])) : '—'; ?></td>
                            <td><?php echo htmlspecialchars(substr($h['motivo'], 0, 40)) . (strlen($h['motivo']) > 40 ? '...' : ''); ?></td>
                            <td><?php echo htmlspecialchars(substr($h['tratamiento'], 0, 40)) . (strlen($h['tratamiento']) > 40 ? '...' : ''); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">No hay hospitalizaciones finalizadas registradas</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const mascotasData = <?php
                                 $mascotas_js = [];
                                 $mascotas_existentes->data_seek(0);
                                 while ($m = $mascotas_existentes->fetch_assoc()) {
                                     $mascotas_js[] = ['id' => $m['id_mascota'], 'nombre' => $m['nombre'], 'dueno' => $m['dueno']];
                                 }
                             echo json_encode($mascotas_js);
                             ?>;

        let timeoutBusqueda;
        const busquedaInput = document.getElementById('buscar_mascota');
        const resultadosDiv = document.getElementById('resultadosBusqueda');
        const resultadosLista = document.getElementById('resultadosLista');
        const noResultadosMsg = document.getElementById('noResultadosMsg');
        const mascotaSeleccionadaDiv = document.getElementById('mascotaSeleccionada');
        const idMascotaHidden = document.getElementById('id_mascota');

        function filtrarMascotas(termino) {
            if (!termino || termino.length < 2) return [];
            termino = termino.toLowerCase();
            return mascotasData.filter(m => m.nombre.toLowerCase().includes(termino) || m.dueno.toLowerCase().includes(termino));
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
            resultados.forEach(m => {
                const row = document.createElement('tr');
                row.innerHTML = `<td onclick="seleccionarMascota(${m.id}, '${m.nombre.replace(/'/g, "\\'")}', '${m.dueno.replace(/'/g, "\\'")}')"><strong>🐾 ${m.nombre}</strong><br><small>👤 Dueño: ${m.dueno}</small></td>`;
                resultadosLista.appendChild(row);
            });
        }

        function seleccionarMascota(id, nombre, dueno) {
            idMascotaHidden.value = id;
            document.getElementById('mascotaSeleccionadaNombre').innerHTML = nombre;
            document.getElementById('mascotaSeleccionadaDueno').innerHTML = dueno;
            busquedaInput.style.display = 'none';
            resultadosDiv.style.display = 'none';
            noResultadosMsg.style.display = 'none';
            mascotaSeleccionadaDiv.style.display = 'block';
        }

        function limpiarSeleccion() {
            idMascotaHidden.value = '';
            busquedaInput.value = '';
            busquedaInput.style.display = 'block';
            mascotaSeleccionadaDiv.style.display = 'none';
            resultadosDiv.style.display = 'none';
            busquedaInput.focus();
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
                    const resultados = filtrarMascotas(termino);
                    mostrarResultados(resultados);
                }, 300);
            });
            document.addEventListener('click', function(e) {
                if (!busquedaInput.contains(e.target) && !resultadosDiv.contains(e.target)) resultadosDiv.style.display = 'none';
            });
        }

        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.getElementById('fecha_ingreso').value = new Date().toISOString().split('T')[0];
                limpiarSeleccion();
            } else {
                form.style.display = 'none';
                limpiarSeleccion();
            }
        }

        function confirmarAlta(nombreMascota) {
            return confirm(`✅ ¿Dar de alta a "${nombreMascota}"?\n\nEsto registrará la fecha de salida del paciente.`);
        }

        function eliminarHosp(id, nombre) {
            if (confirm(`⚠️ ¿Eliminar la hospitalización de "${nombre}"?\n\nEsta acción NO se puede deshacer.`)) {
                window.location.href = '../actions/eliminar.php?tabla=Hospitalizacion&id=' + id;
            }
        }

        function validarFormulario() {
            const idMascota = document.getElementById('id_mascota').value;
            const veterinario = document.getElementById('id_veterinario').value;
            const motivo = document.getElementById('motivo').value.trim();
            const fechaIngreso = document.getElementById('fecha_ingreso').value;
            if (!idMascota) { alert('❌ Seleccione una mascota'); return false; }
            if (!veterinario) { alert('❌ Seleccione un veterinario'); return false; }
            if (!motivo) { alert('❌ Ingrese el motivo'); return false; }
            if (!fechaIngreso) { alert('❌ Ingrese la fecha'); return false; }
            return true;
        }

        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => { alert.style.opacity = '0'; setTimeout(() => alert.remove(), 500); }, 5000);
            });
        }, 100);
    </script>
</body>
</html>
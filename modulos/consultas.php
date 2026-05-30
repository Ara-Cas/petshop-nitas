<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloVeterinario(); // admin y veterinario

    $fecha_actual = date('Y-m-d');
    $rol_usuario  = $_SESSION['rol'];

    $consultas = $conn->query("
    SELECT
        con.*,
        c.id_cita,
        m.nombre AS mascota_nombre,
        v.nombre AS vet_nombre,
        con.tipo_consulta AS tipo
    FROM Consulta con
    LEFT JOIN Cita c ON con.id_cita = c.id_cita
    LEFT JOIN Mascota m ON con.id_mascota = m.id_mascota
    LEFT JOIN Veterinario v ON con.id_veterinario = v.id_veterinario
    ORDER BY con.id_consulta DESC
");

    // Obtener citas pendientes
    $citas_pendientes = $conn->query("
    SELECT
        c.id_cita,
        m.nombre AS mascota_nombre,
        m.id_mascota,
        v.nombre AS vet_nombre,
        v.id_veterinario AS vet_id,
        c.fecha,
        c.hora,
        c.motivo,
        cl.nombre AS cliente_nombre
    FROM Cita c
    JOIN Mascota m ON c.id_mascota = m.id_mascota
    JOIN Veterinario v ON c.id_veterinario = v.id_veterinario
    JOIN Cliente cl ON m.id_cliente = cl.id_cliente
    WHERE c.estado = 'Confirmada'
    ORDER BY c.fecha ASC, c.hora ASC
");

    // Veterinarios
    $veterinarios = $conn->query("
    SELECT id_veterinario, nombre
    FROM Veterinario
    WHERE activo = 1
    ORDER BY nombre
");

    // Mascotas para buscador
    $mascotas_existentes = $conn->query("
    SELECT
        m.id_mascota,
        m.nombre,
        c.nombre AS dueno
    FROM Mascota m
    JOIN Cliente c ON m.id_cliente = c.id_cliente
    WHERE m.activo = 1
    ORDER BY m.nombre
");

    // Estadisticas
    $consultas_mes = $conn->query("
    SELECT COUNT(*) AS total
    FROM Consulta
    WHERE MONTH(fecha) = MONTH(CURDATE())
    AND YEAR(fecha) = YEAR(CURDATE())
")->fetch_assoc()['total'];

    $emergencias_mes = $conn->query("
    SELECT COUNT(*) AS total
    FROM Consulta
    WHERE MONTH(fecha) = MONTH(CURDATE())
    AND YEAR(fecha) = YEAR(CURDATE())
    AND tipo_consulta = 'EMERGENCIA'
")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Consultas - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .stats-consultas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-consulta-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }

        .stat-consulta-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .stat-consulta-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }

        .stat-consulta-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }

        .stat-consulta-card.total {
            border-top: 4px solid var(--primary);
        }

        .stat-consulta-card.emergencias {
            border-top: 4px solid #E76F51;
        }

        .stat-consulta-card.programadas {
            border-top: 4px solid #2A9D8F;
        }

        .emergencia-section {
            background: #FFF8F0;
            border-left: 4px solid #E76F51;
            padding: 15px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .toggle-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .toggle-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid var(--gray);
            background: white;
            border-radius: 12px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }

        .toggle-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .cita-seleccionada-card {
            background: #E8F5E9;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
            display: none;
        }

        .info-row {
            display: flex;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .info-label {
            width: 120px;
            font-weight: bold;
            color: #555;
        }

        .info-value {
            flex: 1;
            color: #333;
        }

        .data-table {
            min-width: 800px;
        }

        .data-table td,
        .data-table th {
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

        .required:after {
            content: " *";
            color: #E76F51;
        }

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

        .badge-emergencia {
            background-color: #E76F51;
            color: white;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            display: inline-block;
            font-weight: bold;
        }

        .badge-programada {
            background-color: #2A9D8F;
            color: white;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            display: inline-block;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .stats-consultas {
                grid-template-columns: 1fr;
            }

            .toggle-group {
                flex-direction: column;
            }

            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }

            .actions {
                flex-direction: column;
                align-items: center;
            }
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
                <a href="<?php echo $item['url']; ?>"
                   class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == basename($item['url']) ? 'active' : ''; ?>">
                    <i class="<?php echo $item['icono']; ?>"></i>
                    <span><?php echo $item['nombre']; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-stethoscope"></i> Historial de Consultas</h1>

            <?php if (in_array($rol_usuario, ['admin', 'veterinario'])): ?>
                <button class="btn btn-primary" onclick="toggleForm()">
                    <i class="fas fa-plus"></i> Nueva Consulta
                </button>
            <?php endif; ?>
        </div>

        <?php echo mostrarMensajes(); ?>

        <div class="stats-consultas">
            <div class="stat-consulta-card total">
                <h3><?php echo $consultas_mes; ?></h3>
                <p><i class="fas fa-calendar-alt"></i> Consultas este mes</p>
            </div>

            <div class="stat-consulta-card emergencias">
                <h3><?php echo $emergencias_mes; ?></h3>
                <p><i class="fas fa-ambulance"></i> Emergencias</p>
            </div>

            <div class="stat-consulta-card programadas">
                <h3><?php echo $consultas_mes - $emergencias_mes; ?></h3>
                <p><i class="fas fa-calendar-check"></i> Programadas</p>
            </div>
        </div>

        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-notes-medical"></i> Registrar Consulta</h3>

                <form action="../actions/registrar_consulta.php" method="POST" id="consultaForm" onsubmit="return validarConsulta()">
                    <input type="hidden" name="tipo_consulta" id="tipo_consulta" value="EMERGENCIA">

                    <div class="toggle-group">
                        <div type="button" class="toggle-btn" id="btnCita" onclick="seleccionarTipo('cita')">
                            <i class="fas fa-calendar-check"></i> Con Cita Programada
                        </div>

                        <div type="button" class="toggle-btn active" id="btnEmergencia" onclick="seleccionarTipo('emergencia')">
                            <i class="fas fa-ambulance"></i> Emergencia / Sin Cita
                        </div>
                    </div>

                    <div id="seccionCita" style="display: none;">
                        <div class="form-group">
                            <label class="required">Seleccionar Cita</label>

                            <select name="id_cita" id="id_cita" class="form-control">
                                <option value="">-- Seleccione una cita --</option>

                                <?php
                                    $citas_pendientes->data_seek(0);
                                    while ($c = $citas_pendientes->fetch_assoc()):
                                        $fecha_formateada = date('d/m/Y', strtotime($c['fecha']));
                                        $hora_formateada  = date('g:i A', strtotime($c['hora']));
                                ?>
                                    <option value="<?php echo $c['id_cita']; ?>"
                                            data-mascota-id="<?php echo $c['id_mascota']; ?>"
                                            data-mascota-nombre="<?php echo htmlspecialchars($c['mascota_nombre']); ?>"
                                            data-veterinario-id="<?php echo $c['vet_id']; ?>"
                                            data-veterinario-nombre="<?php echo htmlspecialchars($c['vet_nombre']); ?>"
                                            data-fecha="<?php echo $c['fecha']; ?>"
                                            data-hora="<?php echo $c['hora']; ?>"
                                            data-cliente="<?php echo htmlspecialchars($c['cliente_nombre']); ?>"
                                            data-motivo="<?php echo htmlspecialchars($c['motivo']); ?>">
                                        <?php
                                                echo htmlspecialchars($c['mascota_nombre']) . ' - ' .
                                                htmlspecialchars($c['vet_nombre']) .
                                                    ' (' . $fecha_formateada . ' ' . $hora_formateada . ')';
                                        ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div id="citaInfoCard" class="cita-seleccionada-card">
                            <h4><i class="fas fa-info-circle"></i> Información de la cita</h4>

                            <div class="info-row">
                                <div class="info-label">🐾 Mascota:</div>
                                <div class="info-value" id="infoMascota">-</div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">👤 Propietario:</div>
                                <div class="info-value" id="infoCliente">-</div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">👨‍⚕️ Veterinario:</div>
                                <div class="info-value" id="infoVeterinario">-</div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">📅 Fecha/Hora:</div>
                                <div class="info-value" id="infoFechaHora">-</div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">📝 Motivo:</div>
                                <div class="info-value" id="infoMotivo">-</div>
                            </div>
                        </div>
                    </div>

                    <div id="seccionEmergencia">
                        <div class="emergencia-section">
                            <h4><i class="fas fa-exclamation-triangle"></i> Emergencia - Paciente sin cita previa</h4>

                            <div class="form-group">
                                <label>¿El paciente ya está registrado?</label>

                                <select id="paciente_tipo" name="paciente_tipo" class="form-control" onchange="togglePacienteForm()">
                                    <option value="existente">Sí, ya está registrado</option>
                                    <option value="nuevo">No, registrar nuevo paciente</option>
                                </select>

                                <small>
                                    <i class="fas fa-info-circle"></i> Si selecciona "No", se creará automáticamente el cliente y la mascota
                                </small>
                            </div>

                            <div id="pacienteExistente">
                                <div class="form-group">
                                    <label class="required">Buscar Mascota</label>

                                    <input type="text" id="buscar_mascota" class="form-control" placeholder="Escriba nombre de mascota o dueño..." autocomplete="off">

                                    <small>
                                        <i class="fas fa-search"></i> Busque por nombre de mascota o nombre del dueño
                                    </small>

                                    <div id="resultadosBusqueda" style="display: none; margin-top: 10px; border: 1px solid var(--gray); border-radius: 12px; max-height: 250px; overflow-y: auto; background: white;">
                                        <table style="width: 100%;">
                                            <tbody id="resultadosLista"></tbody>
                                        </table>
                                    </div>

                                    <input type="hidden" name="id_mascota_emergencia" id="id_mascota_emergencia" value="">

                                    <div id="noResultadosMsg" style="display: none; margin-top: 10px; padding: 10px; background: #FFF3CD; border-radius: 8px; color: #856404;">
                                        <i class="fas fa-exclamation-triangle"></i> No se encontraron mascotas.
                                        <button type="button" class="btn btn-small" onclick="cambiarANuevo()" style="margin-left: 10px;">
                                            Registrar nueva
                                        </button>
                                    </div>
                                </div>

                                <div id="mascotaSeleccionada" style="display: none;">
                                    <div class="mascota-seleccionada-card">
                                        <div>
                                            <i class="fas fa-paw" style="color: var(--primary);"></i>
                                            <strong><span id="mascotaSeleccionadaNombre"></span></strong>
                                            <br>
                                            <small>
                                                <i class="fas fa-user"></i> Dueño: <span id="mascotaSeleccionadaDueno"></span>
                                            </small>
                                        </div>

                                        <button type="button" class="btn btn-small btn-secondary" onclick="limpiarSeleccion()">
                                            <i class="fas fa-times"></i> Cambiar mascota
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div id="pacienteNuevo" style="display: none;">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Al registrar la consulta, se creará automáticamente el cliente y la mascota
                                </div>

                                <div class="form-group">
                                    <label class="required">Nombre de la Mascota</label>
                                    <input type="text" name="nueva_mascota_nombre" id="nueva_mascota_nombre" class="form-control" maxlength="50">
                                </div>

                                <div class="form-group">
                                    <label class="required">Especie</label>
                                    <select name="nueva_mascota_especie" id="nueva_mascota_especie" class="form-control">
                                        <option value="">Seleccionar</option>
                                        <option value="Perro">Perro</option>
                                        <option value="Gato">Gato</option>
                                        <option value="Ave">Ave</option>
                                        <option value="Roedor">Roedor</option>
                                        <option value="Reptil">Reptil</option>
                                        <option value="Otro">Otro</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="required">Nombre del Dueño</label>
                                    <input type="text" name="nuevo_dueno_nombre" id="nuevo_dueno_nombre" class="form-control" maxlength="100">
                                </div>

                                <div class="form-group">
                                    <label class="required">Teléfono del Dueño</label>
                                    <input type="tel" name="nuevo_dueno_telefono" id="nuevo_dueno_telefono" class="form-control" maxlength="10" pattern="[0-9]{10}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="required">Veterinario</label>

                        <select name="id_veterinario" id="id_veterinario" class="form-control" required>
                            <option value="">-- Seleccionar veterinario --</option>

                            <?php
                                $veterinarios->data_seek(0);
                                while ($v = $veterinarios->fetch_assoc()):
                            ?>
                                <option value="<?php echo $v['id_veterinario']; ?>">
                                    <?php echo htmlspecialchars($v['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="required">Fecha</label>
                        <input type="date" name="fecha" id="fecha" value="<?php echo $fecha_actual; ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="required">Diagnóstico</label>
                        <textarea name="diagnostico" id="diagnostico" rows="3" class="form-control" required maxlength="500"></textarea>
                    </div>

                    <div class="form-group">
                        <label class="required">Tratamiento</label>
                        <textarea name="tratamiento" id="tratamiento" rows="3" class="form-control" required maxlength="500"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Observaciones</label>
                        <textarea name="observaciones" id="observaciones" rows="2" class="form-control" maxlength="500"></textarea>
                    </div>

                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Registrar Consulta
                        </button>

                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3><i class="fas fa-history"></i> Historial de Consultas</h3>

            <?php if ($consultas->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Mascota</th>
                                <th>Veterinario</th>
                                <th>Diagnóstico</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php while ($consulta = $consultas->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $consulta['id_consulta']; ?></td>

                                    <td>
                                        <?php echo date('d/m/Y', strtotime($consulta['fecha'])); ?>
                                    </td>

                                    <td>
                                        <?php if (trim(strtoupper($consulta['tipo'])) === 'EMERGENCIA'): ?>
                                            <span class="badge-emergencia">🚨 Emergencia</span>
                                        <?php else: ?>
                                            <span class="badge-programada">📅 Programada</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($consulta['mascota_nombre'] ?? '—'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($consulta['vet_nombre'] ?? '—'); ?>
                                    </td>

                                    <td>
                                        <?php
                                            echo strlen($consulta['diagnostico']) > 50
                                                ? htmlspecialchars(substr($consulta['diagnostico'], 0, 50)) . '...'
                                                : htmlspecialchars($consulta['diagnostico']);
                                        ?>
                                    </td>

                                    <td class="actions">
                                        <?php if (in_array($rol_usuario, ['admin', 'veterinario'])): ?>
                                            <a href="../actions/generar_receta.php?id_consulta=<?php echo $consulta['id_consulta']; ?>"
                                               target="_blank"
                                               class="btn btn-small btn-primary">
                                                <i class="fas fa-file-pdf"></i> Receta
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($rol_usuario == 'admin'): ?>
                                            <button class="btn btn-small btn-danger" onclick="eliminarConsulta(<?php echo $consulta['id_consulta']; ?>)">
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
                    No hay consultas registradas<br>

                    <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">
                        Registrar primera consulta
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const mascotasData = <?php
                                 $mascotas_js = [];
                                 $mascotas_existentes->data_seek(0);

                                 while ($m = $mascotas_existentes->fetch_assoc()) {
                                     $mascotas_js[] = [
                                         'id'     => $m['id_mascota'],
                                         'nombre' => $m['nombre'],
                                         'dueno'  => $m['dueno'],
                                     ];
                                 }

                             echo json_encode($mascotas_js);
                             ?>;

        let timeoutBusqueda;

        const busquedaInput = document.getElementById('buscar_mascota');
        const resultadosDiv = document.getElementById('resultadosBusqueda');
        const resultadosLista = document.getElementById('resultadosLista');
        const noResultadosMsg = document.getElementById('noResultadosMsg');
        const mascotaSeleccionadaDiv = document.getElementById('mascotaSeleccionada');
        const idMascotaHidden = document.getElementById('id_mascota_emergencia');

        function filtrarMascotas(termino) {
            if (!termino || termino.length < 2) {
                return [];
            }

            termino = termino.toLowerCase();

            return mascotasData.filter(m =>
                m.nombre.toLowerCase().includes(termino) ||
                m.dueno.toLowerCase().includes(termino)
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

            resultados.forEach(m => {
                const row = document.createElement('tr');

                row.innerHTML = `
                    <td onclick="seleccionarMascota(${m.id}, '${m.nombre.replace(/'/g, "\\'")}', '${m.dueno.replace(/'/g, "\\'")}')">
                        <strong>🐾 ${m.nombre}</strong><br>
                        <small>👤 Dueño: ${m.dueno}</small>
                    </td>
                `;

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

        function cambiarANuevo() {
            document.getElementById('paciente_tipo').value = 'nuevo';
            togglePacienteForm();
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
                if (!busquedaInput.contains(e.target) && !resultadosDiv.contains(e.target)) {
                    resultadosDiv.style.display = 'none';
                }
            });
        }

        function toggleForm() {
            const form = document.getElementById('formContainer');

            if (form.style.display === 'none') {
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.style.display = 'none';

                document.getElementById('consultaForm').reset();
                document.getElementById('tipo_consulta').value = 'EMERGENCIA';
                document.getElementById('seccionCita').style.display = 'none';
                // ========== CORRECCIÓN: seccionEmergency -> seccionEmergencia ==========
                document.getElementById('seccionEmergencia').style.display = 'block';
                document.getElementById('btnCita').classList.remove('active');
                document.getElementById('btnEmergencia').classList.add('active');
                document.getElementById('citaInfoCard').style.display = 'none';
                document.getElementById('fecha').value = '<?php echo $fecha_actual; ?>';

                limpiarSeleccion();
            }
        }

        function seleccionarTipo(tipo) {
            const btnCita = document.getElementById('btnCita');
            const btnEmergencia = document.getElementById('btnEmergencia');
            const seccionCita = document.getElementById('seccionCita');
            const seccionEmergencia = document.getElementById('seccionEmergencia');
            const tipoInput = document.getElementById('tipo_consulta');

            if (tipo === 'cita') {
                btnCita.classList.add('active');
                btnEmergencia.classList.remove('active');
                seccionCita.style.display = 'block';
                seccionEmergencia.style.display = 'none';
                tipoInput.value = 'CITA';

                document.getElementById('id_cita').required = true;
            } else {
                btnCita.classList.remove('active');
                btnEmergencia.classList.add('active');
                seccionCita.style.display = 'none';
                seccionEmergencia.style.display = 'block';
                tipoInput.value = 'EMERGENCIA';

                document.getElementById('id_cita').required = false;
                actualizarRequiredEmergencia();
            }

            document.getElementById('citaInfoCard').style.display = 'none';
        }

        document.getElementById('id_cita')?.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            const infoCard = document.getElementById('citaInfoCard');

            if (selected.value) {
                document.getElementById('infoMascota').innerHTML = `<strong>${selected.dataset.mascotaNombre || '-'}</strong>`;
                document.getElementById('infoCliente').innerHTML = selected.dataset.cliente || '-';
                document.getElementById('infoVeterinario').innerHTML = selected.dataset.veterinarioNombre || '-';

                const fecha = selected.dataset.fecha || '';
                const hora = selected.dataset.hora || '';

                document.getElementById('infoFechaHora').innerHTML = `
                    ${fecha ? fecha.split('-').reverse().join('/') : '-'} -
                    ${hora ? hora.substring(0,5) : '-'} hrs
                `;

                document.getElementById('infoMotivo').innerHTML = selected.dataset.motivo || 'No especificado';

                infoCard.style.display = 'block';

                if (selected.dataset.veterinarioId) {
                    document.getElementById('id_veterinario').value = selected.dataset.veterinarioId;
                }

                if (selected.dataset.fecha) {
                    document.getElementById('fecha').value = selected.dataset.fecha;
                }

            } else {
                infoCard.style.display = 'none';
            }
        });

        function togglePacienteForm() {
            const pacienteTipo = document.getElementById('paciente_tipo').value;
            const pacienteExistente = document.getElementById('pacienteExistente');
            const pacienteNuevo = document.getElementById('pacienteNuevo');

            if (pacienteTipo === 'existente') {
                pacienteExistente.style.display = 'block';
                pacienteNuevo.style.display = 'none';
            } else {
                pacienteExistente.style.display = 'none';
                pacienteNuevo.style.display = 'block';
            }

            actualizarRequiredEmergencia();
        }

        function actualizarRequiredEmergencia() {
            const pacienteTipo = document.getElementById('paciente_tipo').value;

            const idMascota = document.getElementById('id_mascota_emergencia');
            const nuevaMascota = document.getElementById('nueva_mascota_nombre');
            const nuevaEspecie = document.getElementById('nueva_mascota_especie');
            const nuevoDueno = document.getElementById('nuevo_dueno_nombre');
            const nuevoTelefono = document.getElementById('nuevo_dueno_telefono');

            if (pacienteTipo === 'existente') {
                idMascota.required = true;

                nuevaMascota.required = false;
                nuevaEspecie.required = false;
                nuevoDueno.required = false;
                nuevoTelefono.required = false;
            } else {
                idMascota.required = false;

                nuevaMascota.required = true;
                nuevaEspecie.required = true;
                nuevoDueno.required = true;
                nuevoTelefono.required = true;
            }
        }


        function validarConsulta() {
            const tipo = document.getElementById('tipo_consulta').value;
            const diagnostico = document.getElementById('diagnostico').value.trim();
            const tratamiento = document.getElementById('tratamiento').value.trim();

            if (diagnostico === '') {
                alert('❌ El diagnóstico es obligatorio');
                return false;
            }

            if (tratamiento === '') {
                alert('❌ El tratamiento es obligatorio');
                return false;
            }

            // Validamos correctamente usando la constante en MAYÚSCULAS
            if (tipo === 'CITA') {
                if (!document.getElementById('id_cita').value) {
                    alert('❌ Debe seleccionar una cita');
                    return false;
                }
            } else if (tipo === 'EMERGENCIA') {
                const pacienteTipo = document.getElementById('paciente_tipo').value;

                if (pacienteTipo === 'existente') {
                    if (!document.getElementById('id_mascota_emergencia').value) {
                        alert('❌ Debe seleccionar una mascota');
                        return false;
                    }
                } else {
                    if (!document.getElementById('nueva_mascota_nombre').value.trim()) {
                        alert('❌ Ingrese el nombre de la mascota');
                        return false;
                    }

                    if (!document.getElementById('nueva_mascota_especie').value) {
                        alert('❌ Seleccione la especie');
                        return false;
                    }

                    if (!document.getElementById('nuevo_dueno_nombre').value.trim()) {
                        alert('❌ Ingrese el nombre del dueño');
                        return false;
                    }

                    if (!/^[0-9]{10}$/.test(document.getElementById('nuevo_dueno_telefono').value)) {
                        alert('❌ Teléfono inválido (10 dígitos)');
                        return false;
                    }
                }
            }

            return true;
        }

        function eliminarConsulta(id) {
            if (confirm('⚠️ ¿Eliminar esta consulta?')) {
                window.location.href = '../actions/eliminar.php?tabla=Consulta&id=' + id;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            seleccionarTipo('emergencia');
            togglePacienteForm();
        });

        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });
        }, 100);
    </script>
</body>
</html>
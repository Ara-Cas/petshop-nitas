<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloRecepcionista(); // Solo admin y recepcionista pueden acceder

    // Obtener parámetro de cliente_id si viene de clientes.php
    $cliente_filtro = isset($_GET['cliente_id']) ? intval($_GET['cliente_id']) : 0;

    // Consulta segura para mascotas
    if ($cliente_filtro > 0) {
    $stmt = $conn->prepare("
        SELECT m.*, c.nombre as dueno
        FROM Mascota m
        JOIN Cliente c ON m.id_cliente = c.id_cliente
        WHERE m.activo = 1 AND m.id_cliente = ?
        ORDER BY m.id_mascota DESC
    ");
    $stmt->bind_param("i", $cliente_filtro);
    $stmt->execute();
    $mascotas = $stmt->get_result();
    } else {
    $stmt = $conn->prepare("
        SELECT m.*, c.nombre as dueno
        FROM Mascota m
        JOIN Cliente c ON m.id_cliente = c.id_cliente
        WHERE m.activo = 1
        ORDER BY m.id_mascota DESC
    ");
    $stmt->execute();
    $mascotas = $stmt->get_result();
    }

    // Obtener TODOS los clientes activos para el buscador
    $clientes_stmt = $conn->prepare("SELECT id_cliente, nombre, telefono, correo FROM Cliente WHERE activo = 1 ORDER BY nombre");
    $clientes_stmt->execute();
    $clientes_result = $clientes_stmt->get_result();
    $clientes_array  = [];
    while ($cli = $clientes_result->fetch_assoc()) {
    $clientes_array[] = $cli;
    }

    // Obtener estadísticas
    $total_mascotas = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1")->fetch_assoc()['total'];
    $total_perros   = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1 AND especie = 'Perro'")->fetch_assoc()['total'];
    $total_gatos    = $conn->query("SELECT COUNT(*) as total FROM Mascota WHERE activo = 1 AND especie = 'Gato'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Mascotas - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .stats-mascotas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-mascota-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-mascota-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-mascota-card h3 {
            font-size: 32px;
            margin: 0;
            color: var(--primary);
        }
        .stat-mascota-card p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .foto-mascota {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--primary);
            cursor: pointer;
            transition: transform 0.3s;
        }
        .foto-mascota:hover {
            transform: scale(1.1);
        }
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
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
            cursor: pointer;
        }
        .modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            margin-top: 50px;
            border-radius: 10px;
        }
        .close-modal {
            position: absolute;
            top: 20px;
            right: 35px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-modal:hover {
            color: var(--danger);
        }
        .edit-modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
        }
        .edit-modal-content {
            background: white;
            margin: 30px auto;
            padding: 25px;
            width: 90%;
            max-width: 700px;
            border-radius: 24px;
            position: relative;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .current-photo {
            text-align: center;
            margin-bottom: 15px;
        }
        .current-photo img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary);
        }
        .data-table {
            min-width: 800px;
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

        /* Estilos para el buscador de clientes */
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
        .cliente-seleccionado-card {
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

        @media (max-width: 768px) {
            .stats-mascotas {
                grid-template-columns: 1fr 1fr;
            }
            .actions {
                flex-direction: column;
                align-items: center;
            }
        }
        @media (max-width: 480px) {
            .stats-mascotas {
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
            <h1><i class="fas fa-dog"></i> Gestión de Mascotas</h1>
            <button class="btn btn-primary" onclick="toggleForm()"><i class="fas fa-plus"></i> Nueva Mascota</button>
        </div>

        <?php echo mostrarMensajes(); ?>

        <?php if ($cliente_filtro > 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-filter"></i> Mostrando mascotas del cliente seleccionado
            <a href="mascotas.php" class="btn btn-small btn-secondary" style="margin-left: 10px;">Limpiar filtro</a>
        </div>
        <?php endif; ?>

        <div class="stats-mascotas">
            <div class="stat-mascota-card">
                <h3><?php echo $total_mascotas; ?></h3>
                <p><i class="fas fa-paw"></i> Total Mascotas</p>
            </div>
            <div class="stat-mascota-card">
                <h3><?php echo $total_perros; ?></h3>
                <p><i class="fas fa-dog"></i> Perros</p>
            </div>
            <div class="stat-mascota-card">
                <h3><?php echo $total_gatos; ?></h3>
                <p><i class="fas fa-cat"></i> Gatos</p>
            </div>
            <div class="stat-mascota-card">
                <h3><?php echo $total_mascotas - $total_perros - $total_gatos; ?></h3>
                <p><i class="fas fa-dove"></i> Otras especies</p>
            </div>
        </div>

        <!-- FORMULARIO PARA NUEVA MASCOTA CON BUSCADOR DE CLIENTES -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h3><i class="fas fa-paw"></i> Registrar Nueva Mascota</h3>
                <form action="../actions/registrar_mascota.php" method="POST" enctype="multipart/form-data" onsubmit="return validarFormMascota()">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" id="mascota_nombre" required maxlength="50">
                        </div>
                        <div class="form-group">
                            <label>Especie *</label>
                            <select name="especie" id="mascota_especie" required>
                                <option value="Perro">🐕 Perro</option>
                                <option value="Gato">🐈 Gato</option>
                                <option value="Ave">🦜 Ave</option>
                                <option value="Roedor">🐹 Roedor</option>
                                <option value="Reptil">🦎 Reptil</option>
                                <option value="Otro">🐾 Otro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Raza</label>
                            <input type="text" name="raza" maxlength="50" placeholder="Ej: Labrador, Siamés, etc.">
                        </div>
                        <div class="form-group">
                            <label>Edad (años)</label>
                            <input type="number" name="edad" step="0.5" min="0" max="50" value="0">
                        </div>
                        <div class="form-group">
                            <label>Peso (kg)</label>
                            <input type="number" name="peso" step="0.1" min="0" max="100" value="0">
                        </div>
                        <div class="form-group">
                            <label>Foto de la Mascota</label>
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/jpg" onchange="previewFoto(this)">
                            <small>Formatos: JPG, PNG (Máx. 2MB)</small>
                            <div id="preview" style="margin-top: 10px;"></div>
                        </div>

                        <!-- BUSCADOR DE DUEÑO/CLIENTE -->
                        <div class="form-group">
                            <label>Dueño *</label>
                            <div class="buscador-container-form">
                                <input type="text"
                                       id="buscar_cliente"
                                       class="form-control"
                                       placeholder="🔍 Buscar cliente por nombre o teléfono..."
                                       autocomplete="off"
                                       style="padding:12px; border-radius:12px;">
                                <div id="resultadosCliente" class="resultados-busqueda"></div>
                                <input type="hidden" name="id_cliente" id="id_cliente" value="">
                            </div>
                            <div id="clienteSeleccionado" style="display: none;">
                                <div class="cliente-seleccionado-card">
                                    <div>
                                        <i class="fas fa-user-circle" style="color: var(--primary);"></i>
                                        <strong><span id="clienteSeleccionadoNombre"></span></strong><br>
                                        <small><i class="fas fa-phone"></i> <span id="clienteSeleccionadoTelefono"></span></small>
                                    </div>
                                    <button type="button" class="btn-cambiar" onclick="cambiarCliente()">Cambiar</button>
                                </div>
                            </div>
                            <small><a href="clientes.php" target="_blank">📝 ¿Cliente nuevo? Regístralo aquí</a></small>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Registrar Mascota</button>
                    <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancelar</button>
                </form>
            </div>
        </div>

        <!-- MODAL PARA EDICIÓN DE MASCOTA (también con buscador) -->
        <div id="editModal" class="edit-modal">
            <div class="edit-modal-content">
                <div class="edit-modal-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--gray); padding-bottom: 15px; margin-bottom: 20px;">
                    <h3 style="color: var(--primary); margin: 0;"><i class="fas fa-edit"></i> Editar Mascota</h3>
                    <span class="close-edit-modal" onclick="cerrarEditModal()" style="font-size: 28px; cursor: pointer; color: #999;">&times;</span>
                </div>
                <form id="editForm" action="../actions/actualizar_mascota.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_mascota" id="edit_id_mascota">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" id="edit_nombre" required maxlength="50">
                        </div>
                        <div class="form-group">
                            <label>Especie *</label>
                            <select name="especie" id="edit_especie" required>
                                <option value="Perro">Perro</option>
                                <option value="Gato">Gato</option>
                                <option value="Ave">Ave</option>
                                <option value="Roedor">Roedor</option>
                                <option value="Reptil">Reptil</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Raza</label>
                            <input type="text" name="raza" id="edit_raza" maxlength="50">
                        </div>
                        <div class="form-group">
                            <label>Edad (años)</label>
                            <input type="number" name="edad" id="edit_edad" step="0.5" min="0" max="50">
                        </div>
                        <div class="form-group">
                            <label>Peso (kg)</label>
                            <input type="number" name="peso" id="edit_peso" step="0.1" min="0" max="100">
                        </div>
                        <div class="form-group">
                            <label>Cambiar Foto</label>
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/jpg" onchange="previewEditFoto(this)">
                            <small>Dejar vacío para mantener la foto actual</small>
                            <div id="edit_preview" style="margin-top: 10px;"></div>
                        </div>

                        <!-- BUSCADOR DE DUEÑO EN EDICIÓN -->
                        <div class="form-group">
                            <label>Dueño *</label>
                            <div class="buscador-container-form">
                                <input type="text"
                                       id="edit_buscar_cliente"
                                       class="form-control"
                                       placeholder="🔍 Buscar cliente por nombre o teléfono..."
                                       autocomplete="off"
                                       style="padding:12px; border-radius:12px;">
                                <div id="edit_resultadosCliente" class="resultados-busqueda"></div>
                                <input type="hidden" name="id_cliente" id="edit_id_cliente" value="">
                            </div>
                            <div id="edit_clienteSeleccionado" style="display: none;">
                                <div class="cliente-seleccionado-card">
                                    <div>
                                        <i class="fas fa-user-circle" style="color: var(--primary);"></i>
                                        <strong><span id="edit_clienteSeleccionadoNombre"></span></strong><br>
                                        <small><i class="fas fa-phone"></i> <span id="edit_clienteSeleccionadoTelefono"></span></small>
                                    </div>
                                    <button type="button" class="btn-cambiar" onclick="editCambiarCliente()">Cambiar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="currentPhotoDiv" class="current-photo"></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar Mascota</button>
                    <button type="button" class="btn btn-secondary" onclick="cerrarEditModal()">Cancelar</button>
                </form>
            </div>
        </div>

        <!-- MODAL PARA VER FOTO -->
        <div id="fotoModal" class="modal" onclick="cerrarFotoModal()">
            <span class="close-modal">&times;</span>
            <img class="modal-content" id="modalImg">
        </div>

        <!-- TABLA DE MASCOTAS -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> Listado de Mascotas</h3>
            <?php if ($mascotas->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Nombre</th>
                            <th>Especie</th>
                            <th>Raza</th>
                            <th>Edad</th>
                            <th>Peso</th>
                            <th>Dueño</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($mascota = $mascotas->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $mascota['id_mascota']; ?></td>
                            <td style="text-align: center;">
                                <?php if (! empty($mascota['foto']) && file_exists('../uploads/mascotas/' . $mascota['foto'])): ?>
                                    <img src="../uploads/mascotas/<?php echo $mascota['foto']; ?>" class="foto-mascota" onclick="verFoto('../uploads/mascotas/<?php echo $mascota['foto']; ?>')">
                                <?php else: ?>
                                    <div class="foto-placeholder" onclick="alert('No hay foto registrada')"><i class="fas fa-dog"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo htmlspecialchars($mascota['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($mascota['especie']); ?></td>
                            <td><?php echo htmlspecialchars($mascota['raza'] ?: '—'); ?></td>
                            <td><?php echo $mascota['edad'] ? $mascota['edad'] . ' años' : '—'; ?></td>
                            <td><?php echo $mascota['peso'] ? $mascota['peso'] . ' kg' : '—'; ?></td>
                            <td><?php echo htmlspecialchars($mascota['dueno']); ?></td>
                            <td class="actions">
                                <button class="btn btn-small btn-primary" onclick="editarMascota(<?php echo $mascota['id_mascota']; ?>)"><i class="fas fa-edit"></i> Editar</button>
                                <a href="detalle_mascota.php?id=<?php echo $mascota['id_mascota']; ?>" class="btn btn-small btn-info"><i class="fas fa-info-circle"></i> Detalles</a>
                                <?php if ($_SESSION['rol'] == 'admin'): ?>
                                <button class="btn btn-small btn-danger" onclick="desactivar(<?php echo $mascota['id_mascota']; ?>, '<?php echo htmlspecialchars($mascota['nombre']); ?>')"><i class="fas fa-ban"></i> Desactivar</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info" style="text-align: center;">
                No hay mascotas registradas<br>
                <button class="btn btn-primary" onclick="toggleForm()" style="margin-top: 15px;">Registrar primera mascota</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Datos de clientes para el buscador
        const clientesData = <?php echo json_encode($clientes_array); ?>;

        // ========== BUSCADOR DE CLIENTES (REGISTRO) ==========
        let timeoutCliente;
        const busquedaInput = document.getElementById('buscar_cliente');
        const resultadosDiv = document.getElementById('resultadosCliente');
        const idClienteHidden = document.getElementById('id_cliente');
        const clienteSeleccionadoDiv = document.getElementById('clienteSeleccionado');

        function filtrarClientes(termino) {
            if (!termino || termino.length < 2) return [];
            termino = termino.toLowerCase();
            return clientesData.filter(c =>
                c.nombre.toLowerCase().includes(termino) ||
                (c.telefono && c.telefono.includes(termino))
            );
        }

        function mostrarResultadosClientes(resultados) {
            resultadosDiv.innerHTML = '';
            if (resultados.length === 0) {
                resultadosDiv.style.display = 'none';
                return;
            }
            resultadosDiv.style.display = 'block';
            resultados.forEach(c => {
                const item = document.createElement('div');
                item.className = 'resultado-item';
                item.innerHTML = `
                    <div class="item-nombre">👤 ${c.nombre}</div>
                    <div class="item-detalle">📞 ${c.telefono || 'Sin teléfono'}</div>
                `;
                item.onclick = () => seleccionarCliente(c);
                resultadosDiv.appendChild(item);
            });
        }

        function seleccionarCliente(cliente) {
            idClienteHidden.value = cliente.id_cliente;
            busquedaInput.value = cliente.nombre;
            document.getElementById('clienteSeleccionadoNombre').innerHTML = cliente.nombre;
            document.getElementById('clienteSeleccionadoTelefono').innerHTML = cliente.telefono || 'No registrado';
            busquedaInput.style.display = 'none';
            clienteSeleccionadoDiv.style.display = 'block';
            resultadosDiv.style.display = 'none';
        }

        function cambiarCliente() {
            idClienteHidden.value = '';
            busquedaInput.value = '';
            busquedaInput.style.display = 'block';
            clienteSeleccionadoDiv.style.display = 'none';
            busquedaInput.focus();
        }

        if (busquedaInput) {
            busquedaInput.addEventListener('input', function(e) {
                clearTimeout(timeoutCliente);
                const termino = e.target.value.trim();
                if (termino.length < 2) {
                    resultadosDiv.style.display = 'none';
                    return;
                }
                timeoutCliente = setTimeout(() => {
                    const resultados = filtrarClientes(termino);
                    mostrarResultadosClientes(resultados);
                }, 300);
            });
            document.addEventListener('click', function(e) {
                if (!busquedaInput.contains(e.target) && !resultadosDiv.contains(e.target)) {
                    resultadosDiv.style.display = 'none';
                }
            });
        }

        // ========== BUSCADOR DE CLIENTES (EDICIÓN) ==========
        let timeoutEditCliente;
        const editBusquedaInput = document.getElementById('edit_buscar_cliente');
        const editResultadosDiv = document.getElementById('edit_resultadosCliente');
        const editIdClienteHidden = document.getElementById('edit_id_cliente');
        const editClienteSeleccionadoDiv = document.getElementById('edit_clienteSeleccionado');

        function filtrarClientesEdit(termino) {
            if (!termino || termino.length < 2) return [];
            termino = termino.toLowerCase();
            return clientesData.filter(c =>
                c.nombre.toLowerCase().includes(termino) ||
                (c.telefono && c.telefono.includes(termino))
            );
        }

        function mostrarResultadosClientesEdit(resultados) {
            editResultadosDiv.innerHTML = '';
            if (resultados.length === 0) {
                editResultadosDiv.style.display = 'none';
                return;
            }
            editResultadosDiv.style.display = 'block';
            resultados.forEach(c => {
                const item = document.createElement('div');
                item.className = 'resultado-item';
                item.innerHTML = `
                    <div class="item-nombre">👤 ${c.nombre}</div>
                    <div class="item-detalle">📞 ${c.telefono || 'Sin teléfono'}</div>
                `;
                item.onclick = () => seleccionarClienteEdit(c);
                editResultadosDiv.appendChild(item);
            });
        }

        function seleccionarClienteEdit(cliente) {
            editIdClienteHidden.value = cliente.id_cliente;
            editBusquedaInput.value = cliente.nombre;
            document.getElementById('edit_clienteSeleccionadoNombre').innerHTML = cliente.nombre;
            document.getElementById('edit_clienteSeleccionadoTelefono').innerHTML = cliente.telefono || 'No registrado';
            editBusquedaInput.style.display = 'none';
            editClienteSeleccionadoDiv.style.display = 'block';
            editResultadosDiv.style.display = 'none';
        }

        function editCambiarCliente() {
            editIdClienteHidden.value = '';
            editBusquedaInput.value = '';
            editBusquedaInput.style.display = 'block';
            editClienteSeleccionadoDiv.style.display = 'none';
            editBusquedaInput.focus();
        }

        if (editBusquedaInput) {
            editBusquedaInput.addEventListener('input', function(e) {
                clearTimeout(timeoutEditCliente);
                const termino = e.target.value.trim();
                if (termino.length < 2) {
                    editResultadosDiv.style.display = 'none';
                    return;
                }
                timeoutEditCliente = setTimeout(() => {
                    const resultados = filtrarClientesEdit(termino);
                    mostrarResultadosClientesEdit(resultados);
                }, 300);
            });
            document.addEventListener('click', function(e) {
                if (!editBusquedaInput.contains(e.target) && !editResultadosDiv.contains(e.target)) {
                    editResultadosDiv.style.display = 'none';
                }
            });
        }

        // ========== FUNCIONES ORIGINALES ==========
        function toggleForm() {
            const form = document.getElementById('formContainer');
            if (form.style.display === 'none') {
                form.style.display = 'block';
                document.getElementById('mascota_nombre').focus();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                cambiarCliente();
            } else {
                form.style.display = 'none';
                document.getElementById('preview').innerHTML = '';
                cambiarCliente();
            }
        }

        function desactivar(id, nombre) {
            if (confirm(`⚠️ ¿Desactivar a "${nombre}"?`)) {
                window.location.href = '../actions/desactivar.php?tabla=Mascota&id=' + id;
            }
        }

        function verFoto(url) {
            const modal = document.getElementById('fotoModal');
            const modalImg = document.getElementById('modalImg');
            modal.style.display = 'block';
            modalImg.src = url;
        }

        function cerrarFotoModal() {
            document.getElementById('fotoModal').style.display = 'none';
        }

        function previewFoto(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    alert('❌ La imagen no debe superar los 2MB');
                    input.value = '';
                    preview.innerHTML = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 10px; border: 2px solid var(--primary);">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        }

        function previewEditFoto(input) {
            const preview = document.getElementById('edit_preview');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    alert('❌ La imagen no debe superar los 2MB');
                    input.value = '';
                    preview.innerHTML = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 10px; border: 2px solid var(--primary); margin-top: 10px;">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        }

        function editarMascota(id) {
            fetch(`../actions/obtener_mascota.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_id_mascota').value = data.id_mascota;
                        document.getElementById('edit_nombre').value = data.nombre;
                        document.getElementById('edit_especie').value = data.especie;
                        document.getElementById('edit_raza').value = data.raza || '';
                        document.getElementById('edit_edad').value = data.edad || '';
                        document.getElementById('edit_peso').value = data.peso || '';

                        // Configurar cliente seleccionado en edición
                        editIdClienteHidden.value = data.id_cliente;
                        editBusquedaInput.value = data.dueno_nombre;
                        document.getElementById('edit_clienteSeleccionadoNombre').innerHTML = data.dueno_nombre;
                        document.getElementById('edit_clienteSeleccionadoTelefono').innerHTML = data.telefono_dueno || 'No registrado';
                        editBusquedaInput.style.display = 'none';
                        editClienteSeleccionadoDiv.style.display = 'block';

                        const currentPhotoDiv = document.getElementById('currentPhotoDiv');
                        if (data.foto && data.foto !== '') {
                            currentPhotoDiv.innerHTML = `<small>Foto actual:</small><br><img src="../uploads/mascotas/${data.foto}" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%; margin-top: 5px;">`;
                        } else {
                            currentPhotoDiv.innerHTML = '<small>Sin foto registrada</small>';
                        }
                        document.getElementById('editModal').style.display = 'block';
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos');
                });
        }

        function cerrarEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.getElementById('editForm').reset();
            document.getElementById('edit_preview').innerHTML = '';
            document.getElementById('currentPhotoDiv').innerHTML = '';
            editCambiarCliente();
        }

        function validarFormMascota() {
            const nombre = document.getElementById('mascota_nombre').value.trim();
            const especie = document.getElementById('mascota_especie').value;
            const idCliente = document.getElementById('id_cliente').value;

            if (nombre === '') {
                alert('❌ El nombre de la mascota es obligatorio');
                return false;
            }
            if (especie === '') {
                alert('❌ La especie es obligatoria');
                return false;
            }
            if (idCliente === '') {
                alert('❌ Debe seleccionar un dueño de la lista');
                return false;
            }
            return true;
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarFotoModal();
                cerrarEditModal();
            }
        });

        window.onclick = function(event) {
            const fotoModal = document.getElementById('fotoModal');
            const editModal = document.getElementById('editModal');
            if (event.target == fotoModal) cerrarFotoModal();
            if (event.target == editModal) cerrarEditModal();
        };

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
<?php
    session_start();
    require_once '../config/database.php';
    require_once '../includes/auth.php';

    verificarSesion();
    soloAdmin();

    $menu_items = getMenuItems();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Reportes - PetShop Nitas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .reportes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        .reporte-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .reporte-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .reporte-card i {
            font-size: 3rem;
            color: #00BCD4;
            margin-bottom: 15px;
        }
        .reporte-card h3 {
            margin-bottom: 10px;
            color: #2D3436;
        }
        .reporte-card p {
            color: #636e72;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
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
        <!-- Cabecera de la página -->
        <div class="header">
            <h1><i class="fas fa-chart-bar"></i> Reportes del Sistema</h1>
        </div>

        <!-- ========== GRID DE TARJETAS DE REPORTES ========== -->
        <!-- Cada tarjeta redirige a un reporte específico al hacer clic -->
        <div class="reportes-grid">
            <!-- Tarjeta: Reporte de Ventas -->
            <div class="reporte-card" onclick="window.location.href='../reportes/reporte_ventas.php'">
                <i class="fas fa-shopping-cart"></i>
                <h3>Reporte de Ventas</h3>
                <p>Consulta el historial de ventas por periodo</p>
            </div>

            <!-- Tarjeta: Reporte de Inventario -->
            <div class="reporte-card" onclick="window.location.href='../reportes/reporte_inventario.php'">
                <i class="fas fa-boxes"></i>
                <h3>Reporte de Inventario</h3>
                <p>Estado actual del stock y valor del inventario</p>
            </div>

            <!-- Tarjeta: Reporte de Citas -->
            <div class="reporte-card" onclick="window.location.href='../reportes/reporte_citas.php'">
                <i class="fas fa-calendar-check"></i>
                <h3>Reporte de Citas</h3>
                <p>Historial de citas veterinarias por periodo</p>
            </div>
        </div>
    </div>
</body>
</html>
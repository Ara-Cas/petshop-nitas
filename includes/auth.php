<?php
// auth.php
define('BASE_URL', '/proyectoPetShopNitas/');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica que el usuario haya iniciado sesión
 */
function verificarSesion()
{
    if (! isset($_SESSION['usuario_id'])) {
        $_SESSION['error_permiso'] = "Debes iniciar sesión para acceder a esta página.";
        header("Location: login.php");
        exit;
    }
}

/**
 * Verifica que el usuario sea ADMINISTRADOR
 */
function soloAdmin()
{
    verificarSesion();
    if ($_SESSION['rol'] !== 'admin') {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. Esta acción solo está disponible para Administradores.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica que el usuario sea VETERINARIO o ADMIN
 */
function soloVeterinario()
{
    verificarSesion();
    if (! in_array($_SESSION['rol'], ['admin', 'veterinario'])) {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. Esta acción solo está disponible para Veterinarios.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica que el usuario sea RECEPCIONISTA o ADMIN
 */
function soloRecepcionista()
{
    verificarSesion();
    if (! in_array($_SESSION['rol'], ['admin', 'recepcionista'])) {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. Esta acción solo está disponible para Recepcionistas.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica que el usuario sea ENCARGADO DE INVENTARIO o ADMIN
 */
function soloInventario()
{
    verificarSesion();
    if (! in_array($_SESSION['rol'], ['admin', 'inventario'])) {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. Esta acción solo está disponible para Encargados de Inventario.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica que el usuario pueda gestionar VENTAS (admin o recepcionista)
 */
function puedeVender()
{
    verificarSesion();
    if (! in_array($_SESSION['rol'], ['admin', 'recepcionista'])) {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. Solo personal de ventas puede acceder a este módulo.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica que el usuario pueda gestionar CITAS (admin, veterinario, recepcionista)
 */
function puedeGestionarCitas()
{
    verificarSesion();
    if (! in_array($_SESSION['rol'], ['admin', 'veterinario', 'recepcionista'])) {
        $_SESSION['error_permiso'] = "⛔ Acceso denegado. No tienes permisos para gestionar citas.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Verifica si el usuario puede ver/modificar un registro específico
 */
function puedeAccederARegistro($tabla, $id)
{
    global $conn;

    if ($_SESSION['rol'] === 'admin') {
        return true;
    }

    if ($_SESSION['rol'] === 'veterinario') {
        if ($tabla === 'Consulta') {
            $stmt = $conn->prepare("SELECT id_veterinario FROM Consulta WHERE id_consulta = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return $row['id_veterinario'] == $_SESSION['id_veterinario'];
            }
        }
        if ($tabla === 'Cita') {
            $stmt = $conn->prepare("SELECT id_veterinario FROM Cita WHERE id_cita = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return $row['id_veterinario'] == $_SESSION['id_veterinario'];
            }
        }
    }

    return false;
}

/**
 * Retorna true si el usuario puede ver veterinarios (solo admin)
 */
function puedeVerVeterinarios()
{
    return $_SESSION['rol'] === 'admin';
}

/**
 * Retorna el nombre del rol en español
 */
function getRolNombre()
{
    $roles = [
        'admin'         => 'Administrador',
        'veterinario'   => 'Veterinario',
        'recepcionista' => 'Recepcionista',
        'inventario'    => 'Encargado de Inventario',
    ];
    return $roles[$_SESSION['rol']] ?? $_SESSION['rol'];
}

/**
 * Retorna el color del rol para mostrar en la interfaz
 */
function getRolColor()
{
    $colores = [
        'admin'         => '#E76F51',
        'veterinario'   => '#2A9D8F',
        'recepcionista' => '#00BCD4',
        'inventario'    => '#F4A261',
    ];
    return $colores[$_SESSION['rol']] ?? '#636e72';
}

/**
 * Obtiene los items del menú según el rol del usuario
 */
function getMenuItems()
{
    $menu = [];
    $rol  = $_SESSION['rol'];

    // Dashboard - todos
    $menu[] = [
        'nombre'   => 'Dashboard',
        'icono'    => 'fas fa-tachometer-alt',
        'url'      => '/proyectoPetShopNitas/index.php',
        'permisos' => ['admin', 'veterinario', 'recepcionista', 'inventario'],
    ];

    // Clientes - admin y recepcionista
    if (in_array($rol, ['admin', 'recepcionista'])) {
        $menu[] = [
            'nombre'   => 'Clientes',
            'icono'    => 'fas fa-users',
            'url'      => '/proyectoPetShopNitas/modulos/clientes.php',
            'permisos' => ['admin', 'recepcionista'],
        ];
    }

    // Mascotas - admin y recepcionista
    if (in_array($rol, ['admin', 'recepcionista'])) {
        $menu[] = [
            'nombre'   => 'Mascotas',
            'icono'    => 'fas fa-dog',
            'url'      => '/proyectoPetShopNitas/modulos/mascotas.php',
            'permisos' => ['admin', 'recepcionista'],
        ];
    }

    // Productos - admin e inventario
    if (in_array($rol, ['admin', 'inventario'])) {
        $menu[] = [
            'nombre'   => 'Productos',
            'icono'    => 'fas fa-boxes',
            'url'      => '/proyectoPetShopNitas/modulos/productos.php',
            'permisos' => ['admin', 'inventario'],
        ];
    }

    // Ventas - admin y recepcionista
    if (in_array($rol, ['admin', 'recepcionista'])) {
        $menu[] = [
            'nombre'   => 'Ventas',
            'icono'    => 'fas fa-shopping-cart',
            'url'      => '/proyectoPetShopNitas/modulos/ventas.php',
            'permisos' => ['admin', 'recepcionista'],
        ];
    }

    // Veterinarios - solo admin
    if ($rol === 'admin') {
        $menu[] = [
            'nombre'   => 'Veterinarios',
            'icono'    => 'fas fa-user-md',
            'url'      => '/proyectoPetShopNitas/modulos/veterinarios.php',
            'permisos' => ['admin'],
        ];
    }

    // Citas - admin, veterinario, recepcionista
    if (in_array($rol, ['admin', 'veterinario', 'recepcionista'])) {
        $menu[] = [
            'nombre'   => 'Citas',
            'icono'    => 'fas fa-calendar-check',
            'url'      => '/proyectoPetShopNitas/modulos/citas.php',
            'permisos' => ['admin', 'veterinario', 'recepcionista'],
        ];
    }

    // Consultas - admin y veterinario
    if (in_array($rol, ['admin', 'veterinario'])) {
        $menu[] = [
            'nombre'   => 'Consultas',
            'icono'    => 'fas fa-stethoscope',
            'url'      => '/proyectoPetShopNitas/modulos/consultas.php',
            'permisos' => ['admin', 'veterinario'],
        ];
    }

    // Hospitalización - admin y veterinario
    if (in_array($rol, ['admin', 'veterinario'])) {
        $menu[] = [
            'nombre'   => 'Hospitalización',
            'icono'    => 'fas fa-hospital-user',
            'url'      => '/proyectoPetShopNitas/modulos/hospitalizacion.php',
            'permisos' => ['admin', 'veterinario'],
        ];
    }

    // Ajustar Stock - admin e inventario
    if (in_array($rol, ['admin', 'inventario'])) {
        $menu[] = [
            'nombre'   => 'Ajustar Stock',
            'icono'    => 'fas fa-exchange-alt',
            'url'      => '/proyectoPetShopNitas/modulos/ajustar_stock.php',
            'permisos' => ['admin', 'inventario'],
        ];
    }

    // Reportes - solo admin
    if ($rol === 'admin') {
        $menu[] = [
            'nombre'   => 'Reportes',
            'icono'    => 'fas fa-chart-bar',
            'url'      => '/proyectoPetShopNitas/modulos/reportes.php',
            'permisos' => ['admin'],
        ];
    }

    return $menu;
}

/**
 * Muestra los mensajes de error/éxito almacenados en sesión
 */
function mostrarMensajes()
{
    $html = '';

    if (isset($_SESSION['mensaje'])) {
        $html .= '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
        unset($_SESSION['mensaje']);
    }

    if (isset($_SESSION['error'])) {
        $html .= '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
    }

    if (isset($_SESSION['error_permiso'])) {
        $html .= '<div class="alert alert-error"><i class="fas fa-ban"></i> ' . htmlspecialchars($_SESSION['error_permiso']) . '</div>';
        unset($_SESSION['error_permiso']);
    }

    if (isset($_SESSION['warning'])) {
        $html .= '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars($_SESSION['warning']) . '</div>';
        unset($_SESSION['warning']);
    }

    return $html;
}

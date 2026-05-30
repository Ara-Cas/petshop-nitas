<?php
    /**
 * Página de inicio de sesión (Login)
 *
 * Permite a los usuarios autenticarse en el sistema
 * Verifica credenciales contra la tabla Usuario
 * Redirige al dashboard (index.php) si las credenciales son correctas
 */

    // ========== INICIALIZACIÓN DE SESIÓN ==========
    session_start();

    // ========== CARGAR CONFIGURACIÓN DE BASE DE DATOS ==========
    require_once 'config/database.php';

    /**
 * Si el usuario ya tiene una sesión activa, redirigir directamente al dashboard
 * Esto evita que usuarios autenticados vean nuevamente la pantalla de login
 */
    if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
    }

    // Variable para almacenar mensajes de error
    $error = '';

    // ========== PROCESAR FORMULARIO DE LOGIN ==========
    // Verificar si el formulario fue enviado mediante método POST
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Obtener datos del formulario
    $username = $_POST['username'];
    $password = $_POST['password'];

    /**
     * Consulta para buscar usuario por nombre de usuario
     * Se usa LEFT JOIN con Veterinario para obtener datos adicionales
     * Solo usuarios activos (activo = 1) pueden iniciar sesión
     */
    $sql = "SELECT u.*, v.nombre as vet_nombre FROM Usuario u
                LEFT JOIN Veterinario v ON u.id_veterinario = v.id_veterinario
                WHERE u.username = ? AND u.activo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    // Verificar si el usuario existe
    if ($user = $result->fetch_assoc()) {
        // Verificar la contraseña usando password_verify() (hash seguro)
        if (password_verify($password, $user['password'])) {
                                                                   // ========== CREDENCIALES CORRECTAS: CREAR SESIÓN ==========
            $_SESSION['usuario_id']     = $user['id_usuario'];     // ID del usuario
            $_SESSION['username']       = $user['username'];       // Nombre de usuario
            $_SESSION['rol']            = $user['rol'];            // Rol (admin, veterinario, etc.)
            $_SESSION['id_veterinario'] = $user['id_veterinario']; // ID del veterinario (si aplica)
            $_SESSION['vet_nombre']     = $user['vet_nombre'];     // Nombre del veterinario (si aplica)

            // Redirigir al dashboard principal
            header("Location: index.php");
            exit;
        } else {
            // Contraseña incorrecta
            $error = "Usuario o Contraseña incorrectos";
        }
    } else {
        // Usuario no encontrado o inactivo
        $error = "Usuario o Contraseña incorrectos";
    }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PetShop Nitas</title>
    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* ========== RESET Y ESTILOS GLOBALES ========== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Fondo con gradiente usando colores principales del sistema */
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Variables CSS consistentes con el archivo style.css del sistema */
        :root {
            --primary: #00BCD4;
            --primary-dark: #0097a7;
            --primary-light: #b2ebf2;
            --danger: #FF5252;
            --text-primary: #2D3436;
            --text-secondary: #636e72;
            --gray: #dfe6e9;
            --shadow: 0 20px 40px rgba(0,0,0,0.2);
            --border-radius: 32px;
            --border-radius-sm: 16px;
        }

        /* Contenedor principal del formulario de login */
        .login-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.5s ease;  /* Animación de entrada */
        }

        /* Animación de fade-in para el contenedor */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ========== ESTILOS DEL LOGO ========== */
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo i {
            font-size: 3.5rem;
            color: var(--primary);
            background: rgba(0,188,212,0.1);
            padding: 15px;
            border-radius: 60px;
        }

        .logo h2 {
            color: var(--text-primary);
            margin-top: 15px;
            font-size: 1.8rem;
        }

        .logo p {
            color: var(--text-secondary);
            font-size: 0.85rem;
            margin-top: 5px;
        }

        /* ========== ESTILOS DEL FORMULARIO ========== */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
        }

        label i {
            color: var(--primary);
            width: 20px;
        }

        /* Campos de entrada */
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--gray);
            border-radius: var(--border-radius-sm);
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        /* Efecto focus en inputs */
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0,188,212,0.1);
        }

        /* Botón de enviar */
        button {
            width: 100%;
            padding: 12px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Efecto hover en botón */
        button:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* ========== MENSAJE DE ERROR ========== */
        .error {
            background: #ffebee;
            color: var(--danger);
            padding: 12px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid var(--danger);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* ========== INFORMACIÓN ADICIONAL ========== */
        .info {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--gray);
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .info p {
            margin: 5px 0;
        }

        .info strong {
            color: var(--primary);
        }

        /* ========== RESPONSIVE ========== */
        /* Ajustes para dispositivos móviles */
        @media (max-width: 480px) {
            .login-container {
                padding: 25px;
            }

            .logo i {
                font-size: 2.5rem;
            }

            .logo h2 {
                font-size: 1.5rem;
            }

            input, button {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- ========== CONTENEDOR DEL FORMULARIO DE LOGIN ========== -->
    <div class="login-container">
        <!-- Logo y título del sistema -->
        <div class="logo">
            <i class="fas fa-paw"></i>
            <h2>PetShop Nitas</h2>
            <p>Sistema de Gestión Veterinaria</p>
        </div>

        <!-- Mostrar mensaje de error si existe -->
        <?php if ($error): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- ========== FORMULARIO DE INICIO DE SESIÓN ========== -->
        <form method="POST" action="">
            <!-- Campo: Nombre de usuario -->
            <div class="form-group">
                <label><i class="fas fa-user"></i> Usuario</label>
                <input type="text" name="username" required placeholder="Ingrese su usuario">
            </div>

            <!-- Campo: Contraseña -->
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Contraseña</label>
                <input type="password" name="password" required placeholder="Ingrese su contraseña">
            </div>

            <!-- Botón de envío -->
            <button type="submit"><i class="fas fa-sign-in-alt"></i> Iniciar Sesión</button>
        </form>
    </div>
</body>
</html>
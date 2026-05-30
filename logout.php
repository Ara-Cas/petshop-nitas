<?php
/**
 * Script de cierre de sesión (Logout)
 *
 * Destruye la sesión actual del usuario y redirige a la página de login
 * Debe ser llamado cuando el usuario hace clic en "Cerrar Sesión"
 */

// ========== INICIAR LA SESIÓN ==========
// Es necesario iniciar la sesión antes de poder destruirla
session_start();

// ========== DESTRUIR LA SESIÓN ==========
// Elimina todas las variables de sesión y destruye la sesión actual
// Esto incluye: usuario_id, username, rol, id_veterinario, vet_nombre, etc.
session_destroy();

// ========== REDIRIGIR AL LOGIN ==========
// Después de cerrar sesión, enviar al usuario a la pantalla de inicio de sesión
header("Location: login.php");

// ========== DETENER LA EJECUCIÓN ==========
// Asegurar que no se ejecute código adicional después de la redirección
exit;

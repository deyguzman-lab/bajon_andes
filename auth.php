<?php
// Control de acceso (RNF-06): páginas de administración y cierre de caja requieren usuario y contraseña
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function requiere_login() {
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php?volver=' . urlencode(basename($_SERVER['SCRIPT_NAME'])));
        exit;
    }
}
function usuario_actual() { return $_SESSION['usuario'] ?? ''; }

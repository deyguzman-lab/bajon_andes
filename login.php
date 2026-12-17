<?php
require 'auth.php';
require 'db.php';

$permitidas = array('index.php', 'cierre.php', 'admin_menu.php', 'admin_recetas.php');
$volver = $_GET['volver'] ?? ($_POST['volver'] ?? 'admin_menu.php');
if (!in_array($volver, $permitidas)) { $volver = 'admin_menu.php'; }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave = $_POST['clave'] ?? '';
    $st = $pdo->prepare("SELECT usuario, clave_hash FROM usuarios WHERE usuario = ?");
    $st->execute(array($usuario));
    $u = $st->fetch();
    if ($u && password_verify($clave, $u['clave_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $u['usuario'];
        header('Location: ' . $volver);
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ingreso - El Bajón de los Andes</title>
    <link rel="stylesheet" href="estilo_admin.css">
</head>
<body>
<div class="hoja" style="max-width:420px;">
    <div class="header">ACCESO ADMINISTRACIÓN</div>
    <div class="cuerpo">
        <?php if ($error): ?><div class="alerta error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST" class="form-col">
            <input type="hidden" name="volver" value="<?php echo htmlspecialchars($volver); ?>">
            <label>Usuario</label>
            <input type="text" name="usuario" required autofocus>
            <label>Contraseña</label>
            <input type="password" name="clave" required>
            <button type="submit" class="btn">INGRESAR</button>
        </form>
        <p class="nota">Acceso requerido para el cierre de caja y la administración del menú y las recetas.</p>
        <p><a href="index.php">← Volver al POS</a></p>
    </div>
</div>
</body>
</html>

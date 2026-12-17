<?php
require 'auth.php';
requiere_login();            // RNF-06: acceso solo con usuario y contraseña
require 'db.php';

function flash($tipo, $texto) { $_SESSION['flash'] = array('tipo' => $tipo, 'texto' => $texto); }
function registrar_log($pdo, $accion, $detalle) {          // RNF-07: registro de cada cambio del menú
    $pdo->prepare("INSERT INTO log_menu (usuario, accion, detalle, fecha) VALUES (?, ?, ?, ?)")
        ->execute(array(usuario_actual(), $accion, $detalle, date('Y-m-d H:i:s')));
}
function validar_producto($nombre, $precio) {
    if ($nombre === '' || mb_strlen($nombre) > 60) { return 'El nombre es obligatorio y admite hasta 60 caracteres.'; }
    if (strpos($nombre, ',') !== false) { return 'El nombre no puede contener comas.'; }
    if ($precio < 1 || $precio > 200000) { return 'El precio debe estar entre $1 y $200.000.'; }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $desc = trim($_POST['descripcion'] ?? '');
    $precio = (int)($_POST['precio'] ?? 0);
    $error = validar_producto($nombre, $precio);
    if (mb_strlen($desc) > 160) { $error = 'La descripción admite hasta 160 caracteres.'; }

    if ($error !== '') {
        flash('error', $error);
    } else {
        try {
            if ($accion === 'nuevo') {
                $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, activo) VALUES (?, ?, ?, 1)")->execute(array($nombre, $desc, $precio));
                registrar_log($pdo, 'alta', "Producto \"$nombre\" creado con precio $" . $precio);
                flash('ok', 'Producto creado. Define su receta en la sección Recetas para poder venderlo.');
            } elseif ($accion === 'guardar') {
                $id = (int)($_POST['id'] ?? 0);
                $activo = isset($_POST['activo']) ? 1 : 0;
                $st = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
                $st->execute(array($id));
                $old = $st->fetch();
                if (!$old) {
                    flash('error', 'El producto no existe.');
                } else {
                    $cambios = array();
                    if ($old['nombre'] !== $nombre) { $cambios[] = 'Nombre: "' . $old['nombre'] . '" → "' . $nombre . '"'; }
                    if ((int)$old['precio'] !== $precio) { $cambios[] = 'Precio: $' . $old['precio'] . ' → $' . $precio; }
                    if ($old['descripcion'] !== $desc) { $cambios[] = 'Descripción modificada'; }
                    if ((int)$old['activo'] !== $activo) { $cambios[] = $activo ? 'Producto activado' : 'Producto desactivado'; }
                    if (empty($cambios)) {
                        flash('ok', 'No hubo cambios que guardar.');
                    } else {
                        $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, activo = ? WHERE id = ?")
                            ->execute(array($nombre, $desc, $precio, $activo, $id));
                        registrar_log($pdo, 'modificación', mb_substr($old['nombre'] . ' — ' . implode('; ', $cambios), 0, 255));
                        flash('ok', 'Cambios guardados. El menú del POS y el menú QR se actualizaron.');
                    }
                }
            }
        } catch (PDOException $e) {
            flash('error', ($e->getCode() == 23000) ? 'Ya existe un producto con ese nombre.' : 'No se pudo guardar el cambio.');
        }
    }
    header("Location: admin_menu.php");
    exit;
}

$mensaje = null;
if (isset($_SESSION['flash'])) { $mensaje = $_SESSION['flash']; unset($_SESSION['flash']); }
$productos = $pdo->query("SELECT * FROM productos ORDER BY id")->fetchAll();
$log = $pdo->query("SELECT * FROM log_menu ORDER BY id DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administrar Menú - El Bajón de los Andes</title>
    <link rel="stylesheet" href="estilo_admin.css">
</head>
<body>
<div class="nav">
    <a href="index.php">← POS</a>
    <a href="admin_recetas.php">Recetas</a>
    <a href="cierre.php">Cierre de Caja</a>
    <span class="usuario">Usuario: <strong><?php echo htmlspecialchars(usuario_actual()); ?></strong> · <a href="logout.php" style="background:#991b1b;">Cerrar sesión</a></span>
</div>

<div class="hoja">
    <div class="header">ADMINISTRACIÓN DEL MENÚ (HU-04A)</div>
    <div class="cuerpo">
        <?php if ($mensaje): ?><div class="alerta <?php echo $mensaje['tipo'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($mensaje['texto']); ?></div><?php endif; ?>

        <h3>Productos del menú</h3>
        <p class="nota">Los cambios se reflejan al instante en el POS y en el menú QR de los clientes. Cada cambio queda registrado en el log.</p>
        <?php foreach ($productos as $p): ?>
            <form id="fp<?php echo (int)$p['id']; ?>" method="POST">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
            </form>
        <?php endforeach; ?>
        <table>
            <tr><th>Nombre</th><th>Descripción</th><th style="width:110px;">Precio ($)</th><th style="width:70px;">Activo</th><th style="width:100px;"></th></tr>
            <?php foreach ($productos as $p): $f = 'fp' . (int)$p['id']; ?>
            <tr class="<?php echo $p['activo'] ? '' : 'inactivo'; ?>">
                <td><input form="<?php echo $f; ?>" type="text" name="nombre" value="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES); ?>" maxlength="60" required></td>
                <td><input form="<?php echo $f; ?>" type="text" name="descripcion" value="<?php echo htmlspecialchars($p['descripcion'], ENT_QUOTES); ?>" maxlength="160"></td>
                <td><input form="<?php echo $f; ?>" type="number" name="precio" value="<?php echo (int)$p['precio']; ?>" min="1" max="200000" required></td>
                <td style="text-align:center;"><input form="<?php echo $f; ?>" type="checkbox" name="activo" <?php echo $p['activo'] ? 'checked' : ''; ?>></td>
                <td><button form="<?php echo $f; ?>" type="submit" class="btn">Guardar</button></td>
            </tr>
            <?php endforeach; ?>
        </table>

        <h3>Agregar producto</h3>
        <form method="POST" class="form-col">
            <input type="hidden" name="accion" value="nuevo">
            <input type="text" name="nombre" placeholder="Nombre del producto" maxlength="60" required>
            <input type="text" name="descripcion" placeholder="Descripción" maxlength="160">
            <input type="number" name="precio" placeholder="Precio ($)" min="1" max="200000" required>
            <div><button type="submit" class="btn">Crear producto</button></div>
        </form>

        <h3>Registro de cambios (log)</h3>
        <?php if (empty($log)): ?>
            <p class="nota">Aún no hay cambios registrados.</p>
        <?php else: ?>
            <table>
                <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th></tr>
                <?php foreach ($log as $l): ?>
                    <tr><td><?php echo date('d-m-Y H:i', strtotime($l['fecha'])); ?></td><td><?php echo htmlspecialchars($l['usuario']); ?></td><td><?php echo htmlspecialchars($l['accion']); ?></td><td><?php echo htmlspecialchars($l['detalle']); ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

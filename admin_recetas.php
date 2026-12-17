<?php
require 'auth.php';
requiere_login();            
require 'db.php';

function flash($tipo, $texto) { $_SESSION['flash'] = array('tipo' => $tipo, 'texto' => $texto); }

$productos = $pdo->query("SELECT id, nombre FROM productos ORDER BY id")->fetchAll();
$insumos = leer_stock($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_receta'])) {
    $id = (int)($_POST['producto_id'] ?? 0);
    $cants = $_POST['cant'] ?? array();
    $st = $pdo->prepare("SELECT nombre FROM productos WHERE id = ?");
    $st->execute(array($id));
    $prod = $st->fetch();
    if (!$prod) {
        flash('error', 'El producto no existe.');
    } else {
        $nuevas = array();
        foreach ($insumos as $clave => $ins) {
            $c = (int)($cants[$clave] ?? 0);
            if ($c > 0) { $nuevas[$clave] = $c; }
        }
        if (empty($nuevas)) {
            // Regla de negocio (HU-05A): todo producto debe tener una receta con al menos un insumo
            flash('error', 'La receta debe tener al menos un insumo con cantidad mayor a 0.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM recetas WHERE producto_id = ?")->execute(array($id));
                $ins = $pdo->prepare("INSERT INTO recetas (producto_id, insumo, cantidad) VALUES (?, ?, ?)");
                $detalle = array();
                foreach ($nuevas as $clave => $c) { $ins->execute(array($id, $clave, $c)); $detalle[] = $clave . ' ' . $c; }
                $pdo->prepare("INSERT INTO log_menu (usuario, accion, detalle, fecha) VALUES (?, 'receta', ?, ?)")
                    ->execute(array(usuario_actual(), mb_substr('Receta de "' . $prod['nombre'] . '": ' . implode(', ', $detalle), 0, 255), date('Y-m-d H:i:s')));
                $pdo->commit();
                flash('ok', 'Receta guardada. El descuento de inventario usará las nuevas cantidades.');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'No se pudo guardar la receta.');
            }
        }
    }
    header("Location: admin_recetas.php?id=" . $id);
    exit;
}

$mensaje = null;
if (isset($_SESSION['flash'])) { $mensaje = $_SESSION['flash']; unset($_SESSION['flash']); }
$sel = (int)($_GET['id'] ?? (empty($productos) ? 0 : $productos[0]['id']));
$actual = array();
$st = $pdo->prepare("SELECT insumo, cantidad FROM recetas WHERE producto_id = ?");
$st->execute(array($sel));
foreach ($st->fetchAll() as $r) { $actual[$r['insumo']] = (int)$r['cantidad']; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recetas - El Bajón de los Andes</title>
    <link rel="stylesheet" href="estilo_admin.css">
</head>
<body>
<div class="nav">
    <a href="index.php">← POS</a>
    <a href="admin_menu.php">Menú</a>
    <a href="cierre.php">Cierre de Caja</a>
    <span class="usuario">Usuario: <strong><?php echo htmlspecialchars(usuario_actual()); ?></strong> · <a href="logout.php" style="background:#991b1b;">Cerrar sesión</a></span>
</div>

<div class="hoja">
    <div class="header">ADMINISTRACIÓN DE RECETAS </div>
    <div class="cuerpo">
        <?php if ($mensaje): ?><div class="alerta <?php echo $mensaje['tipo'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($mensaje['texto']); ?></div><?php endif; ?>

        <form method="GET" class="form-col">
            <label><strong>Producto</strong></label>
            <select name="id" onchange="this.form.submit()">
                <?php foreach ($productos as $p): ?>
                    <option value="<?php echo (int)$p['id']; ?>" <?php echo ((int)$p['id'] === $sel) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <h3>Insumos que consume una unidad vendida</h3>
        <p class="nota">Ingresa la cantidad de cada insumo (0 si no se usa). Estas cantidades se descuentan del inventario en cada venta. Un producto sin receta no puede venderse.</p>
        <form method="POST">
            <input type="hidden" name="producto_id" value="<?php echo $sel; ?>">
            <table>
                <tr><th>Insumo</th><th style="width:160px;">Cantidad</th><th style="width:80px;">Unidad</th></tr>
                <?php foreach ($insumos as $clave => $ins): ?>
                <tr>
                    <td><?php echo htmlspecialchars($ins['nombre']); ?></td>
                    <td><input type="number" name="cant[<?php echo htmlspecialchars($clave); ?>]" min="0" value="<?php echo isset($actual[$clave]) ? $actual[$clave] : 0; ?>"></td>
                    <td><?php echo htmlspecialchars($ins['unidad']); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <p><button type="submit" name="guardar_receta" class="btn">Guardar receta</button></p>
        </form>
    </div>
</div>
</body>
</html>

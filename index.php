<?php
require 'auth.php';         // inicia la sesión (mensajes y usuario)
require 'db.php';

function flash($tipo, $texto) { $_SESSION['flash'] = array('tipo' => $tipo, 'texto' => $texto); }
$medios = array('Efectivo', 'Débito', 'Crédito');

// ---------- Cobrar y enviar comanda a cocina ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_cocina'])) {
    $productos = $_POST['productos'] ?? '';
    $medio = $_POST['medio_pago'] ?? 'Efectivo';
    if (!in_array($medio, $medios)) { $medio = 'Efectivo'; }
    $lista = ($productos !== '') ? explode(', ', $productos) : array();

    $stock = leer_stock($pdo);
    $mapa = array();
    foreach (cargar_catalogo($pdo, $stock) as $p) { if ($p['activo']) { $mapa[$p['nombre']] = $p; } }

    // El total y el consumo de insumos se calculan en el servidor, con los precios y recetas de la base de datos
    $total = 0; $consumo = array(); $sinReceta = ''; $desconocido = false;
    foreach ($lista as $item) {
        if (strpos($item, '->') !== false) {              // línea de modificador
            if (strpos($item, 'Extra Queso') !== false) { $total += 500; }
            continue;
        }
        $nombre = trim($item);
        if (!isset($mapa[$nombre])) { $desconocido = true; continue; }
        if (empty($mapa[$nombre]['receta'])) { $sinReceta = $nombre; continue; }
        $total += (int)$mapa[$nombre]['precio'];
        foreach ($mapa[$nombre]['receta'] as $ins => $cant) { $consumo[$ins] = ($consumo[$ins] ?? 0) + $cant; }
    }

    $faltante = '';
    foreach ($consumo as $ins => $cant) {
        if ((int)$stock[$ins]['stock'] < $cant) { $faltante = $stock[$ins]['nombre']; break; }
    }

    if ($total <= 0) {
        flash('error', 'El pedido está vacío.');
    } elseif ($desconocido) {
        flash('error', 'El pedido incluye un producto que ya no está disponible en el menú.');
    } elseif ($sinReceta !== '') {
        flash('error', 'El producto "' . $sinReceta . '" no tiene receta y no puede venderse.');
    } elseif ($faltante !== '') {
        flash('error', 'Stock insuficiente: ' . $faltante . '. No se envió la comanda.');
    } else {
        try {
            $pdo->beginTransaction();
            $up = $pdo->prepare("UPDATE insumos SET stock = stock - ? WHERE clave = ?");
            foreach ($consumo as $ins => $cant) { $up->execute(array($cant, $ins)); }
            $pdo->prepare("INSERT INTO comandas (detalle, total, medio_pago, estado, creada) VALUES (?, ?, ?, 'pendiente', ?)")
                ->execute(array($productos, $total, $medio, date('Y-m-d H:i:s')));
            $pdo->commit();
            flash('ok', '¡Pago registrado, comanda enviada a cocina y stock descontado automáticamente!');
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('error', 'No se pudo registrar el pedido. Intenta nuevamente.');
        }
    }
    header("Location: index.php");
    exit;
}

// ---------- Registrar merma ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_merma'])) {
    $insumo = $_POST['insumo'] ?? '';
    $cant = (int)($_POST['cantidad'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    if ($motivo === '') { $motivo = 'Sin motivo indicado'; }
    $stock = leer_stock($pdo);
    if ($cant > 0 && isset($stock[$insumo])) {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE insumos SET stock = GREATEST(0, stock - ?) WHERE clave = ?")->execute(array($cant, $insumo));
        $pdo->prepare("INSERT INTO mermas (insumo, cantidad, motivo, fecha) VALUES (?, ?, ?, ?)")
            ->execute(array($insumo, $cant, $motivo, date('Y-m-d H:i:s')));
        $pdo->commit();
        flash('ok', 'Merma registrada y descontada del inventario.');
    } else {
        flash('error', 'Indica un insumo y una cantidad mayor a 0.');
    }
    header("Location: index.php");
    exit;
}

// ---------- Reponer stock / reiniciar demo ----------
if (isset($_GET['reset_stock'])) {
    $pdo->exec("UPDATE insumos SET stock = stock_inicial");
    $pdo->exec("DELETE FROM mermas");
    header("Location: index.php");
    exit;
}
if (isset($_GET['reset_demo'])) {
    $pdo->exec("UPDATE insumos SET stock = stock_inicial");
    $pdo->exec("DELETE FROM mermas");
    $pdo->exec("DELETE FROM comandas");
    header("Location: index.php");
    exit;
}

$mensaje = null;
if (isset($_SESSION['flash'])) { $mensaje = $_SESSION['flash']; unset($_SESSION['flash']); }

$stock = leer_stock($pdo);
$catalogo = cargar_catalogo($pdo, $stock);
function bajo($stock, $c) { return (int)$stock[$c]['stock'] <= (int)$stock[$c]['minimo']; }
$mermas = $pdo->query("SELECT m.*, i.nombre FROM mermas m JOIN insumos i ON i.clave = m.insumo ORDER BY m.id DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>El Bajón de los Andes - POS & Inventario</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 15px; }
        .nav-top { max-width: 1000px; margin: 0 auto 10px auto; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .nav-top a { background: #0f172a; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-size: 14px; font-weight: bold; }
        .tablet { max-width: 1000px; margin: auto; background: white; border: 3px solid #1e293b; border-radius: 10px; overflow: hidden; }
        .header { background: #1e3a8a; color: white; padding: 15px; text-align: center; font-size: 20px; font-weight: bold; }
        .contenedor { display: flex; padding: 20px; gap: 20px; }
        .izquierda { flex: 1.5; }
        .grid-productos { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .btn-prod { background: #2563eb; color: white; border: none; padding: 22px 10px; font-size: 15px; font-weight: bold; border-radius: 8px; cursor: pointer; text-transform: uppercase; }
        .btn-prod:hover { background: #1d4ed8; }
        .btn-agotado { background: #dc2626 !important; cursor: not-allowed; opacity: 0.85; }
        .modificadores { display: flex; gap: 10px; margin-top: 10px; }
        .btn-mod { background: #f59e0b; color: black; border: none; padding: 12px 18px; font-weight: bold; border-radius: 6px; cursor: pointer; }
        .derecha { flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .panel-comanda { border: 2px solid #94a3b8; border-radius: 8px; padding: 15px; min-height: 180px; background: #f8fafc; }
        .lista-items { list-style: none; padding: 0; margin: 0 0 15px 0; }
        .lista-items li { padding: 5px 0; border-bottom: 1px dashed #cbd5e1; display: flex; justify-content: space-between; }
        .total-box { font-size: 19px; font-weight: bold; text-align: right; border-top: 2px solid #1e293b; padding-top: 10px; }
        .pago { margin-top: 12px; display: flex; gap: 8px; align-items: center; font-size: 14px; font-weight: bold; }
        .pago select { flex: 1; padding: 8px; border: 1px solid #94a3b8; border-radius: 5px; }
        .btn-verde { background: #22c55e; color: white; border: none; padding: 16px; width: 100%; font-size: 16px; font-weight: bold; border-radius: 8px; cursor: pointer; margin-top: 12px; }
        .alerta { background: #dcfce7; color: #166534; padding: 10px; text-align: center; font-weight: bold; }
        .alerta.error { background: #fee2e2; color: #991b1b; }
        .panel-sprint2 { max-width: 1000px; margin: 20px auto; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .caja-admin { background: white; border: 2px solid #cbd5e1; border-radius: 8px; padding: 15px; }
        .caja-admin h3 { margin-top: 0; color: #1e3a8a; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }
        .stock-item { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; }
        .stock-bajo { color: #dc2626; font-weight: bold; }
        .form-merma { display: flex; flex-direction: column; gap: 10px; }
        .form-merma select, .form-merma input { padding: 8px; border: 1px solid #94a3b8; border-radius: 5px; }
        .btn-merma { background: #475569; color: white; border: none; padding: 10px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .lista-mermas { list-style: none; padding: 0; margin: 12px 0 0 0; font-size: 13px; }
        .lista-mermas li { padding: 4px 0; border-bottom: 1px dashed #cbd5e1; }
    </style>
</head>
<body>

<div class="nav-top">
    <a href="menu_qr.php" target="_blank" style="background:#0284c7;">📱 Ver Menú QR Clientes</a>
    <a href="cierre.php" target="_blank" style="background:#7c3aed;">💰 Cierre de Caja</a>
    <a href="admin_menu.php" target="_blank" style="background:#b45309;">⚙️ Menú y Recetas</a>
    <a href="cocina.php" target="_blank">🖥️ Abrir Pantalla Cocina KDS</a>
</div>

<div class="tablet">
    <div class="header">EL BAJÓN DE LOS ANDES - POS (VENTANILLA)</div>
    <?php if ($mensaje): ?><div class="alerta <?php echo $mensaje['tipo'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($mensaje['texto']); ?></div><?php endif; ?>
    <div class="contenedor">
        <div class="izquierda">
            <div class="grid-productos">
                <?php foreach ($catalogo as $p): if (!$p['activo']) { continue; } $no = !$p['disponible']; ?>
                    <button type="button" class="btn-prod <?php echo $no ? 'btn-agotado' : ''; ?>" <?php echo $no ? 'disabled' : ''; ?>
                        data-nombre="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES); ?>" data-precio="<?php echo (int)$p['precio']; ?>"
                        onclick="agregarProducto(this.dataset.nombre, parseInt(this.dataset.precio, 10))"><?php echo htmlspecialchars($p['nombre']); ?><br><?php echo $no ? '🚫 ' . htmlspecialchars($p['motivo']) : '($' . number_format((int)$p['precio'], 0, ',', '.') . ')'; ?></button>
                <?php endforeach; ?>
            </div>
            <strong>Modificadores Rápidos:</strong>
            <div class="modificadores">
                <button type="button" class="btn-mod" onclick="agregarModificador('Sin Mayo')">Sin Mayo</button>
                <button type="button" class="btn-mod" onclick="agregarModificador('Extra Queso')">Extra Queso (+$500)</button>
                <button type="button" class="btn-mod" style="background:#ef4444; color:white;" onclick="limpiarPedido()">Limpiar</button>
            </div>
        </div>
        <div class="derecha">
            <div class="panel-comanda">
                <strong>Detalle del Pedido:</strong>
                <ul id="lista" class="lista-items"></ul>
                <div class="total-box">TOTAL A COBRAR: $<span id="total">0</span></div>
            </div>
            <form method="POST">
                <input type="hidden" name="productos" id="input_productos">
                <input type="hidden" name="total" id="input_total">
                <div class="pago"><label for="medio_pago">Medio de pago:</label>
                    <select name="medio_pago" id="medio_pago">
                        <?php foreach ($medios as $m): ?><option value="<?php echo $m; ?>"><?php echo $m; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="enviar_cocina" class="btn-verde">COBRAR Y ENVIAR A COCINA (KDS)</button>
            </form>
        </div>
    </div>
</div>

<div class="panel-sprint2">
    <div class="caja-admin">
        <h3>📦 Control de Stock en Vivo <a href="index.php?reset_stock=1" style="font-size:12px; float:right; color:#2563eb;">Reponer Stock</a></h3>
        <?php foreach ($stock as $clave => $ins):
            $esBajo = bajo($stock, $clave);
            $aviso = ((int)$ins['stock'] === 0) ? '(¡AGOTADO!)' : ($esBajo ? '(¡BAJO!)' : '');
        ?>
        <div class="stock-item <?php echo $esBajo ? 'stock-bajo' : ''; ?>"><span><?php echo htmlspecialchars($ins['nombre']); ?>:</span> <span><?php echo (int)$ins['stock'] . ' ' . $ins['unidad'] . ' ' . $aviso; ?></span></div>
        <?php endforeach; ?>
    </div>

    <div class="caja-admin">
        <h3>🗑️ Registro Manual de Mermas</h3>
        <form method="POST" class="form-merma">
            <select name="insumo" required>
                <?php foreach ($stock as $clave => $ins): ?>
                    <option value="<?php echo $clave; ?>"><?php echo htmlspecialchars($ins['nombre'] . ' (' . $ins['unidad'] . ')'); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="cantidad" min="1" placeholder="Cantidad perdida" required>
            <input type="text" name="motivo" placeholder="Motivo (ej. se cayó, vencido)" maxlength="60">
            <button type="submit" name="registrar_merma" class="btn-merma">REGISTRAR MERMA</button>
        </form>
        <ul class="lista-mermas">
            <?php foreach ($mermas as $m): ?>
                <li><strong>[<?php echo date('H:i', strtotime($m['fecha'])); ?>]</strong> <?php echo htmlspecialchars($m['nombre']); ?>: -<?php echo (int)$m['cantidad']; ?> <em>(Motivo: <?php echo htmlspecialchars($m['motivo']); ?>)</em></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<script>
    var carrito = new Array();
    var sumaTotal = 0;

    function agregarProducto(nombre, precio) {
        carrito.push({ nombre: nombre, precio: precio });
        sumaTotal = sumaTotal + precio;
        actualizarVista();
    }

    function agregarModificador(mod) {
        if (carrito.length === 0) {
            alert("Primero selecciona un producto del menu.");
            return;
        }
        var extra = (mod === 'Extra Queso') ? 500 : 0;
        carrito.push({ nombre: "  -> (" + mod + ")", precio: extra });
        sumaTotal = sumaTotal + extra;
        actualizarVista();
    }

    function limpiarPedido() {
        carrito = new Array();
        sumaTotal = 0;
        actualizarVista();
    }

    function actualizarVista() {
        var lista = document.getElementById('lista');
        lista.innerHTML = '';
        var resumen = new Array();

        carrito.forEach(function(item) {
            var li = document.createElement('li');
            var a = document.createElement('span'); a.textContent = '1x ' + item.nombre;
            var b = document.createElement('span'); b.textContent = '$' + item.precio.toLocaleString('es-CL');
            li.appendChild(a); li.appendChild(b);
            lista.appendChild(li);
            resumen.push(item.nombre);
        });

        document.getElementById('total').innerText = sumaTotal.toLocaleString('es-CL');
        document.getElementById('input_productos').value = resumen.join(', ');
        document.getElementById('input_total').value = sumaTotal;
    }
</script>

</body>
</html>

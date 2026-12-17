<?php
require 'auth.php';
requiere_login();   // RNF-06: el cierre de caja requiere usuario y contraseña
require 'db.php';
$hoy = date('Y-m-d');

$q = $pdo->prepare("SELECT medio_pago, COUNT(*) AS pedidos, SUM(total) AS monto FROM comandas WHERE DATE(creada) = ? GROUP BY medio_pago ORDER BY medio_pago");
$q->execute(array($hoy));
$porMedio = $q->fetchAll();
$totalGeneral = 0; $totalPedidos = 0;
foreach ($porMedio as $r) { $totalGeneral += (int)$r['monto']; $totalPedidos += (int)$r['pedidos']; }

$q = $pdo->prepare("SELECT * FROM comandas WHERE DATE(creada) = ? ORDER BY id");
$q->execute(array($hoy));
$pedidos = $q->fetchAll();

$q = $pdo->prepare("SELECT m.*, i.nombre, i.unidad FROM mermas m JOIN insumos i ON i.clave = m.insumo WHERE DATE(m.fecha) = ? ORDER BY m.id");
$q->execute(array($hoy));
$mermas = $q->fetchAll();

function clp($n) { return '$' . number_format((int)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cierre de Caja - El Bajón de los Andes</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 15px; }
        .hoja { max-width: 900px; margin: auto; background: white; border: 3px solid #1e293b; border-radius: 10px; overflow: hidden; }
        .header { background: #1e3a8a; color: white; padding: 15px; text-align: center; font-size: 20px; font-weight: bold; }
        .cuerpo { padding: 20px; }
        h3 { color: #1e3a8a; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; margin-top: 25px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #1e3a8a; color: white; text-align: left; padding: 8px; }
        td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
        .total { font-size: 22px; font-weight: bold; text-align: right; margin-top: 15px; }
        .btn { background: #22c55e; color: white; border: none; padding: 12px 20px; font-weight: bold; border-radius: 8px; cursor: pointer; margin-top: 15px; }
        .vacio { color: #64748b; font-style: italic; }
        @media print { .btn { display: none; } }
    </style>
</head>
<body>
<div class="hoja">
    <div class="header">CIERRE DE CAJA - EL BAJÓN DE LOS ANDES</div>
    <div class="cuerpo">
        <p><strong>Fecha:</strong> <?php echo date('d-m-Y'); ?> &nbsp;|&nbsp; <strong>Emitido:</strong> <?php echo date('H:i:s'); ?> &nbsp;|&nbsp; <strong>Responsable:</strong> <?php echo htmlspecialchars(usuario_actual()); ?> &nbsp;|&nbsp; <a href="logout.php">Cerrar sesión</a></p>

        <h3>Ingresos por medio de pago</h3>
        <?php if (empty($porMedio)): ?>
            <p class="vacio">Aún no hay ventas registradas hoy.</p>
        <?php else: ?>
            <table>
                <tr><th>Medio de pago</th><th>Pedidos</th><th>Monto</th></tr>
                <?php foreach ($porMedio as $r): ?>
                    <tr><td><?php echo htmlspecialchars($r['medio_pago']); ?></td><td><?php echo (int)$r['pedidos']; ?></td><td><?php echo clp($r['monto']); ?></td></tr>
                <?php endforeach; ?>
            </table>
            <div class="total">TOTAL DEL TURNO (<?php echo $totalPedidos; ?> pedidos): <?php echo clp($totalGeneral); ?></div>
        <?php endif; ?>

        <h3>Detalle de pedidos</h3>
        <?php if (empty($pedidos)): ?>
            <p class="vacio">Sin pedidos.</p>
        <?php else: ?>
            <table>
                <tr><th>N.º</th><th>Hora</th><th>Detalle</th><th>Pago</th><th>Estado</th><th>Total</th></tr>
                <?php foreach ($pedidos as $p): ?>
                    <tr>
                        <td>#<?php echo (int)$p['id']; ?></td>
                        <td><?php echo date('H:i', strtotime($p['creada'])); ?></td>
                        <td><?php echo htmlspecialchars($p['detalle']); ?></td>
                        <td><?php echo htmlspecialchars($p['medio_pago']); ?></td>
                        <td><?php echo $p['estado'] === 'lista' ? 'Despachado' : 'En cocina'; ?></td>
                        <td><?php echo clp($p['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h3>Mermas del turno</h3>
        <?php if (empty($mermas)): ?>
            <p class="vacio">Sin mermas registradas.</p>
        <?php else: ?>
            <table>
                <tr><th>Hora</th><th>Insumo</th><th>Cantidad</th><th>Motivo</th></tr>
                <?php foreach ($mermas as $m): ?>
                    <tr><td><?php echo date('H:i', strtotime($m['fecha'])); ?></td><td><?php echo htmlspecialchars($m['nombre']); ?></td><td><?php echo (int)$m['cantidad'] . ' ' . htmlspecialchars($m['unidad']); ?></td><td><?php echo htmlspecialchars($m['motivo']); ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <button class="btn" onclick="window.print()">🖨️ Imprimir informe de cierre</button>
    </div>
</div>
</body>
</html>

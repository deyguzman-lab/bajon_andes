<?php
require 'db.php';

if (isset($_GET['despachar'])) {
    $pdo->prepare("UPDATE comandas SET estado = 'lista' WHERE id = ?")->execute(array((int)$_GET['despachar']));
    header("Location: cocina.php");
    exit;
}

$comandas = $pdo->query("SELECT * FROM comandas WHERE estado = 'pendiente' ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="1">
    <title>KDS Cocina - El Bajón de los Andes</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: white; margin: 0; padding: 20px; }
        .header { background: #16a34a; padding: 15px; text-align: center; font-size: 22px; font-weight: bold; border-radius: 8px; margin-bottom: 20px; }
        .grid-kds { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .tarjeta { background: #1e293b; border: 2px solid #38bdf8; border-radius: 8px; padding: 15px; display: flex; flex-direction: column; justify-content: space-between; }
        .tarjeta.urgente { border-color: #ef4444; }
        .tarjeta-header { display: flex; justify-content: space-between; border-bottom: 1px solid #475569; padding-bottom: 10px; margin-bottom: 10px; font-weight: bold; color: #38bdf8; }
        .espera { font-size: 13px; color: #94a3b8; margin-bottom: 10px; }
        .urgente .espera { color: #f87171; font-weight: bold; }
        .detalle { font-size: 18px; line-height: 1.5; margin-bottom: 20px; }
        .btn-despachar { display: block; background: #22c55e; color: white; text-align: center; padding: 12px; text-decoration: none; font-weight: bold; border-radius: 6px; }
        .btn-despachar:hover { background: #15803d; }
        .vacio { text-align: center; color: #94a3b8; font-size: 18px; margin-top: 50px; }
    </style>
</head>
<body>

<div class="header">MONITOR DE COCINA (KDS) - ÓRDENES EN TIEMPO REAL (PAPERLESS)</div>

<?php if (empty($comandas)): ?>
    <div class="vacio">No hay comandas pendientes en preparación. Esperando pedidos desde caja...</div>
<?php else: ?>
    <div class="grid-kds">
        <?php foreach ($comandas as $orden):
            $minutos = (int)floor((time() - strtotime($orden['creada'])) / 60);
        ?>
            <div class="tarjeta <?php echo $minutos >= 8 ? 'urgente' : ''; ?>">
                <div>
                    <div class="tarjeta-header">
                        <span>PEDIDO #<?php echo (int)$orden['id']; ?></span>
                        <span>Hora: <?php echo date('H:i:s', strtotime($orden['creada'])); ?></span>
                    </div>
                    <div class="espera">Espera: <?php echo $minutos; ?> min <?php echo $minutos >= 8 ? '(supera la meta de 8 min)' : ''; ?></div>
                    <div class="detalle">
                        <?php echo str_replace(', ', '<br>• ', '• ' . htmlspecialchars($orden['detalle'])); ?>
                    </div>
                </div>
                <a href="cocina.php?despachar=<?php echo (int)$orden['id']; ?>" class="btn-despachar">✓ PEDIDO LISTO / DESPACHAR</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</body>
</html>

<?php
require 'db.php';
$stock = leer_stock($pdo);
$catalogo = cargar_catalogo($pdo, $stock);
// La dirección del QR se arma con el host desde el que se abre la página
// (para escanearlo con un celular, abre el sistema con la IP del computador, ej. http://192.168.1.20/bajon_andes/index.php)
$url_menu = "http://" . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . "/menu_qr.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú Digital QR - El Bajón de los Andes</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: white; margin: 0; padding: 15px; }
        .movil { max-width: 420px; margin: auto; background: #1e293b; border-radius: 15px; overflow: hidden; border: 2px solid #38bdf8; }
        .banner { background: #1e3a8a; padding: 20px; text-align: center; }
        .banner h1 { margin: 0; font-size: 22px; }
        .banner p { margin: 5px 0 0 0; font-size: 13px; color: #cbd5e1; }
        .plato { padding: 15px; border-bottom: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .plato h4 { margin: 0 0 5px 0; color: #38bdf8; font-size: 17px; }
        .plato p { margin: 0; font-size: 13px; color: #94a3b8; }
        .precio { font-size: 18px; font-weight: bold; color: #22c55e; }
        .agotado { background: #dc2626; color: white; padding: 4px 8px; border-radius: 5px; font-size: 12px; font-weight: bold; }
        .qr-box { text-align: center; padding: 20px; background: white; color: #0f172a; }
    </style>
</head>
<body>

<div class="movil">
    <div class="banner">
        <h1>🌭 EL BAJÓN DE LOS ANDES</h1>
        <p>Carta Digital Rápida - Pide en ventanilla</p>
    </div>

    <?php foreach ($catalogo as $p): if (!$p['activo']) { continue; } ?>
    <div class="plato">
        <div>
            <h4><?php echo htmlspecialchars($p['nombre']); ?></h4>
            <p><?php echo htmlspecialchars($p['descripcion']); ?></p>
        </div>
        <div>
            <?php if (!$p['disponible']): ?>
                <span class="agotado">AGOTADO</span>
            <?php else: ?>
                <span class="precio">$<?php echo number_format((int)$p['precio'], 0, ',', '.'); ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="qr-box">
        <strong>📱 Escanea para compartir la carta</strong><br><br>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=<?php echo urlencode($url_menu); ?>" alt="Código QR Menú">
    </div>
</div>

</body>
</html>

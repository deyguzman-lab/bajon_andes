<?php
// Conexión a MySQL (XAMPP: usuario root sin contraseña). Crea la base de datos, las tablas y los datos iniciales la primera vez.
date_default_timezone_set('America/Santiago');

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'bajon_andes';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;charset=utf8mb4", $DB_USER, $DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo->exec("USE `$DB_NAME`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS insumos (
        clave VARCHAR(20) PRIMARY KEY,
        nombre VARCHAR(60) NOT NULL,
        unidad VARCHAR(10) NOT NULL,
        stock INT NOT NULL,
        stock_inicial INT NOT NULL,
        minimo INT NOT NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS comandas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        detalle TEXT NOT NULL,
        total INT NOT NULL,
        medio_pago VARCHAR(20) NOT NULL,
        estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
        creada DATETIME NOT NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS mermas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        insumo VARCHAR(20) NOT NULL,
        cantidad INT NOT NULL,
        motivo VARCHAR(80) NOT NULL,
        fecha DATETIME NOT NULL,
        FOREIGN KEY (insumo) REFERENCES insumos(clave)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(30) NOT NULL UNIQUE,
        clave_hash VARCHAR(255) NOT NULL,
        nombre VARCHAR(60) NOT NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(60) NOT NULL UNIQUE,
        descripcion VARCHAR(160) NOT NULL DEFAULT '',
        precio INT NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS recetas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        producto_id INT NOT NULL,
        insumo VARCHAR(20) NOT NULL,
        cantidad INT NOT NULL,
        UNIQUE KEY uq_receta (producto_id, insumo),
        FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
        FOREIGN KEY (insumo) REFERENCES insumos(clave)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS log_menu (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(30) NOT NULL,
        accion VARCHAR(30) NOT NULL,
        detalle VARCHAR(255) NOT NULL,
        fecha DATETIME NOT NULL
    ) ENGINE=InnoDB");

    // ----- Datos iniciales (solo si las tablas están vacías) -----
    if ((int)$pdo->query("SELECT COUNT(*) FROM insumos")->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO insumos (clave, nombre, unidad, stock, stock_inicial, minimo) VALUES
            ('pan',    'Pan de completo/frita', 'unid.', 20,   20,   3),
            ('carne',  'Carne churrasco',       'gr.',   2500, 2500, 300),
            ('palta',  'Palta Hass',            'gr.',   800,  800,  80),
            ('tomate', 'Tomate picado',         'gr.',   1500, 1500, 200),
            ('papas',  'Papas prefritas',       'gr.',   3000, 3000, 500)");
    }
    if ((int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn() === 0) {
        // Usuario inicial: encargada / bajon2026 (la contraseña se guarda cifrada)
        $pdo->prepare("INSERT INTO usuarios (usuario, clave_hash, nombre) VALUES (?, ?, ?)")
            ->execute(array('encargada', password_hash('bajon2026', PASSWORD_DEFAULT), 'Encargada del local'));
    }
    if ((int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn() === 0) {
        $iniciales = array(
            array('Completo Italiano', 'Vienesa, palta Hass molida, tomate y mayo casera.', 3000, array('pan' => 1, 'palta' => 80, 'tomate' => 50)),
            array('As Italiano', 'Churrasco picado a la plancha, palta, tomate y mayo.', 3500, array('pan' => 1, 'carne' => 120, 'palta' => 80, 'tomate' => 50)),
            array('Chacarero', 'Churrasco, porotos verdes, tomate y ají verde.', 4500, array('pan' => 1, 'carne' => 150, 'tomate' => 60)),
            array('Papas Fritas', 'Crujientes con aderezos a elección.', 2500, array('papas' => 250))
        );
        $insP = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, activo) VALUES (?, ?, ?, 1)");
        $insR = $pdo->prepare("INSERT INTO recetas (producto_id, insumo, cantidad) VALUES (?, ?, ?)");
        foreach ($iniciales as $p) {
            $insP->execute(array($p[0], $p[1], $p[2]));
            $idProd = (int)$pdo->lastInsertId();
            foreach ($p[3] as $clave => $cant) { $insR->execute(array($idProd, $clave, $cant)); }
        }
    }
} catch (PDOException $e) {
    die("<p style='font-family:Arial;color:#991b1b'>No se pudo conectar a la base de datos: " . htmlspecialchars($e->getMessage()) .
        "<br>Verifica que MySQL esté iniciado en XAMPP.</p>");
}

// Stock actual indexado por clave: $stock['palta']['stock']
function leer_stock($pdo) {
    return $pdo->query("SELECT clave, nombre, unidad, stock, minimo FROM insumos ORDER BY FIELD(clave,'pan','carne','palta','tomate','papas')")
               ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

// Catálogo de productos con su receta y su disponibilidad según el stock
function cargar_catalogo($pdo, $stock) {
    $prods = $pdo->query("SELECT id, nombre, descripcion, precio, activo FROM productos ORDER BY id")->fetchAll();
    $porProducto = array();
    foreach ($pdo->query("SELECT producto_id, insumo, cantidad FROM recetas")->fetchAll() as $r) {
        $porProducto[$r['producto_id']][$r['insumo']] = (int)$r['cantidad'];
    }
    $catalogo = array();
    foreach ($prods as $p) {
        $p['receta'] = isset($porProducto[$p['id']]) ? $porProducto[$p['id']] : array();
        $p['disponible'] = true;
        $p['motivo'] = '';
        if (empty($p['receta'])) {
            $p['disponible'] = false; $p['motivo'] = 'SIN RECETA';
        } else {
            foreach ($p['receta'] as $ins => $cant) {
                if (isset($stock[$ins]) && (int)$stock[$ins]['stock'] < $cant) {
                    $p['disponible'] = false; $p['motivo'] = 'SIN ' . strtoupper($stock[$ins]['nombre']);
                    break;
                }
            }
        }
        $catalogo[] = $p;
    }
    return $catalogo;
}

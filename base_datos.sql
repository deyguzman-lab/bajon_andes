-- Base de datos del prototipo "El Bajón de los Andes" (MySQL / phpMyAdmin)
-- Nota: db.php crea todo esto automáticamente (incluido el usuario "encargada" con contraseña cifrada).
-- Este archivo sirve para mostrar el modelo o importarlo a mano.
CREATE DATABASE IF NOT EXISTS bajon_andes CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bajon_andes;

CREATE TABLE IF NOT EXISTS insumos (clave VARCHAR(20) PRIMARY KEY, nombre VARCHAR(60) NOT NULL, unidad VARCHAR(10) NOT NULL, stock INT NOT NULL, stock_inicial INT NOT NULL, minimo INT NOT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS comandas (id INT AUTO_INCREMENT PRIMARY KEY, detalle TEXT NOT NULL, total INT NOT NULL, medio_pago VARCHAR(20) NOT NULL, estado VARCHAR(12) NOT NULL DEFAULT 'pendiente', creada DATETIME NOT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS mermas (id INT AUTO_INCREMENT PRIMARY KEY, insumo VARCHAR(20) NOT NULL, cantidad INT NOT NULL, motivo VARCHAR(80) NOT NULL, fecha DATETIME NOT NULL, FOREIGN KEY (insumo) REFERENCES insumos(clave)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS usuarios (id INT AUTO_INCREMENT PRIMARY KEY, usuario VARCHAR(30) NOT NULL UNIQUE, clave_hash VARCHAR(255) NOT NULL, nombre VARCHAR(60) NOT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS productos (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(60) NOT NULL UNIQUE, descripcion VARCHAR(160) NOT NULL DEFAULT '', precio INT NOT NULL, activo TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recetas (id INT AUTO_INCREMENT PRIMARY KEY, producto_id INT NOT NULL, insumo VARCHAR(20) NOT NULL, cantidad INT NOT NULL, UNIQUE KEY uq_receta (producto_id, insumo), FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE, FOREIGN KEY (insumo) REFERENCES insumos(clave)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS log_menu (id INT AUTO_INCREMENT PRIMARY KEY, usuario VARCHAR(30) NOT NULL, accion VARCHAR(30) NOT NULL, detalle VARCHAR(255) NOT NULL, fecha DATETIME NOT NULL) ENGINE=InnoDB;

INSERT INTO insumos (clave, nombre, unidad, stock, stock_inicial, minimo) VALUES
 ('pan','Pan de completo/frita','unid.',20,20,3), ('carne','Carne churrasco','gr.',2500,2500,300), ('palta','Palta Hass','gr.',800,800,80),
 ('tomate','Tomate picado','gr.',1500,1500,200), ('papas','Papas prefritas','gr.',3000,3000,500);
INSERT INTO productos (nombre, descripcion, precio, activo) VALUES
 ('Completo Italiano','Vienesa, palta Hass molida, tomate y mayo casera.',3000,1), ('As Italiano','Churrasco picado a la plancha, palta, tomate y mayo.',3500,1),
 ('Chacarero','Churrasco, porotos verdes, tomate y ají verde.',4500,1), ('Papas Fritas','Crujientes con aderezos a elección.',2500,1);
INSERT INTO recetas (producto_id, insumo, cantidad) VALUES
 (1,'pan',1),(1,'palta',80),(1,'tomate',50), (2,'pan',1),(2,'carne',120),(2,'palta',80),(2,'tomate',50), (3,'pan',1),(3,'carne',150),(3,'tomate',60), (4,'papas',250);

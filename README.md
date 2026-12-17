# El Bajón de los Andes – Sistema POS y KDS (prototipo)

Prototipo web del Sistema de Pedidos y Administración Móvil para el Food Truck "El Bajón de los Andes".
Proyecto de Ingeniería de Requisitos (RQY1101), Duoc UC. Autora: Deyanira Guzmán Valenzuela.

## Tecnologías
PHP 8 (PDO), MySQL, HTML/CSS/JavaScript. Servidor local XAMPP (Apache + MySQL).

## Instalación
1. Copiar la carpeta `bajon_andes` en `C:\xampp\htdocs\`.
2. Iniciar **Apache** y **MySQL** en el panel de XAMPP.
3. Abrir `http://localhost/bajon_andes/index.php`.
   La base de datos `bajon_andes`, sus tablas y los datos iniciales se crean automáticamente (ver `db.php`).
   El modelo también está en `base_datos.sql`.

## Acceso de administración
- Usuario: `encargada`
- Contraseña: `bajon2026`

## Módulos e historias de usuario
| Archivo | Descripción | Historias |
|---|---|---|
| `index.php` | POS: pedidos, modificadores, medio de pago, stock en vivo y mermas | HU-01, HU-02, HU-05B, HU-07 |
| `cocina.php` | Monitor de cocina (KDS), se actualiza cada segundo | HU-03 |
| `menu_qr.php` | Menú digital con código QR | HU-04B |
| `cierre.php` | Informe de cierre de caja (requiere login) | HU-06 |
| `admin_menu.php` | Administración del menú con registro de cambios (requiere login) | HU-04A |
| `admin_recetas.php` | Administración de recetas por producto (requiere login) | HU-05A |
| `login.php`, `logout.php`, `auth.php` | Autenticación con usuario y contraseña | RNF-06 |

## Base de datos
Tablas: `insumos`, `productos`, `recetas`, `comandas`, `mermas`, `usuarios`, `log_menu`.

## Demostración rápida
`index.php?reset_demo=1` repone el stock y borra los pedidos y mermas para empezar una demo limpia.

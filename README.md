# Bellugapp Pro (Comanda Pro)

Sistema de gestión para restaurantes: SPA sin framework construida sobre **PHP + HTMX + MySQL/MariaDB**
(con soporte SQLite heredado). Sin paso de compilación, sin Node.js.

## Requisitos

- PHP 8.1+ con `pdo_mysql` (y `pdo_sqlite` si se usa el motor SQLite)
- MySQL 8.0+ / MariaDB 10.4+
- Servidor web (WampServer, XAMPP, Apache, Nginx…)

## Instalación

1. Clonar el repositorio dentro del webroot (ej. `C:\wamp64\www\bellup`).

2. Crear la configuración local a partir de las plantillas:

   ```bash
   cp config.example.php config.php
   cp db_config.example.php db_config.php
   ```

   Ajustar en `db_config.php` el motor (`DB_DRIVER`) y las credenciales.

3. Importar la base de datos (estructura + datos de ejemplo):

   ```bash
   mysql -u root -p < database/bellup.sql
   ```

   El script crea la base `bellup` si no existe, carga las 21 tablas y los datos iniciales.

4. Abrir `http://localhost/bellup/` en el navegador.

## Usuarios de demostración

| Rol     | Usuario      | PIN  |
|---------|--------------|------|
| Admin   | Admin Demo   | 1234 |
| Mesero  | Mesero Demo  | 1111 |
| Caja    | Caja Demo    | 2222 |
| Cocina  | Cocina Demo  | 3333 |

> Cambiar estos PIN antes de usar el sistema en producción.

## Base de datos

- `database/bellup.sql` — volcado completo (estructura + datos) para MySQL/MariaDB.
- `cm_mysql.sql` — solo estructura para MySQL/MariaDB.
- `cm.sql` — esquema original de SQLite.
- `comanda.db` — base SQLite heredada (motor alternativo).

Scripts de mantenimiento: `setup_mysql.php` (crea el esquema MySQL),
`migrate_sqlite_to_mysql.php` (migra datos de SQLite a MySQL), `setup.php` / `migrate*.php` (SQLite).

## Arquitectura

Ver [CLAUDE.md](CLAUDE.md) para el detalle de rutas, targets HTMX, polling global,
esquema de base de datos y convenciones del proyecto.

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# Contexto del Proyecto - Bellugapp Pro (Comanda Pro)

Sistema de gestión para restaurantes: SPA sin framework construida sobre PHP + HTMX + SQLite. Sin paso de compilación, sin Node.js.

## Comandos de desarrollo

```bash
# Resetear base de datos completa (borra WAL y recrea desde cm.sql)
php setup.php

# Reset autónomo (sin dependencias externas)
php setup_atomic.php

# Migración puntual (agrega columna is_paid a order_items)
php migrate.php

# Inspeccionar esquema actual
php temp_schema.php
```

El servidor de desarrollo es WampServer. La URL depende del nombre de la carpeta donde esté instalado el proyecto (ej. `http://localhost/[carpeta]/`).

## Arquitectura

### Flujo de autenticación

```
index.php  →  actions/login/select_user.php  →  pin_pad.php  →  verify_pin.php
                                                                       ↓ (HX-Redirect: ./)
                                                             actions/dashboard.php
                                                                       ↓ (hx-trigger="load")
                                                             actions/{role}/home.php
```

`dashboard.php` es el shell autenticado que contiene el sidebar, la nav móvil y los scripts de polling global.

### Rutas y targets HTMX

- Acciones del servidor: `actions/[rol]/[accion].php` (ruta relativa a la raíz del proyecto, sin `/` inicial ni prefijo de carpeta)
- Target principal: `#dashboard-content` (contenido de cada módulo)
- Target de modales: `#modal-container`

El proyecto usa **rutas relativas puras** en todos los atributos `hx-*`, llamadas `fetch()` y enlaces `href`. Dado que todo el contenido se inyecta en `index.php` (el browser siempre está en la URL raíz), las rutas relativas se resuelven correctamente sin importar en qué subcarpeta del servidor esté instalada la aplicación.

Para llamadas HTMX desde JS (sin atributo `hx-*`), usar `htmx.ajax('GET', url, '#modal-container')`. Después de insertar HTML dinámicamente que contiene atributos `hx-*`, llamar `htmx.process(el)` para registrarlos.

### Polling global (dashboard.php)

Tres funciones de JS vanilla corren con `setInterval` de 3 segundos, definidas en `dashboard.php` y persistentes a través de los swaps de HTMX:

- `globalPollCashierOrders()` — guarda en `#cashier-module .space-y-3`; usa `AbortController`-style; aplica merge diff de tarjetas
- `globalPollTableStatus()` — actualiza colores y badges en `[data-table-id]` dentro de `#waiter-module`
- `globalPollKitchen()` — actualiza tarjetas en `#kitchen-orders-container`; usa `window._kitchenPollController` (AbortController); reconstruye card si cambia el set de items, o hace update quirúrgico si solo cambia el status

Cada función **sale inmediatamente** si su elemento raíz de módulo no está en el DOM (`#cashier-module`, `#waiter-module`, `#kitchen-orders-container`). Esto evita trabajo innecesario cuando ese rol no está activo.

- `_updateKitchenTimers()` corre con `setInterval` de 30 s y actualiza los cronómetros `.k-timer[data-ts]`
- `window.markItemReady(itemId)` es una función global que hace POST a `actions/kitchen/mark_ready.php` y llama `globalPollKitchen()`
- `window.forceKitchenPoll()` aborta el poll en curso y lanza uno nuevo inmediatamente

Las notificaciones de audio usan Web Audio API (síntesis de tonos, sin archivos de audio). El contexto de audio (`window._audioCtx`) se inicializa en el primer click del usuario.

El evento HTMX custom `ordersChanged` disparado sobre `body` hace que `cashier/home.php` se recargue completamente (`hx-trigger="ordersChanged from:body"`).

### Sesión PHP

Claves en `$_SESSION`: `user_id`, `user_name`, `user_role`, `station_id`.

`requireAuth(array $allowedRoles = [])` en `actions/middleware.php` protege cada acción. Si la sesión expiró envía `HX-Redirect: ./`; si el rol no tiene permiso devuelve 403 con HTML de error.

### Base de datos

`database.php` expone `getDB()` como singleton que retorna un PDO con:
- `foreign_keys = ON`, `journal_mode = WAL`, `synchronous = NORMAL`
- `ERRMODE_EXCEPTION` + `FETCH_ASSOC` por defecto

Archivo: `comanda.db` (SQLite 3). El esquema completo vive en `cm.sql`.

**Tablas principales:**

| Tabla | Descripción |
|---|---|
| `users` | Personal; roles: `ADMIN`, `CASHIER`, `WAITER`, `KITCHEN` |
| `preparation_stations` | Estaciones de preparación (Cocina, Barra, etc.) que filtran la vista de Cocina |
| `areas` / `tables` | Zonas y mesas; `tables.status`: `FREE`, `OCCUPIED`, `RESERVED` |
| `products` / `product_extras` | Catálogo; `products.station_id` → enruta el ítem a la estación correcta en cocina |
| `product_favorites` | Orden de favoritos en el POS |
| `customers` | Datos de cliente para órdenes de delivery/directas |
| `orders` / `order_items` / `order_item_extras` | Ventas; ver estados abajo |
| `payments` | Pagos; `method`: `CASH`, `CARD`, `TRANSFER`, `OTHER` |
| `shift_reports` | Turnos de caja |
| `currencies` | Divisas con tasa de cambio; `is_system_base=1` es la moneda base |
| `company_info` | Nombre, dirección, teléfono y logo del negocio |
| `system_config` | Configuración global (tema visual, licencia, moneda base) |
| `module_status` | Activación de módulos por nombre |
| `notifications` / `events` | Registro de eventos del sistema |
| `stock_purchases` | **Creada lazily** la primera vez que se carga `actions/admin/stock.php` |

**Estados de orden:** `PENDING`, `READY`, `SERVED` (`order_items.status`); `OPEN`, `CLOSED` (`orders.status`).
**Tipos de orden:** `DINE_IN`, `DIRECT`, `DELIVERY`.

**Cálculo del total:** Usar siempre el subquery SQL `calc_total` (suma de `unit_price * quantity` + extras), no `orders.total`. El campo `orders.total` es una suma acumulada denormalizada que se incrementa al agregar ítems pero no se recalcula automáticamente.

**Timestamps:** Usar `datetime('now','localtime')` en los `INSERT`s, no `NOW()` (SQLite no lo reconoce).

**IDs:** Generados con `uniqid()` y prefijo de entidad: `ord_` (órdenes), `oi_` (order_items), `oie_` (order_item_extras), `pay_` (pagos).

### Temas visuales

Variables CSS definidas en `index.php` (`--color-primary`, `--color-secondary`, `--color-bg-main`). La clase en `<body>` activa el tema: `theme-restaurant` (naranja), `theme-liquor` (morado), etc. Actualmente el tema está hardcodeado como `theme-restaurant` en `index.php`; `system_config.visual_theme` existe pero no se aplica dinámicamente en el arranque.

## Convenciones

- **Rutas agnósticas:** Usar siempre rutas relativas sin barra inicial (`actions/[rol]/[accion].php`). Nunca hardcodear el nombre del subdirectorio. Para `HX-Redirect` a la raíz usar `./`; para `Location` en redirects de navegación completa (ej. logout) usar `../../` según la profundidad del archivo.
- **PHP:** Procedural sin framework. PDO siempre con `FETCH_ASSOC` y sentencias preparadas.
- **HTMX:** Atributos `hx-*` para toda comunicación con el servidor. HTMX 2.0.4 via CDN.
- **Tailwind CSS:** Via CDN, v3. Clases preferidas: `rounded-2xl`, sombras suaves, `animate-fade-in`.
- **Nomenclatura BD:** `snake_case` en tablas y columnas.

## Notas importantes

- `helpers.php` contiene `sendFragment()` y `sendSignals()` pensadas para Datastar (event-stream). **No se usan** — el proyecto usa HTMX polling. No importar ni extender este archivo para nuevas funciones.
- Los scripts `setup.php`/`setup_atomic.php` incluyen delays de 50 ms y borrado explícito de archivos WAL para evitar bloqueos de Windows sobre SQLite.
- No hay tests automatizados ni pipeline CI/CD.
- `order_items.is_paid` fue agregado vía `migrate.php` (no está en `cm.sql`); ejecutar `migrate.php` si se resetea la BD con `setup.php`.

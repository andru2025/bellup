-- ==========================================================
-- CONFIGURACIÓN INICIAL DE RENDIMIENTO
-- ==========================================================
PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;

-- ==========================================================
-- 1. INFRAESTRUCTURA Y PERSONAL
-- ==========================================================

CREATE TABLE IF NOT EXISTS preparation_stations (
  id TEXT PRIMARY KEY NOT NULL,
  name TEXT NOT NULL, -- Ej: 'Cocina', 'Coctelería'
  active INTEGER NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
  id TEXT PRIMARY KEY NOT NULL,
  name TEXT NOT NULL,
  role TEXT NOT NULL, -- ADMIN, WAITER, CASHIER, KITCHEN
  pin TEXT NOT NULL,
  station_id TEXT, -- Relación con estación de labor
  active INTEGER NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (station_id) REFERENCES preparation_stations(id)
);

CREATE TABLE IF NOT EXISTS areas (
  id TEXT PRIMARY KEY NOT NULL,
  name TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS tables (
  id TEXT PRIMARY KEY NOT NULL,
  number TEXT NOT NULL,
  area_id TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'FREE', -- FREE, OCCUPIED, RESERVED
  waiter_id TEXT,
  FOREIGN KEY (area_id) REFERENCES areas(id),
  FOREIGN KEY (waiter_id) REFERENCES users(id)
);

-- ==========================================================
-- 2. CATÁLOGO Y PRODUCTOS
-- ==========================================================

CREATE TABLE IF NOT EXISTS products (
  id TEXT PRIMARY KEY NOT NULL,
  name TEXT NOT NULL,
  category TEXT,
  price REAL NOT NULL DEFAULT 0.00,
  is_available INTEGER NOT NULL DEFAULT 1,
  allow_extras INTEGER NOT NULL DEFAULT 0,
  description TEXT,
  image_url TEXT,
  station_id TEXT, -- Donde se prepara
  FOREIGN KEY (station_id) REFERENCES preparation_stations(id)
);

CREATE TABLE IF NOT EXISTS product_extras (
  id TEXT PRIMARY KEY NOT NULL,
  product_id TEXT NOT NULL,
  name TEXT NOT NULL,
  price REAL NOT NULL DEFAULT 0.00,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS product_favorites (
  product_id TEXT PRIMARY KEY NOT NULL,
  position INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ==========================================================
-- 3. CLIENTES Y VENTAS
-- ==========================================================

CREATE TABLE IF NOT EXISTS customers (
  id TEXT PRIMARY KEY NOT NULL,
  customer_name TEXT,
  customer_doc TEXT,
  telefono TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
  id TEXT PRIMARY KEY NOT NULL,
  table_id TEXT,
  table_name TEXT,
  area_name TEXT,
  waiter_id TEXT,
  waiter_name TEXT,
  customer_id TEXT,
  customer_name TEXT,
  customer_doc TEXT,
  customer_phone TEXT,
  delivery_address TEXT,
  status TEXT NOT NULL DEFAULT 'OPEN', -- OPEN, CLOSED
  type TEXT NOT NULL DEFAULT 'DINE_IN', -- DINE_IN, DIRECT, DELIVERY
  total REAL NOT NULL DEFAULT 0.00,
  paid_amount REAL NOT NULL DEFAULT 0.00,
  closed_at DATETIME,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (table_id) REFERENCES tables(id),
  FOREIGN KEY (waiter_id) REFERENCES users(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE IF NOT EXISTS order_items (
  id TEXT PRIMARY KEY NOT NULL,
  order_id TEXT NOT NULL,
  product_id TEXT,
  product_name TEXT NOT NULL,
  quantity INTEGER NOT NULL DEFAULT 1,
  unit_price REAL NOT NULL DEFAULT 0.00,
  notes TEXT,
  status TEXT NOT NULL DEFAULT 'PENDING', -- PENDING, READY, SERVED
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS order_item_extras (
  id TEXT PRIMARY KEY NOT NULL,
  order_item_id TEXT NOT NULL,
  name TEXT NOT NULL,
  price REAL NOT NULL DEFAULT 0.00,
  FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE
);

-- ==========================================================
-- 4. FINANZAS Y CONTROL
-- ==========================================================

CREATE TABLE IF NOT EXISTS currencies (
  id TEXT PRIMARY KEY NOT NULL,
  code TEXT NOT NULL UNIQUE,
  symbol TEXT NOT NULL DEFAULT '$',
  rate REAL NOT NULL DEFAULT 1.0000,
  is_system_base INTEGER NOT NULL DEFAULT 0,
  is_favorite INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS payments (
  id TEXT PRIMARY KEY NOT NULL,
  order_id TEXT NOT NULL,
  amount REAL NOT NULL DEFAULT 0.00,
  method TEXT NOT NULL DEFAULT 'CASH', -- CASH, CARD, TRANSFER, OTHER
  currency_code TEXT,
  exchange_rate REAL,
  original_amount REAL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS shift_reports (
  id TEXT PRIMARY KEY NOT NULL,
  opened_at DATETIME NOT NULL,
  closed_at DATETIME,
  starting_amount REAL NOT NULL DEFAULT 0.00,
  total_sales REAL NOT NULL DEFAULT 0.00,
  order_count INTEGER NOT NULL DEFAULT 0,
  opened_by TEXT,
  closed_by TEXT,
  FOREIGN KEY (opened_by) REFERENCES users(id),
  FOREIGN KEY (closed_by) REFERENCES users(id)
);

-- ==========================================================
-- 5. SISTEMA, EVENTOS Y LICENCIAS
-- ==========================================================

CREATE TABLE IF NOT EXISTS system_config (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  visual_theme TEXT DEFAULT 'restaurant', -- fast_food, pizzeria, restaurant, liquor_store
  license_key TEXT,
  license_status INTEGER DEFAULT 0,
  expiration_date DATETIME,
  base_currency_id TEXT,
  FOREIGN KEY (base_currency_id) REFERENCES currencies(id)
);

CREATE TABLE IF NOT EXISTS module_status (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  module_name TEXT UNIQUE, -- waiter, cashier, admin, kitchen, delivery
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  type TEXT NOT NULL,
  payload TEXT NOT NULL, -- Guardar JSON como TEXT
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  role TEXT NOT NULL, -- ADMIN, WAITER, CASHIER, KITCHEN
  message TEXT NOT NULL,
  order_id TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME,
  FOREIGN KEY (order_id) REFERENCES orders(id)
);

CREATE TABLE IF NOT EXISTS company_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  address TEXT NOT NULL,
  phone TEXT NOT NULL,
  logo_url TEXT
);

-- ==========================================================
-- 6. ÍNDICES DE RENDIMIENTO (WATCHDOG OPTIMIZED)
-- ==========================================================
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_tables_status ON tables(status);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_items_status ON order_items(status);
CREATE INDEX idx_events_type ON events(type);
CREATE INDEX idx_notifications_role ON notifications(role);

-- ==========================================================
-- 7. REGISTROS INICIALES (RECORDS)
-- ==========================================================

INSERT INTO company_info (name, address, phone, logo_url) 
VALUES ('Bellugapp Pro', 'Direccion del negocio', '000-000-000', NULL);

INSERT INTO preparation_stations (id, name) VALUES 
('st-001', 'Cocina Central'),
('st-002', 'Barra/Coctelería');

INSERT INTO users (id, name, role, pin, active, station_id) VALUES
('11111111-1111-1111-1111-111111111111', 'Admin Demo', 'ADMIN', '1234', 1, NULL),
('22222222-2222-2222-2222-222222222222', 'Mesero Demo', 'WAITER', '1111', 1, NULL),
('33333333-3333-3333-3333-333333333333', 'Caja Demo', 'CASHIER', '2222', 1, NULL),
('44444444-4444-4444-4444-444444444444', 'Cocina Demo', 'KITCHEN', '3333', 1, 'st-001');

INSERT INTO areas (id, name) VALUES 
('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'Salon'),
('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'Terraza');

INSERT INTO tables (id, number, area_id, status) VALUES
('t0000000-0000-0000-0000-000000000001', '1', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE'),
('t0000000-0000-0000-0000-000000000002', '2', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE'),
('t0000000-0000-0000-0000-000000000003', '3', 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'FREE'),
('t0000000-0000-0000-0000-000000000004', '4', 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'FREE');

INSERT INTO products (id, name, category, price, is_available, station_id) VALUES
('p0000000-0000-0000-0000-000000000001', 'Pizza Margarita', 'Pizzas', 8.5, 1, 'st-001'),
('p0000000-0000-0000-0000-000000000002', 'Pizza Pepperoni', 'Pizzas', 9.5, 1, 'st-001'),
('p0000000-0000-0000-0000-000000000003', 'Coca Cola', 'Bebidas', 2, 1, 'st-002'),
('p0000000-0000-0000-0000-000000000004', 'Agua', 'Bebidas', 1.5, 1, 'st-002');

-- Configuración inicial de módulos
INSERT INTO module_status (module_name, is_active) VALUES 
('waiter', 1), ('cashier', 1), ('admin', 1), ('kitchen', 1), ('delivery', 1);

-- Configuración inicial del sistema
INSERT INTO system_config (visual_theme, license_status) VALUES ('restaurant', 1);
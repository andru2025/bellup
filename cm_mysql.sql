-- =============================================================
-- cm_mysql.sql  –  Schema completo para MySQL 8.0+ / MariaDB 10.4+
-- Incluye columnas de: cm.sql + migrate.php + migrate_v2.php
--                      migrate_v3.php + shift_open.php + license.php
-- El trigger trg_stock_auto_decompose se crea en setup_mysql.php
-- =============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- =============================================================
-- 1. INFRAESTRUCTURA
-- =============================================================

CREATE TABLE IF NOT EXISTS preparation_stations (
    id         VARCHAR(64)  NOT NULL,
    name       VARCHAR(255) NOT NULL,
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id         VARCHAR(64)  NOT NULL,
    name       VARCHAR(255) NOT NULL,
    role       VARCHAR(20)  NOT NULL,
    pin        VARCHAR(10)  NOT NULL,
    station_id VARCHAR(64)  DEFAULT NULL,
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_users_station FOREIGN KEY (station_id)
        REFERENCES preparation_stations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS areas (
    id   VARCHAR(64)  NOT NULL,
    name VARCHAR(255) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tables` (
    id        VARCHAR(64) NOT NULL,
    number    VARCHAR(20) NOT NULL,
    area_id   VARCHAR(64) NOT NULL,
    status    VARCHAR(20) NOT NULL DEFAULT 'FREE',
    waiter_id VARCHAR(64) DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_tables_area   FOREIGN KEY (area_id)   REFERENCES areas(id),
    CONSTRAINT fk_tables_waiter FOREIGN KEY (waiter_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 2. CATÁLOGO
-- =============================================================

CREATE TABLE IF NOT EXISTS products (
    id                VARCHAR(64)   NOT NULL,
    name              VARCHAR(255)  NOT NULL,
    category          VARCHAR(100)  DEFAULT NULL,
    price             DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    is_available      TINYINT(1)    NOT NULL DEFAULT 1,
    allow_extras      TINYINT(1)    NOT NULL DEFAULT 0,
    description       TEXT          DEFAULT NULL,
    image_url         VARCHAR(500)  DEFAULT NULL,
    station_id        VARCHAR(64)   DEFAULT NULL,
    -- migrate_v2.php: campos de stock y paquetes
    stock             INT           NOT NULL DEFAULT 0,
    is_package        TINYINT(1)    NOT NULL DEFAULT 0,
    units_per_package INT           NOT NULL DEFAULT 1,
    sub_product_id    VARCHAR(64)   DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_products_station    FOREIGN KEY (station_id)
        REFERENCES preparation_stations(id),
    CONSTRAINT fk_products_subproduct FOREIGN KEY (sub_product_id)
        REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_extras (
    id         VARCHAR(64)   NOT NULL,
    product_id VARCHAR(64)   NOT NULL,
    name       VARCHAR(255)  NOT NULL,
    price      DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    PRIMARY KEY (id),
    CONSTRAINT fk_extras_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_favorites (
    product_id VARCHAR(64) NOT NULL,
    position   INT         NOT NULL DEFAULT 0,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    CONSTRAINT fk_favorites_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- categories: no está en cm.sql pero sí en categories_manager.php
CREATE TABLE IF NOT EXISTS categories (
    id   VARCHAR(64)  NOT NULL,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 3. CLIENTES Y VENTAS
-- =============================================================

CREATE TABLE IF NOT EXISTS customers (
    id            VARCHAR(64)  NOT NULL,
    customer_name VARCHAR(255) DEFAULT NULL,
    customer_doc  VARCHAR(50)  DEFAULT NULL,
    telefono      VARCHAR(30)  DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id               VARCHAR(64)   NOT NULL,
    table_id         VARCHAR(64)   DEFAULT NULL,
    table_name       VARCHAR(100)  DEFAULT NULL,
    area_name        VARCHAR(100)  DEFAULT NULL,
    waiter_id        VARCHAR(64)   DEFAULT NULL,
    waiter_name      VARCHAR(255)  DEFAULT NULL,
    customer_id      VARCHAR(64)   DEFAULT NULL,
    customer_name    VARCHAR(255)  DEFAULT NULL,
    customer_doc     VARCHAR(50)   DEFAULT NULL,
    customer_phone   VARCHAR(30)   DEFAULT NULL,
    delivery_address TEXT          DEFAULT NULL,
    status           VARCHAR(20)   NOT NULL DEFAULT 'OPEN',
    type             VARCHAR(20)   NOT NULL DEFAULT 'DINE_IN',
    total            DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    paid_amount      DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    closed_at        DATETIME      DEFAULT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- migrate_v3.php
    source           VARCHAR(20)   NOT NULL DEFAULT 'INTERNAL',
    PRIMARY KEY (id),
    CONSTRAINT fk_orders_table    FOREIGN KEY (table_id)    REFERENCES `tables`(id),
    CONSTRAINT fk_orders_waiter   FOREIGN KEY (waiter_id)   REFERENCES users(id),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id           VARCHAR(64)   NOT NULL,
    order_id     VARCHAR(64)   NOT NULL,
    product_id   VARCHAR(64)   DEFAULT NULL,
    product_name VARCHAR(255)  NOT NULL,
    quantity     INT           NOT NULL DEFAULT 1,
    unit_price   DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    notes        TEXT          DEFAULT NULL,
    status       VARCHAR(20)   NOT NULL DEFAULT 'PENDING',
    -- migrate.php
    is_paid      TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_item_extras (
    id            VARCHAR(64)   NOT NULL,
    order_item_id VARCHAR(64)   NOT NULL,
    name          VARCHAR(255)  NOT NULL,
    price         DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    PRIMARY KEY (id),
    CONSTRAINT fk_item_extras FOREIGN KEY (order_item_id)
        REFERENCES order_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 4. FINANZAS
-- =============================================================

CREATE TABLE IF NOT EXISTS currencies (
    id             VARCHAR(64)   NOT NULL,
    code           VARCHAR(10)   NOT NULL,
    symbol         VARCHAR(10)   NOT NULL DEFAULT '$',
    rate           DECIMAL(15,6) NOT NULL DEFAULT 1.000000,
    is_system_base TINYINT(1)    NOT NULL DEFAULT 0,
    is_favorite    TINYINT(1)    NOT NULL DEFAULT 0,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_currencies_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id              VARCHAR(64)   NOT NULL,
    order_id        VARCHAR(64)   NOT NULL,
    amount          DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    method          VARCHAR(20)   NOT NULL DEFAULT 'CASH',
    currency_code   VARCHAR(10)   DEFAULT NULL,
    exchange_rate   DECIMAL(15,6) DEFAULT NULL,
    original_amount DECIMAL(15,4) DEFAULT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shift_reports (
    id              VARCHAR(64)   NOT NULL,
    opened_at       DATETIME      NOT NULL,
    closed_at       DATETIME      DEFAULT NULL,
    -- shift_open.php: columna agregada dinámicamente en SQLite, aquí de base
    starting_amount DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    total_sales     DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    order_count     INT           NOT NULL DEFAULT 0,
    opened_by       VARCHAR(64)   DEFAULT NULL,
    closed_by       VARCHAR(64)   DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_shift_opened FOREIGN KEY (opened_by) REFERENCES users(id),
    CONSTRAINT fk_shift_closed FOREIGN KEY (closed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_purchases (
    id         VARCHAR(64)   NOT NULL,
    product_id VARCHAR(64)   NOT NULL,
    quantity   INT           NOT NULL CHECK (quantity > 0),
    unit_cost  DECIMAL(15,4) NOT NULL CHECK (unit_cost >= 0),
    total_cost DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    notes      TEXT          DEFAULT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 5. SISTEMA
-- =============================================================

CREATE TABLE IF NOT EXISTS system_config (
    id               INT          NOT NULL AUTO_INCREMENT,
    visual_theme     VARCHAR(50)  DEFAULT 'restaurant',
    license_key      VARCHAR(255) DEFAULT NULL,
    license_status   TINYINT(1)   DEFAULT 0,
    expiration_date  DATETIME     DEFAULT NULL,
    base_currency_id VARCHAR(64)  DEFAULT NULL,
    -- license.php: agregado dinámicamente en SQLite, aquí de base
    license_email    VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_sysconfig_currency FOREIGN KEY (base_currency_id)
        REFERENCES currencies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS module_status (
    id          INT         NOT NULL AUTO_INCREMENT,
    module_name VARCHAR(50) DEFAULT NULL,
    is_active   TINYINT(1)  DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_module_name (module_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id         INT      NOT NULL AUTO_INCREMENT,
    type       VARCHAR(100) NOT NULL,
    payload    TEXT     NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT         NOT NULL AUTO_INCREMENT,
    role       VARCHAR(20) NOT NULL,
    message    TEXT        NOT NULL,
    order_id   VARCHAR(64) DEFAULT NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at    DATETIME    DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_notif_order FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_info (
    id       INT          NOT NULL AUTO_INCREMENT,
    name     VARCHAR(255) NOT NULL,
    address  TEXT         NOT NULL,
    phone    VARCHAR(30)  NOT NULL,
    logo_url VARCHAR(500) DEFAULT NULL,
    -- migrate_v3.php
    whatsapp VARCHAR(30)  DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 6. ÍNDICES
-- =============================================================

CREATE INDEX idx_users_role         ON users(role);
CREATE INDEX idx_tables_status      ON `tables`(status);
CREATE INDEX idx_orders_status      ON orders(status);
CREATE INDEX idx_items_status       ON order_items(status);
CREATE INDEX idx_events_type        ON events(type);
CREATE INDEX idx_notifications_role ON notifications(role);
CREATE INDEX idx_sp_product         ON stock_purchases(product_id);
CREATE INDEX idx_sp_date            ON stock_purchases(created_at);
CREATE INDEX idx_payments_order     ON payments(order_id);

-- =============================================================
-- 7. DATOS INICIALES (seed)
-- =============================================================

INSERT INTO company_info (name, address, phone, logo_url) VALUES
('Bellugapp Pro', 'Direccion del negocio', '000-000-000', NULL);

INSERT INTO preparation_stations (id, name) VALUES
('st-001', 'Cocina Central'),
('st-002', 'Barra/Coctelería');

INSERT INTO users (id, name, role, pin, active, station_id) VALUES
('11111111-1111-1111-1111-111111111111', 'Admin Demo',  'ADMIN',   '1234', 1, NULL),
('22222222-2222-2222-2222-222222222222', 'Mesero Demo', 'WAITER',  '1111', 1, NULL),
('33333333-3333-3333-3333-333333333333', 'Caja Demo',   'CASHIER', '2222', 1, NULL),
('44444444-4444-4444-4444-444444444444', 'Cocina Demo', 'KITCHEN', '3333', 1, 'st-001');

INSERT INTO areas (id, name) VALUES
('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'Salon'),
('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'Terraza');

INSERT INTO `tables` (id, number, area_id, status) VALUES
('t0000000-0000-0000-0000-000000000001', '1', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE'),
('t0000000-0000-0000-0000-000000000002', '2', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE'),
('t0000000-0000-0000-0000-000000000003', '3', 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'FREE'),
('t0000000-0000-0000-0000-000000000004', '4', 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'FREE');

INSERT INTO products (id, name, category, price, is_available, station_id) VALUES
('p0000000-0000-0000-0000-000000000001', 'Pizza Margarita', 'Pizzas',  8.5, 1, 'st-001'),
('p0000000-0000-0000-0000-000000000002', 'Pizza Pepperoni', 'Pizzas',  9.5, 1, 'st-001'),
('p0000000-0000-0000-0000-000000000003', 'Coca Cola',       'Bebidas', 2.0, 1, 'st-002'),
('p0000000-0000-0000-0000-000000000004', 'Agua',            'Bebidas', 1.5, 1, 'st-002');

INSERT INTO module_status (module_name, is_active) VALUES
('waiter', 1), ('cashier', 1), ('admin', 1), ('kitchen', 1), ('delivery', 1);

INSERT INTO system_config (visual_theme, license_status) VALUES ('restaurant', 1);

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
-- NOTA: el trigger trg_stock_auto_decompose se crea en setup_mysql.php
-- porque necesita manejo especial de PDO (sin DELIMITER).
-- Para referencia, la lógica equivalente en MySQL es:
--
-- CREATE TRIGGER trg_stock_auto_decompose
-- AFTER UPDATE ON products FOR EACH ROW
-- BEGIN
--     DECLARE v_pkg_id VARCHAR(64);
--     DECLARE v_units  INT;
--     IF NEW.stock < 0 AND NEW.is_package = 0 THEN
--         SELECT id, units_per_package INTO v_pkg_id, v_units
--         FROM products
--         WHERE is_package = 1 AND sub_product_id = NEW.id AND stock > 0
--         LIMIT 1;
--         IF v_pkg_id IS NOT NULL THEN
--             UPDATE products SET stock = stock - 1 WHERE id = v_pkg_id;
--             UPDATE products SET stock = stock + v_units WHERE id = NEW.id;
--         END IF;
--     END IF;
-- END
-- =============================================================

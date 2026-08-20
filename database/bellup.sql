-- =============================================================
-- bellup.sql  –  Esquema completo + datos (MySQL 8.0+ / MariaDB 10.4+)
-- Generado el 2026-08-20 22:55:00
-- Uso:  mysql -u root -p bellup < database/bellup.sql
-- =============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE DATABASE IF NOT EXISTS `bellup` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bellup`;

-- -------------------------------------------------------------
-- ESTRUCTURA
-- -------------------------------------------------------------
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

-- -------------------------------------------------------------
-- DATOS
-- -------------------------------------------------------------

-- preparation_stations (2 registros)
INSERT INTO `preparation_stations` (`id`, `name`, `active`, `created_at`) VALUES
('st-001', 'Cocina Central', 1, '2026-04-21 18:23:58'),
('st-002', 'Barra/Coctelería', 1, '2026-04-21 18:23:58');

-- users (6 registros)
INSERT INTO `users` (`id`, `name`, `role`, `pin`, `station_id`, `active`, `created_at`) VALUES
('11111111-1111-1111-1111-111111111111', 'Admin Demo', 'ADMIN', '1234', NULL, 1, '2026-04-21 18:23:58'),
('22222222-2222-2222-2222-222222222222', 'Mesero Demo', 'WAITER', '1111', NULL, 1, '2026-04-21 18:23:58'),
('33333333-3333-3333-3333-333333333333', 'Caja Demo', 'CASHIER', '2222', NULL, 1, '2026-04-21 18:23:58'),
('44444444-4444-4444-4444-444444444444', 'Cocina Demo', 'KITCHEN', '3333', 'st-001', 1, '2026-04-21 18:23:58'),
('usr_69e7d31980d52', 'Juan', 'ADMIN', '1234', NULL, 1, '2026-04-21 19:42:17'),
('usr_69f2527647a45', 'luz', 'WAITER', '1234', NULL, 1, '2026-04-29 18:48:22');

-- areas (2 registros)
INSERT INTO `areas` (`id`, `name`) VALUES
('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'Salon'),
('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb', 'Terraza');

-- tables (3 registros)
INSERT INTO `tables` (`id`, `number`, `area_id`, `status`, `waiter_id`) VALUES
('tbl_69f4fe8b79d0f', '1', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE', NULL),
('tbl_69f4fe900223b', '2', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE', NULL),
('tbl_69f4fe94a9d98', '3', 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'FREE', NULL);

-- categories (3 registros)
INSERT INTO `categories` (`id`, `name`) VALUES
('cat_69e7d04725b10', 'Bebidas'),
('cat_69e7d0567ea10', 'Pizzas'),
('cat_69e7f30cacecd', 'Adicionales');

-- products (6 registros)
INSERT INTO `products` (`id`, `name`, `category`, `price`, `is_available`, `allow_extras`, `description`, `image_url`, `station_id`, `stock`, `is_package`, `units_per_package`, `sub_product_id`) VALUES
('prod_69f4f6ad5b7dd', 'polar negra botella', 'Bebidas', 1, 1, 0, '', NULL, NULL, 0, 0, 1, NULL),
('prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 'Bebidas', 36, 1, 0, '', NULL, NULL, -2, 0, 1, NULL),
('prod_69f8d0b558074', 'Pizza Margarita', 'Pizzas', 10, 1, 1, 'salsa
salami
queso mozarella
salsa napolitana', './uploads/products/img_69f909e614176.png', 'st-001', -9, 0, 1, NULL),
('prod_69f8d1026bb6d', 'Doble queso', 'Adicionales', 1, 1, 0, '', NULL, 'st-001', 0, 0, 1, NULL),
('prod_6a03969d955a9', 'Pizza Savona', 'Pizzas', 20, 1, 1, '', './uploads/products/img_6a0396aa1ae0f.png', 'st-001', -2, 0, 1, NULL),
('prod_6a0396cbb105a', 'anchoas', 'Adicionales', 1, 1, 0, '', NULL, 'st-001', 0, 0, 1, NULL);

-- product_extras (0 registros)

-- product_favorites (0 registros)

-- customers (0 registros)

-- orders (31 registros)
INSERT INTO `orders` (`id`, `table_id`, `table_name`, `area_name`, `waiter_id`, `waiter_name`, `customer_id`, `customer_name`, `customer_doc`, `customer_phone`, `delivery_address`, `status`, `type`, `total`, `paid_amount`, `closed_at`, `created_at`, `source`) VALUES
('ord_69f4efc125a97', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 1, 10, '2026-05-01 21:08:56', '2026-05-01 14:24:01', 'INTERNAL'),
('ord_69f4efd90775c', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 1, 2, '2026-05-01 20:57:53', '2026-05-01 14:24:25', 'INTERNAL'),
('ord_69f4f7fbe7e29', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 4, 4, '2026-05-01 14:59:44', '2026-05-01 14:59:07', 'INTERNAL'),
('ord_69f4fec3bbed2', 'tbl_69f4fe8b79d0f', '1', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 1, 1, '2026-05-01 15:29:46', '2026-05-01 15:28:03', 'INTERNAL'),
('ord_69f4ff9c41e1a', 'tbl_69f4fe8b79d0f', '1', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 10, 10, '2026-05-01 15:31:52', '2026-05-01 15:31:40', 'INTERNAL'),
('ord_69f5000ab2891', 'tbl_69f4fe900223b', '2', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 5, 10, '2026-05-01 15:33:51', '2026-05-01 15:33:30', 'INTERNAL'),
('ord_69f5015d6ec12', 'tbl_69f4fe8b79d0f', '1', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 6, 10, '2026-05-01 15:39:53', '2026-05-01 15:39:09', 'INTERNAL'),
('ord_69f5023f9f756', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CANCELLED', 'DIRECT', 28, 0, NULL, '2026-05-01 15:42:55', 'INTERNAL'),
('ord_69f5025d5c34d', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 28, 50, '2026-05-01 15:43:39', '2026-05-01 15:43:25', 'INTERNAL'),
('ord_69f50325e69e9', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 144, 150, '2026-05-01 15:46:57', '2026-05-01 15:46:45', 'INTERNAL'),
('ord_69f8d1212fdfd', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 22, 50, '2026-05-04 13:04:09', '2026-05-04 13:02:25', 'INTERNAL'),
('ord_69f8d1eadf472', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 11, 20, '2026-05-04 17:58:38', '2026-05-04 13:05:46', 'INTERNAL'),
('ord_69f8d3db3adee', 'tbl_69f4fe8b79d0f', '1', 'Salon', '22222222-2222-2222-2222-222222222222', 'Mesero Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 22, 50, '2026-05-04 17:58:29', '2026-05-04 13:14:03', 'INTERNAL'),
('ord_69f8d726cd24f', 'tbl_69f4fe900223b', '2', 'Salon', '22222222-2222-2222-2222-222222222222', 'Mesero Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 11, 20, '2026-05-04 17:58:21', '2026-05-04 13:28:06', 'INTERNAL'),
('ord_69f8d9900c209', 'tbl_69f4fe94a9d98', '3', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, 'Academia Web', '', '3125238469', '', 'CLOSED', 'DINE_IN', 14, 20, '2026-05-04 17:58:09', '2026-05-04 13:38:24', 'INTERNAL'),
('ord_69f8ea8c85b1b', NULL, '', '', NULL, 'Cliente Digital', NULL, 'manuel pernia', '', '04122006468', 'colon', 'CLOSED', 'DELIVERY', 11, 20, '2026-05-04 17:56:21', '2026-05-04 14:50:52', 'CUSTOMER'),
('ord_69f8eb5651679', 'tbl_69f4fe8b79d0f', '1', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, 'manuel', '', '+5804122006468', '', 'CLOSED', 'DINE_IN', 11, 20, '2026-05-04 17:59:05', '2026-05-04 14:54:14', 'CUSTOMER'),
('ord_69f90acc9114f', NULL, '', '', NULL, 'Cliente Digital', NULL, 'Luzdary Gutiérrez', '', '+584122006468', 'Barrio santa rosa', 'CLOSED', 'DELIVERY', 11, 20, '2026-05-04 17:56:12', '2026-05-04 17:08:28', 'CUSTOMER'),
('ord_69f911a336e9b', NULL, '', '', NULL, 'Cliente Digital', NULL, 'Luz Rodríguez', '', '+584167194029', 'Cañaveral', 'CLOSED', 'DELIVERY', 13, 20, '2026-05-04 17:56:04', '2026-05-04 17:37:39', 'CUSTOMER'),
('ord_69f92350e89d6', NULL, '', '', NULL, 'Cliente Digital', NULL, 'Matilde roa', '', '+58412763954', 'Urv los ceibos edif 10 piso w apto 03', 'CLOSED', 'DELIVERY', 13, 20, '2026-05-04 19:01:10', '2026-05-04 18:53:04', 'CUSTOMER'),
('ord_69f9287e2bec4', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 72, 100, '2026-05-04 19:15:23', '2026-05-04 19:15:10', 'INTERNAL'),
('ord_69f928b5e92de', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CANCELLED', 'DIRECT', 13, 0, NULL, '2026-05-04 19:16:05', 'INTERNAL'),
('ord_69f9290889ea0', 'tbl_69f4fe900223b', '2', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CANCELLED', 'DINE_IN', 24, 0, NULL, '2026-05-04 19:17:28', 'INTERNAL'),
('ord_69f9291d015e0', 'tbl_69f4fe8b79d0f', '1', 'Salon', '22222222-2222-2222-2222-222222222222', 'Mesero Demo', NULL, '', '', '', '', 'CANCELLED', 'DINE_IN', 12, 0, NULL, '2026-05-04 19:17:49', 'INTERNAL'),
('ord_69f92a0aa57eb', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DIRECT', 4, 10, '2026-05-04 19:21:56', '2026-05-04 19:21:46', 'INTERNAL'),
('ord_69f96f52e3fde', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, 'Academia Web', '17677977', '3125238469', '', 'CANCELLED', 'DIRECT', 3, 0, NULL, '2026-05-05 00:17:22', 'INTERNAL'),
('ord_6a037fc77f367', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, 'ramirez ana', '', '+573125238469', 'Tachira venezuela Barrio santa rosa sector f-40', 'CANCELLED', 'DELIVERY', 15, 0, NULL, '2026-05-12 15:30:15', 'INTERNAL'),
('ord_6a038df204d9b', 'tbl_69f4fe900223b', '2', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 16, 16, '2026-05-12 16:31:24', '2026-05-12 16:30:42', 'INTERNAL'),
('ord_6a038e3a8703a', 'tbl_69f4fe8b79d0f', '1', 'Salon', '22222222-2222-2222-2222-222222222222', 'Mesero Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 15, 20, '2026-05-12 17:13:30', '2026-05-12 16:31:54', 'INTERNAL'),
('ord_6a039658784ef', 'tbl_69f4fe900223b', '2', 'Salon', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, '', '', '', '', 'CLOSED', 'DINE_IN', 35, 50, '2026-05-12 17:13:17', '2026-05-12 17:06:32', 'INTERNAL'),
('ord_6a0396ea7a94a', NULL, '', '', '11111111-1111-1111-1111-111111111111', 'Admin Demo', NULL, 'Academia Web', '', '3125238469', '', 'CLOSED', 'DIRECT', 26, 50, '2026-05-12 17:12:46', '2026-05-12 17:08:58', 'INTERNAL');

-- order_items (90 registros)
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `notes`, `status`, `is_paid`) VALUES
('oi_69f4efc125b41', 'ord_69f4efc125a97', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f4efd907793', 'ord_69f4efd90775c', NULL, 'Agua', 1, 1, '', 'PENDING', 1),
('oi_69f4f7fbe7e5f', 'ord_69f4f7fbe7e29', 'prod_69f4f6ad5b7dd', 'polar negra botella', 4, 1, '', 'PENDING', 0),
('oi_69f4fec3bbef8', 'ord_69f4fec3bbed2', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f4ff9c41e40', 'ord_69f4ff9c41e1a', 'prod_69f4f6ad5b7dd', 'polar negra botella', 10, 1, '', 'PENDING', 0),
('oi_69f5000ab28cd', 'ord_69f5000ab2891', 'prod_69f4f6ad5b7dd', 'polar negra botella', 2, 1, '', 'PENDING', 0),
('oi_69f5000ab28e5', 'ord_69f5000ab2891', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f5000ab28ee', 'ord_69f5000ab2891', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f5000ab28f5', 'ord_69f5000ab2891', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f5015d6ec3e', 'ord_69f5015d6ec12', 'prod_69f4f6ad5b7dd', 'polar negra botella', 3, 1, '', 'PENDING', 0),
('oi_69f50174c514e', 'ord_69f5015d6ec12', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f50174c516a', 'ord_69f5015d6ec12', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f50174c5175', 'ord_69f5015d6ec12', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f5023f9f78f', 'ord_69f5023f9f756', 'prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 1, 28, '', 'PENDING', 0),
('oi_69f5025d5c383', 'ord_69f5025d5c34d', 'prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 1, 28, '', 'PENDING', 0),
('oi_69f50325e6a21', 'ord_69f50325e69e9', 'prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 4, 36, '', 'PENDING', 0),
('oi_69f8d1212fe54', 'ord_69f8d1212fdfd', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f8d1212fe9b', 'ord_69f8d1212fdfd', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d1212feb2', 'ord_69f8d1212fdfd', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f8d1eadf4a7', 'ord_69f8d1eadf472', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'READY', 0),
('oi_69f8d3db3ae22', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 5, 1, '', 'PENDING', 0),
('oi_69f8d3db3ae56', 'ord_69f8d3db3adee', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'SERVED', 0),
('oi_69f8d6b311f98', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d6b311fb9', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d6b311fc4', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d6c6e66ee', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d6c6e670e', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d6c6e6719', 'ord_69f8d3db3adee', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d726cd277', 'ord_69f8d726cd24f', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'SERVED', 0),
('oi_69f8d9900c245', 'ord_69f8d9900c209', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d9900c261', 'ord_69f8d9900c209', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d9900c26a', 'ord_69f8d9900c209', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8d9900c271', 'ord_69f8d9900c209', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'SERVED', 0),
('oi_69f8ea8c85b4b', 'ord_69f8ea8c85b1b', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, 'sin  cebolla ni anchoas', 'PENDING', 0),
('oi_69f8eb56516b4', 'ord_69f8eb5651679', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f8eb56516cd', 'ord_69f8eb5651679', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'READY', 0),
('oi_69f90acc9117c', 'ord_69f90acc9114f', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f911a336ecf', 'ord_69f911a336e9b', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f911a336ee7', 'ord_69f911a336e9b', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f911a336ef0', 'ord_69f911a336e9b', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, 'Sin cebolla', 'READY', 0),
('oi_69f92350e8a05', 'ord_69f92350e89d6', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'READY', 0),
('oi_69f92350e8a27', 'ord_69f92350e89d6', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f92350e8a30', 'ord_69f92350e89d6', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f9287e2bf01', 'ord_69f9287e2bec4', 'prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 1, 36, '', 'PENDING', 0),
('oi_69f9287e2bf1b', 'ord_69f9287e2bec4', 'prod_69f4f71ca639b', 'Caja cerveza polar negra botella', 1, 36, '', 'PENDING', 0),
('oi_69f928b5e9316', 'ord_69f928b5e92de', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f928b5e9333', 'ord_69f928b5e92de', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f928b5e933c', 'ord_69f928b5e92de', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f928b5e9344', 'ord_69f928b5e92de', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f9290889edc', 'ord_69f9290889ea0', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0);
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `notes`, `status`, `is_paid`) VALUES
('oi_69f9290889ef5', 'ord_69f9290889ea0', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f9290889f0a', 'ord_69f9290889ea0', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f9290889f12', 'ord_69f9290889ea0', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f9290889f18', 'ord_69f9290889ea0', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f9291d0160a', 'ord_69f9291d015e0', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_69f9291d01624', 'ord_69f9291d015e0', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f9291d0162e', 'ord_69f9291d015e0', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f92a0aa583d', 'ord_69f92a0aa57eb', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f92a0aa5858', 'ord_69f92a0aa57eb', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_69f92a0aa5863', 'ord_69f92a0aa57eb', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f92a0aa586b', 'ord_69f92a0aa57eb', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f96f52e401c', 'ord_69f96f52e3fde', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f96f52e4036', 'ord_69f96f52e3fde', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_69f96f52e4040', 'ord_69f96f52e3fde', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a037fc77f6db', 'ord_6a037fc77f367', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_6a037fc77f70f', 'ord_6a037fc77f367', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a037fc77f71a', 'ord_6a037fc77f367', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a037fc77f722', 'ord_6a037fc77f367', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a037fc77f729', 'ord_6a037fc77f367', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038df204dd9', 'ord_6a038df204d9b', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'PENDING', 0),
('oi_6a038df204e05', 'ord_6a038df204d9b', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a038df204e0e', 'ord_6a038df204d9b', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038df204e16', 'ord_6a038df204d9b', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038e0a74746', 'ord_6a038df204d9b', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038e0a74768', 'ord_6a038df204d9b', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038e3a8706a', 'ord_6a038e3a8703a', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'READY', 0),
('oi_6a038e3a87095', 'ord_6a038e3a8703a', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038e3a8709e', 'ord_6a038e3a8703a', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a038e3a870a5', 'ord_6a038e3a8703a', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a038e3a870ac', 'ord_6a038e3a8703a', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a0396ea7a9a9', 'ord_6a0396ea7a94a', 'prod_6a03969d955a9', 'Pizza Savona', 1, 20, 'sin cebola', 'PENDING', 0),
('oi_6a0396ea7a9d9', 'ord_6a0396ea7a94a', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a0396ea7a9f7', 'ord_6a0396ea7a94a', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a0396ea7a9ff', 'ord_6a0396ea7a94a', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a0396ea7aa12', 'ord_6a0396ea7a94a', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a0397236e600', 'ord_6a039658784ef', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a0397236e61b', 'ord_6a039658784ef', NULL, 'Agua', 1, 1, '', 'PENDING', 0),
('oi_6a0397236e625', 'ord_6a039658784ef', 'prod_69f8d0b558074', 'Pizza Margarita', 1, 10, '', 'READY', 0),
('oi_6a0397236e636', 'ord_6a039658784ef', 'prod_69f4f6ad5b7dd', 'polar negra botella', 1, 1, '', 'PENDING', 0),
('oi_6a0397236e63e', 'ord_6a039658784ef', 'prod_6a03969d955a9', 'Pizza Savona', 1, 20, 'sin pimenton', 'READY', 0);

-- order_item_extras (17 registros)
INSERT INTO `order_item_extras` (`id`, `order_item_id`, `name`, `price`) VALUES
('oie_69f8d1212fe8a', 'oi_69f8d1212fe54', 'Doble queso', 1),
('oie_69f8d1eadf4c3', 'oi_69f8d1eadf4a7', 'Doble queso', 1),
('oie_69f8d3db3ae60', 'oi_69f8d3db3ae56', 'Doble queso', 1),
('oie_69f8d726cd291', 'oi_69f8d726cd277', 'Doble queso', 1),
('oie_69f8d9900c27c', 'oi_69f8d9900c271', 'Doble queso', 1),
('oie_69f8ea8c85b66', 'oi_69f8ea8c85b4b', 'Doble queso', 1),
('oie_69f90acc91195', 'oi_69f90acc9117c', 'Doble queso', 1),
('oie_69f911a336efb', 'oi_69f911a336ef0', 'Doble queso', 1),
('oie_69f92350e8a20', 'oi_69f92350e8a05', 'Doble queso', 1),
('oie_69f9290889f02', 'oi_69f9290889ef5', 'Doble queso', 1),
('oie_6a037fc77f703', 'oi_6a037fc77f6db', 'Doble queso', 1),
('oie_6a038df204dfc', 'oi_6a038df204dd9', 'Doble queso', 1),
('oie_6a038e3a87087', 'oi_6a038e3a8706a', 'Doble queso', 1),
('oie_6a0396ea7a9ca', 'oi_6a0396ea7a9a9', 'Doble queso', 1),
('oie_6a0396ea7a9d5', 'oi_6a0396ea7a9a9', 'anchoas', 1),
('oie_6a0397236e632', 'oi_6a0397236e625', 'Doble queso', 1),
('oie_6a0397236e648', 'oi_6a0397236e63e', 'anchoas', 1);

-- currencies (3 registros)
INSERT INTO `currencies` (`id`, `code`, `symbol`, `rate`, `is_system_base`, `is_favorite`, `created_at`) VALUES
('cur_usd', 'USD', '$', 0.0003, 0, 1, '2026-04-21 20:19:07'),
('cur_bs', 'Bs', 'Bs.', 36.5, 0, 1, '2026-04-21 20:19:07'),
('cur_cop', 'COP', 'COP', 1, 1, 1, '2026-04-21 20:19:07');

-- payments (26 registros)
INSERT INTO `payments` (`id`, `order_id`, `amount`, `method`, `currency_code`, `exchange_rate`, `original_amount`, `created_at`) VALUES
('pay_69f4f81ec5143', 'ord_69f4f7fbe7e29', 4, 'CASH', 'COP', 1, 4, '2026-05-01 14:59:42'),
('pay_69f4ff284ec6c', 'ord_69f4fec3bbed2', 1, 'CASH', 'COP', 1, 1, '2026-05-01 15:29:44'),
('pay_69f4ffa663813', 'ord_69f4ff9c41e1a', 10, 'CASH', 'COP', 1, 10, '2026-05-01 15:31:50'),
('pay_69f5001e39015', 'ord_69f5000ab2891', 10, 'CASH', 'COP', 1, 10, '2026-05-01 15:33:50'),
('pay_69f5018786885', 'ord_69f5015d6ec12', 10, 'CASH', 'COP', 1, 10, '2026-05-01 15:39:51'),
('pay_69f5026269725', 'ord_69f5025d5c34d', 50, 'CASH', 'COP', 1, 50, '2026-05-01 15:43:30'),
('pay_69f50330d84d8', 'ord_69f50325e69e9', 150, 'CASH', 'COP', 1, 150, '2026-05-01 15:46:56'),
('pay_69f54b4aeec53', 'ord_69f4efd90775c', 1, 'CASH', 'COP', 1, 1, '2026-05-01 20:54:34'),
('pay_69f54c1150bd4', 'ord_69f4efd90775c', 1, 'CASH', 'COP', 1, 1, '2026-05-01 20:57:53'),
('pay_69f54ea426225', 'ord_69f4efc125a97', 10, 'CASH', 'COP', 1, 10, '2026-05-01 21:08:52'),
('pay_69f8d184b4b90', 'ord_69f8d1212fdfd', 50, 'CASH', 'COP', 1, 50, '2026-05-04 13:04:04'),
('pay_69f915f369d93', 'ord_69f911a336e9b', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:56:03'),
('pay_69f915fc01c7f', 'ord_69f90acc9114f', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:56:12'),
('pay_69f91604a995f', 'ord_69f8ea8c85b1b', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:56:20'),
('pay_69f91670af26d', 'ord_69f8d9900c209', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:58:08'),
('pay_69f9167866187', 'ord_69f8d726cd24f', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:58:16'),
('pay_69f9168443f31', 'ord_69f8d3db3adee', 50, 'CASH', 'COP', 1, 50, '2026-05-04 17:58:28'),
('pay_69f9168dce2dc', 'ord_69f8d1eadf472', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:58:37'),
('pay_69f916a8f07b1', 'ord_69f8eb5651679', 20, 'CASH', 'COP', 1, 20, '2026-05-04 17:59:04'),
('pay_69f92532e54ba', 'ord_69f92350e89d6', 20, 'CASH', 'COP', 1, 20, '2026-05-04 19:01:06'),
('pay_69f92888e950a', 'ord_69f9287e2bec4', 100, 'CASH', 'COP', 1, 100, '2026-05-04 19:15:20'),
('pay_69f92a1156367', 'ord_69f92a0aa57eb', 10, 'CASH', 'COP', 1, 10, '2026-05-04 19:21:53'),
('pay_6a038e1b0d69a', 'ord_6a038df204d9b', 16, 'CASH', 'COP', 1, 16, '2026-05-12 16:31:23'),
('pay_6a0397ca2212a', 'ord_6a0396ea7a94a', 50, 'CASH', 'COP', 1, 50, '2026-05-12 17:12:42'),
('pay_6a0397eceb860', 'ord_6a039658784ef', 50, 'CASH', 'COP', 1, 50, '2026-05-12 17:13:16'),
('pay_6a0397f973d7b', 'ord_6a038e3a8703a', 20, 'CASH', 'COP', 1, 20, '2026-05-12 17:13:29');

-- shift_reports (5 registros)
INSERT INTO `shift_reports` (`id`, `opened_at`, `closed_at`, `total_sales`, `order_count`, `opened_by`, `closed_by`, `starting_amount`) VALUES
('shift_69f4efaf1fa69', '2026-05-01 14:23:43', '2026-05-04 17:59:17', 326, 18, '11111111-1111-1111-1111-111111111111', '11111111-1111-1111-1111-111111111111', 0),
('shift_69f916bad8bdc', '2026-05-04 17:59:22', '2026-05-04 18:00:33', 0, 0, '11111111-1111-1111-1111-111111111111', '11111111-1111-1111-1111-111111111111', 0),
('shift_69f917088ba60', '2026-05-04 18:00:40', '2026-05-12 16:30:21', 89, 3, '11111111-1111-1111-1111-111111111111', '11111111-1111-1111-1111-111111111111', 0),
('shift_6a038de1ab96c', '2026-05-12 16:30:25', '2026-05-12 17:14:05', 92, 4, '11111111-1111-1111-1111-111111111111', '11111111-1111-1111-1111-111111111111', 0),
('shift_6a0398311e9db', '2026-05-12 17:14:25', NULL, 0, 0, '11111111-1111-1111-1111-111111111111', NULL, 0);

-- stock_purchases (2 registros)
INSERT INTO `stock_purchases` (`id`, `product_id`, `quantity`, `unit_cost`, `total_cost`, `notes`, `created_at`) VALUES
('sp_69f4f76db3ece', 'prod_69f4f71ca639b', 2, 28, 56, NULL, '2026-05-01 14:56:45'),
('sp_69f502ceb0f0d', 'prod_69f4f71ca639b', 4, 28, 112, NULL, '2026-05-01 15:45:18');

-- system_config (1 registros)
INSERT INTO `system_config` (`id`, `visual_theme`, `license_key`, `license_status`, `expiration_date`, `base_currency_id`, `license_email`) VALUES
(1, 'restaurant', NULL, 1, NULL, NULL, 'gallardomelkis@gmail.com');

-- module_status (5 registros)
INSERT INTO `module_status` (`id`, `module_name`, `is_active`) VALUES
(1, 'waiter', 1),
(2, 'cashier', 1),
(3, 'admin', 1),
(4, 'kitchen', 1),
(5, 'delivery', 1);

-- events (0 registros)

-- notifications (0 registros)

-- company_info (1 registros)
INSERT INTO `company_info` (`id`, `name`, `address`, `phone`, `logo_url`, `whatsapp`) VALUES
(1, 'Bellugapp', 'Direccion del negocio', '+573125238469', 'uploads/logos/logo_1777663558.jpg', '+573125238469');

SET FOREIGN_KEY_CHECKS = 1;

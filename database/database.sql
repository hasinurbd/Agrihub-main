/* =========================================================
   AGRIHUB: Agriculture Supply Chain Management System
   The complete database in ONE file (MySQL 8 / MariaDB 10.4+)

   HOW TO IMPORT
   phpMyAdmin > Import > choose this file > Go   (as root)
   To SEE results: click the agrihub database, open the SQL tab,
   paste PART 5 or PART 7 and click Go. In parts 6, 8 and 9, paste
   one statement at a time. An import only says that it succeeded.
   Running it again is safe: tables use IF NOT EXISTS and sample
   rows use INSERT IGNORE, so your own records are kept.

   WHERE EACH PROJECT REQUIREMENT IS MET
   Search for the words on the left (Ctrl+F).
   ---------------------------------------------------------
   PART 1  26 tables in 3NF: PRIMARY KEY, FOREIGN KEY, NOT NULL,
           UNIQUE, CHECK, DEFAULT
   PART 2  Sample data: 15 or more rows in each main table,
           158 rows in the largest log (cold_readings)
   PART 3  Three views, one hides phone, email and NID
   PART 4  Five triggers: BEFORE with SIGNAL, AFTER that logs
   PART 5  Queries Q1 to Q12
           Q1-Q4   joins of 4 or more tables, INNER and LEFT
           Q5-Q8   subqueries: IN, EXISTS, correlated
           Q9-Q12  GROUP BY with aggregates, three with HAVING
           ORDER BY in nine of the queries
   PART 6  Two database users with GRANT and REVOKE
   PART 7  Three indexes with EXPLAIN before and after
   PART 8  Trigger tests, with the SIGNAL messages
   PART 9  Extra course practice (ALTER, ANY/ALL, functions)
   ---------------------------------------------------------
========================================================= */

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS agrihub
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE agrihub;


/* =========================================================
   PART 1: TABLES
========================================================= */

/* =========================================================
   TABLE 1: users
========================================================= */

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    location VARCHAR(150) NOT NULL DEFAULT 'AgriHub HQ',
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY unique_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 2: districts
========================================================= */

/* ---------------------------------------------------------
   The 64 districts of Bangladesh with their map position.
   Farmers, cold stores, products and orders point here, which
   is what places them on the 3D map.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS districts (
    id SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(60) NOT NULL,
    name_bn VARCHAR(60) NOT NULL,
    old_name VARCHAR(60) DEFAULT NULL,
    division VARCHAR(40) NOT NULL,
    latitude DECIMAL(7,4) NOT NULL,
    longitude DECIMAL(7,4) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY unique_district_name (name),
    KEY idx_district_division (division),
    CONSTRAINT chk_district_latitude CHECK (latitude BETWEEN 20 AND 27),
    CONSTRAINT chk_district_longitude CHECK (longitude BETWEEN 88 AND 93)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO districts (id, name, name_bn, old_name, division, latitude, longitude) VALUES
(1, 'Bagerhat', 'বাগেরহাট', NULL, 'Khulna', 22.6600, 89.7900),
(2, 'Bandarban', 'বান্দরবান', NULL, 'Chattogram', 22.2000, 92.2200),
(3, 'Barguna', 'বরগুনা', NULL, 'Barishal', 22.1500, 90.1200),
(4, 'Barishal', 'বরিশাল', 'Barisal', 'Barishal', 22.7000, 90.3700),
(5, 'Bhola', 'ভোলা', NULL, 'Barishal', 22.6900, 90.6500),
(6, 'Bogura', 'বগুড়া', 'Bogra', 'Rajshahi', 24.8500, 89.3700),
(7, 'Brahmanbaria', 'ব্রাহ্মণবাড়িয়া', NULL, 'Chattogram', 23.9600, 91.1100),
(8, 'Chandpur', 'চাঁদপুর', NULL, 'Chattogram', 23.2300, 90.6700),
(9, 'Chapainawabganj', 'চাঁপাইনবাবগঞ্জ', NULL, 'Rajshahi', 24.6000, 88.2700),
(10, 'Chattogram', 'চট্টগ্রাম', 'Chittagong', 'Chattogram', 22.3500, 91.8200),
(11, 'Chuadanga', 'চুয়াডাঙ্গা', NULL, 'Khulna', 23.6400, 88.8400),
(12, 'Cox''s Bazar', 'কক্সবাজার', NULL, 'Chattogram', 21.4500, 91.9800),
(13, 'Cumilla', 'কুমিল্লা', 'Comilla', 'Chattogram', 23.4600, 91.1800),
(14, 'Dhaka', 'ঢাকা', NULL, 'Dhaka', 23.8100, 90.4100),
(15, 'Dinajpur', 'দিনাজপুর', NULL, 'Rangpur', 25.6300, 88.6400),
(16, 'Faridpur', 'ফরিদপুর', NULL, 'Dhaka', 23.6000, 89.8400),
(17, 'Feni', 'ফেনী', NULL, 'Chattogram', 23.0200, 91.4000),
(18, 'Gaibandha', 'গাইবান্ধা', NULL, 'Rangpur', 25.3300, 89.5400),
(19, 'Gazipur', 'গাজীপুর', NULL, 'Dhaka', 24.0000, 90.4200),
(20, 'Gopalganj', 'গোপালগঞ্জ', NULL, 'Dhaka', 23.0000, 89.8300),
(21, 'Habiganj', 'হবিগঞ্জ', NULL, 'Sylhet', 24.3700, 91.4200),
(22, 'Jamalpur', 'জামালপুর', NULL, 'Mymensingh', 24.9300, 89.9500),
(23, 'Jashore', 'যশোর', 'Jessore', 'Khulna', 23.1700, 89.2100),
(24, 'Jhalokathi', 'ঝালকাঠি', NULL, 'Barishal', 22.6400, 90.2000),
(25, 'Jhenaidah', 'ঝিনাইদহ', NULL, 'Khulna', 23.5400, 89.1500),
(26, 'Joypurhat', 'জয়পুরহাট', NULL, 'Rajshahi', 25.1000, 89.0300),
(27, 'Khagrachhari', 'খাগড়াছড়ি', NULL, 'Chattogram', 23.1200, 91.9800),
(28, 'Khulna', 'খুলনা', NULL, 'Khulna', 22.8200, 89.5600),
(29, 'Kishoreganj', 'কিশোরগঞ্জ', NULL, 'Dhaka', 24.4400, 90.7800),
(30, 'Kurigram', 'কুড়িগ্রাম', NULL, 'Rangpur', 25.8100, 89.6500),
(31, 'Kushtia', 'কুষ্টিয়া', NULL, 'Khulna', 23.9000, 89.1200),
(32, 'Lakshmipur', 'লক্ষ্মীপুর', NULL, 'Chattogram', 22.9400, 90.8400),
(33, 'Lalmonirhat', 'লালমনিরহাট', NULL, 'Rangpur', 25.9200, 89.4500),
(34, 'Madaripur', 'মাদারীপুর', NULL, 'Dhaka', 23.1700, 90.1900),
(35, 'Magura', 'মাগুরা', NULL, 'Khulna', 23.4900, 89.4200),
(36, 'Manikganj', 'মানিকগঞ্জ', NULL, 'Dhaka', 23.8600, 90.0000),
(37, 'Meherpur', 'মেহেরপুর', NULL, 'Khulna', 23.7600, 88.6400),
(38, 'Moulvibazar', 'মৌলভীবাজার', NULL, 'Sylhet', 24.4800, 91.7700),
(39, 'Munshiganj', 'মুন্সীগঞ্জ', NULL, 'Dhaka', 23.5400, 90.5300),
(40, 'Mymensingh', 'ময়মনসিংহ', NULL, 'Mymensingh', 24.7500, 90.4000),
(41, 'Naogaon', 'নওগাঁ', NULL, 'Rajshahi', 24.7900, 88.9300),
(42, 'Narail', 'নড়াইল', NULL, 'Khulna', 23.1700, 89.5100),
(43, 'Narayanganj', 'নারায়ণগঞ্জ', NULL, 'Dhaka', 23.6200, 90.5000),
(44, 'Narsingdi', 'নরসিংদী', NULL, 'Dhaka', 23.9200, 90.7200),
(45, 'Natore', 'নাটোর', NULL, 'Rajshahi', 24.4200, 89.0000),
(46, 'Netrokona', 'নেত্রকোনা', NULL, 'Mymensingh', 24.8800, 90.7300),
(47, 'Nilphamari', 'নীলফামারী', NULL, 'Rangpur', 25.9300, 88.8600),
(48, 'Noakhali', 'নোয়াখালী', NULL, 'Chattogram', 22.8700, 91.1000),
(49, 'Pabna', 'পাবনা', NULL, 'Rajshahi', 24.0100, 89.2400),
(50, 'Panchagarh', 'পঞ্চগড়', NULL, 'Rangpur', 26.3400, 88.5600),
(51, 'Patuakhali', 'পটুয়াখালী', NULL, 'Barishal', 22.3600, 90.3300),
(52, 'Pirojpur', 'পিরোজপুর', NULL, 'Barishal', 22.5800, 89.9700),
(53, 'Rajbari', 'রাজবাড়ী', NULL, 'Dhaka', 23.7600, 89.6400),
(54, 'Rajshahi', 'রাজশাহী', NULL, 'Rajshahi', 24.3700, 88.6000),
(55, 'Rangamati', 'রাঙামাটি', NULL, 'Chattogram', 22.6300, 92.1800),
(56, 'Rangpur', 'রংপুর', NULL, 'Rangpur', 25.7500, 89.2500),
(57, 'Satkhira', 'সাতক্ষীরা', NULL, 'Khulna', 22.7200, 89.0700),
(58, 'Shariatpur', 'শরীয়তপুর', NULL, 'Dhaka', 23.2400, 90.3500),
(59, 'Sherpur', 'শেরপুর', NULL, 'Mymensingh', 25.0200, 90.0200),
(60, 'Sirajganj', 'সিরাজগঞ্জ', NULL, 'Rajshahi', 24.4600, 89.7000),
(61, 'Sunamganj', 'সুনামগঞ্জ', NULL, 'Sylhet', 25.0700, 91.4000),
(62, 'Sylhet', 'সিলেট', NULL, 'Sylhet', 24.9000, 91.8700),
(63, 'Tangail', 'টাঙ্গাইল', NULL, 'Dhaka', 24.2500, 89.9200),
(64, 'Thakurgaon', 'ঠাকুরগাঁও', NULL, 'Rangpur', 26.0300, 88.4600);


/* =========================================================
   TABLE 3: farmers
========================================================= */

CREATE TABLE IF NOT EXISTS farmers (
    id VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    location VARCHAR(100) NOT NULL,
    district_id SMALLINT UNSIGNED DEFAULT NULL,
    land DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    email VARCHAR(150) DEFAULT NULL,
    nid VARCHAR(50) DEFAULT NULL,
    joined DATE DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_farmers_district (district_id),
    CONSTRAINT fk_farmer_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY unique_farmer_email (email),
    UNIQUE KEY unique_farmer_nid (nid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 4: crops
========================================================= */

CREATE TABLE IF NOT EXISTS crops (
    id VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    farmer_id VARCHAR(10) NOT NULL,
    land DECIMAL(10,2) NOT NULL DEFAULT 0,
    planting_date DATE DEFAULT NULL,
    harvest_date DATE DEFAULT NULL,

    status ENUM(
        'Growing',
        'Harvested',
        'Pending'
    ) NOT NULL DEFAULT 'Pending',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_crop_farmer (farmer_id),

    CONSTRAINT fk_crop_farmer
        FOREIGN KEY (farmer_id)
        REFERENCES farmers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 5: harvest_batches
========================================================= */

CREATE TABLE IF NOT EXISTS harvest_batches (
    id VARCHAR(10) NOT NULL,
    crop_id VARCHAR(10) NOT NULL,
    harvest_date DATE NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    location VARCHAR(150) NOT NULL,

    qc_status ENUM(
        'Pending',
        'Approved',
        'Rejected'
    ) NOT NULL DEFAULT 'Pending',

    inventory_status ENUM(
        'Awaiting QC',
        'In Inventory',
        'Sold',
        'Rejected'
    ) NOT NULL DEFAULT 'Awaiting QC',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_batch_crop (crop_id),

    CONSTRAINT fk_batch_crop
        FOREIGN KEY (crop_id)
        REFERENCES crops(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_batch_quantity
        CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 6: quality_checks
========================================================= */

CREATE TABLE IF NOT EXISTS quality_checks (
    id VARCHAR(10) NOT NULL,
    batch_id VARCHAR(10) NOT NULL,
    inspector VARCHAR(120) NOT NULL,
    inspection_date DATE NOT NULL,
    grade VARCHAR(10) NOT NULL,
    moisture DECIMAL(5,2) NOT NULL,

    result ENUM(
        'Approved',
        'Rejected'
    ) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_qc_batch (batch_id),

    CONSTRAINT fk_qc_batch
        FOREIGN KEY (batch_id)
        REFERENCES harvest_batches(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_qc_moisture
        CHECK (
            moisture >= 0
            AND moisture <= 100
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 7: cold_stores
========================================================= */

/* ---------------------------------------------------------
   COLD STORAGE: cold stores with a temperature range and
   capacity, and temperature readings taken over time.
   Stock (inventory) can be kept in one cold store.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS cold_stores (
    id VARCHAR(10) NOT NULL,
    name VARCHAR(120) NOT NULL,
    location VARCHAR(150) NOT NULL,
    district_id SMALLINT UNSIGNED DEFAULT NULL,
    capacity_ton DECIMAL(10,2) NOT NULL,
    min_temp_c DECIMAL(4,1) NOT NULL,
    max_temp_c DECIMAL(4,1) NOT NULL,
    manager VARCHAR(120) NULL,
    status ENUM('operational', 'maintenance') NOT NULL DEFAULT 'operational',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cold_stores_district (district_id),
    CONSTRAINT fk_cold_store_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_cold_capacity CHECK (capacity_ton > 0),
    CONSTRAINT chk_cold_range CHECK (min_temp_c < max_temp_c)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 8: cold_readings
========================================================= */

CREATE TABLE IF NOT EXISTS cold_readings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cold_store_id VARCHAR(10) NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    temperature_c DECIMAL(4,1) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cold_readings_store (cold_store_id, recorded_at),
    CONSTRAINT fk_cold_readings_store FOREIGN KEY (cold_store_id)
        REFERENCES cold_stores (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 9: products
========================================================= */

/* ---------------------------------------------------------
   PRODUCTS: what is on sale to buyers (one listing per lot).
   Photos are stored in assets/products.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(10) NOT NULL,
    farmer_id VARCHAR(10) NOT NULL,
    district_id SMALLINT UNSIGNED DEFAULT NULL,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(60) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    unit_type ENUM('kg', 'ton', 'bag', 'crate', 'liter', 'box') NOT NULL DEFAULT 'kg',
    quantity_available DECIMAL(10,2) NOT NULL DEFAULT 0,
    harvest_date DATE NULL,
    expiry_date DATE NULL,
    storage_temp_c DECIMAL(4,1) NULL,
    is_organic TINYINT(1) NOT NULL DEFAULT 0,
    image VARCHAR(100) NULL,
    status ENUM('active', 'low_stock', 'out_of_stock', 'archived') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_district (district_id),
    CONSTRAINT fk_product_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_products_farmer (farmer_id),
    KEY idx_products_status (status),
    CONSTRAINT fk_products_farmer FOREIGN KEY (farmer_id) REFERENCES farmers (id) ON DELETE RESTRICT,
    CONSTRAINT chk_products_price CHECK (unit_price >= 0),
    CONSTRAINT chk_products_qty CHECK (quantity_available >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 10: product_orders
========================================================= */

/* ---------------------------------------------------------
   PRODUCT ORDERS: placed by buyers from the cart.
   Each line keeps the name and price at the time of the order.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS product_orders (
    id VARCHAR(10) NOT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    district_id SMALLINT UNSIGNED DEFAULT NULL,
    address VARCHAR(255) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    status ENUM('New', 'Confirmed', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'New',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_product_orders_user (user_id),
    KEY idx_product_orders_status (status),
    KEY idx_product_orders_district (district_id),
    CONSTRAINT fk_product_order_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_product_order_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_product_orders_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 11: product_order_items
========================================================= */

CREATE TABLE IF NOT EXISTS product_order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id VARCHAR(10) NOT NULL,
    product_id VARCHAR(10) DEFAULT NULL,
    title VARCHAR(180) NOT NULL,
    unit_type VARCHAR(10) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_item_order FOREIGN KEY (order_id) REFERENCES product_orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_item_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL,
    CONSTRAINT chk_order_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 12: inventory
========================================================= */

CREATE TABLE IF NOT EXISTS inventory (
    id VARCHAR(10) NOT NULL,
    batch_id VARCHAR(10) NOT NULL,

    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    available DECIMAL(10,2) NOT NULL DEFAULT 0,
    reserved DECIMAL(10,2) NOT NULL DEFAULT 0,

    location VARCHAR(150) NOT NULL,

    cold_store_id VARCHAR(10) NULL,

    status ENUM(
        'Available',
        'Partially Reserved',
        'Out of Stock'
    ) NOT NULL DEFAULT 'Available',

    threshold DECIMAL(10,2) NOT NULL DEFAULT 0,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_inventory_batch (batch_id),

    KEY idx_inventory_cold_store (cold_store_id),
    CONSTRAINT fk_inventory_cold_store FOREIGN KEY (cold_store_id)
        REFERENCES cold_stores (id) ON DELETE SET NULL,

    CONSTRAINT fk_inventory_batch
        FOREIGN KEY (batch_id)
        REFERENCES harvest_batches(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_inventory_total
        CHECK (total >= 0),

    CONSTRAINT chk_inventory_available
        CHECK (available >= 0),

    CONSTRAINT chk_inventory_reserved
        CHECK (reserved >= 0),

    CONSTRAINT chk_inventory_threshold
        CHECK (threshold >= 0),

    CONSTRAINT chk_inventory_balance
        CHECK (available + reserved <= total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 13: market_orders
========================================================= */

CREATE TABLE IF NOT EXISTS market_orders (
    id VARCHAR(10) NOT NULL,
    inventory_id VARCHAR(10) NOT NULL,
    buyer VARCHAR(150) NOT NULL,
    district_id SMALLINT UNSIGNED DEFAULT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    order_date DATE NOT NULL,
    delivery_date DATE DEFAULT NULL,

    payment ENUM(
        'Paid',
        'Partial',
        'Unpaid'
    ) NOT NULL DEFAULT 'Unpaid',

    status ENUM(
        'Pending',
        'Processing',
        'In Transit',
        'Delivered',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_market_orders_district (district_id),
    KEY idx_market_orders_status_date (status, order_date),
    CONSTRAINT fk_order_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL,

    KEY idx_market_order_inventory (inventory_id),

    CONSTRAINT fk_market_order_inventory
        FOREIGN KEY (inventory_id)
        REFERENCES inventory(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_market_order_quantity
        CHECK (quantity > 0),

    CONSTRAINT chk_market_order_amount
        CHECK (amount >= 0),

    CONSTRAINT chk_market_order_dates
        CHECK (
            delivery_date IS NULL
            OR delivery_date >= order_date
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 14: market_order_log
========================================================= */

/* ---------------------------------------------------------
   MARKET ORDER LOG: every status change of a market order.
   Filled only by the trigger trg_market_order_after_update.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS market_order_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id VARCHAR(10) NOT NULL,
    old_status VARCHAR(20) NOT NULL,
    new_status VARCHAR(20) NOT NULL,
    changed_by VARCHAR(100) NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_log (order_id, changed_at),
    CONSTRAINT fk_order_log_order FOREIGN KEY (order_id) REFERENCES market_orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 15: vehicles
========================================================= */

CREATE TABLE IF NOT EXISTS vehicles (
    id VARCHAR(10) NOT NULL,
    registration VARCHAR(50) NOT NULL,
    type VARCHAR(100) NOT NULL,
    capacity DECIMAL(10,2) NOT NULL,

    driver VARCHAR(120) NOT NULL DEFAULT 'Unassigned',

    phone VARCHAR(20) DEFAULT NULL,

    status ENUM(
        'Available',
        'Active',
        'In Transit',
        'Maintenance'
    ) NOT NULL DEFAULT 'Available',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_vehicle_registration (registration),

    CONSTRAINT chk_vehicle_capacity
        CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 16: deliveries
========================================================= */

CREATE TABLE IF NOT EXISTS deliveries (
    id VARCHAR(10) NOT NULL,
    order_id VARCHAR(10) NOT NULL,
    vehicle_id VARCHAR(10) NOT NULL,
    delivery_date DATE NOT NULL,

    status ENUM(
        'Pending',
        'In Transit',
        'Delivered',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_delivery_order (order_id),

    KEY idx_delivery_vehicle (vehicle_id),

    CONSTRAINT fk_delivery_order
        FOREIGN KEY (order_id)
        REFERENCES market_orders(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_delivery_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 17: retail_products
========================================================= */

/* ---------------------------------------------------------
   RETAIL PRODUCTS: packs sold to super shops. The crop depends on
   the pack, not on the order, so it is stored here once (3NF).
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS retail_products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    crop_id VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY unique_retail_product (name, crop_id),
    KEY idx_retail_crop (crop_id),
    CONSTRAINT fk_retail_crop FOREIGN KEY (crop_id) REFERENCES crops (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================================================
   TABLE 18: super_shop_orders
========================================================= */

CREATE TABLE IF NOT EXISTS super_shop_orders (
    id VARCHAR(10) NOT NULL,
    shop VARCHAR(150) NOT NULL,
    retail_product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,

    unit VARCHAR(30) NOT NULL DEFAULT 'packs',

    order_date DATE NOT NULL,
    delivery_date DATE DEFAULT NULL,

    status ENUM(
        'Pending',
        'Processing',
        'Delivered',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_super_shop_product (retail_product_id),

    CONSTRAINT fk_super_shop_product
        FOREIGN KEY (retail_product_id)
        REFERENCES retail_products(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_super_shop_quantity
        CHECK (quantity > 0),

    CONSTRAINT chk_super_shop_dates
        CHECK (
            delivery_date IS NULL
            OR delivery_date >= order_date
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 19: demand_forecasts
========================================================= */

CREATE TABLE IF NOT EXISTS demand_forecasts (
    id VARCHAR(10) NOT NULL,
    crop_id VARCHAR(10) NOT NULL,

    current_demand DECIMAL(12,2) NOT NULL DEFAULT 0,
    predicted_demand DECIMAL(12,2) NOT NULL DEFAULT 0,

    confidence DECIMAL(5,2) NOT NULL DEFAULT 0,

    region VARCHAR(150) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_forecast_crop (crop_id),

    CONSTRAINT fk_forecast_crop
        FOREIGN KEY (crop_id)
        REFERENCES crops(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_forecast_current
        CHECK (current_demand >= 0),

    CONSTRAINT chk_forecast_predicted
        CHECK (predicted_demand >= 0),

    CONSTRAINT chk_forecast_confidence
        CHECK (
            confidence >= 0
            AND confidence <= 100
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 20: equipment_bookings
========================================================= */

CREATE TABLE IF NOT EXISTS equipment_bookings (
    id VARCHAR(10) NOT NULL,
    equipment VARCHAR(150) NOT NULL,
    purpose VARCHAR(150) NOT NULL,
    farmer_id VARCHAR(10) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    status ENUM(
        'Pending',
        'Active',
        'Returned',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_equipment_booking_farmer (farmer_id),

    CONSTRAINT fk_equipment_booking_farmer
        FOREIGN KEY (farmer_id)
        REFERENCES farmers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_equipment_booking_dates
        CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 21: consultations
========================================================= */

CREATE TABLE IF NOT EXISTS consultations (
    id VARCHAR(10) NOT NULL,
    farmer_id VARCHAR(10) NOT NULL,
    expert VARCHAR(150) NOT NULL,
    topic VARCHAR(255) NOT NULL,
    consultation_date DATE NOT NULL,

    status ENUM(
        'Scheduled',
        'Completed',
        'Cancelled'
    ) NOT NULL DEFAULT 'Scheduled',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_consultation_farmer (farmer_id),
    KEY idx_consultation_date (consultation_date),

    CONSTRAINT fk_consultation_farmer
        FOREIGN KEY (farmer_id)
        REFERENCES farmers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 22: iot_devices
========================================================= */

CREATE TABLE IF NOT EXISTS iot_devices (
    id VARCHAR(10) NOT NULL,
    vehicle_id VARCHAR(10) NOT NULL,

    active TINYINT(1) NOT NULL DEFAULT 0,

    speed DECIMAL(8,2) NOT NULL DEFAULT 0,
    temperature DECIMAL(6,2) DEFAULT NULL,
    humidity DECIMAL(5,2) DEFAULT NULL,

    engine ENUM(
        'On',
        'Off'
    ) NOT NULL DEFAULT 'Off',

    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,

    delivery_id VARCHAR(10) DEFAULT NULL,

    last_update DATETIME NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_iot_vehicle (vehicle_id),

    KEY idx_iot_delivery (delivery_id),

    CONSTRAINT fk_iot_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_iot_delivery
        FOREIGN KEY (delivery_id)
        REFERENCES deliveries(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT chk_iot_speed
        CHECK (speed >= 0),

    CONSTRAINT chk_iot_humidity
        CHECK (
            humidity IS NULL
            OR (
                humidity >= 0
                AND humidity <= 100
            )
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 23: iot_event_logs
========================================================= */

CREATE TABLE IF NOT EXISTS iot_event_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id VARCHAR(10) NOT NULL,
    event_time DATETIME NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    message VARCHAR(500) NOT NULL,

    level ENUM(
        'info',
        'success',
        'warning',
        'danger'
    ) NOT NULL DEFAULT 'info',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_iot_event_device (device_id),
    KEY idx_iot_event_time (event_time),

    CONSTRAINT fk_iot_event_device
        FOREIGN KEY (device_id)
        REFERENCES iot_devices(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 24: notifications
========================================================= */

CREATE TABLE IF NOT EXISTS notifications (
    id VARCHAR(10) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message VARCHAR(500) NOT NULL,

    type ENUM(
        'harvest',
        'quality',
        'inventory',
        'order',
        'delivery',
        'equipment',
        'consultation',
        'system'
    ) NOT NULL DEFAULT 'system',

    is_read TINYINT(1) NOT NULL DEFAULT 0,

    link VARCHAR(255) DEFAULT NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_notification_read (is_read),
    KEY idx_notification_type (type),
    KEY idx_notification_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 25: price_trends
========================================================= */

CREATE TABLE IF NOT EXISTS price_trends (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    crop_id VARCHAR(10) NOT NULL,
    price_date DATE NOT NULL,
    price DECIMAL(10,2) NOT NULL,

    unit VARCHAR(30) NOT NULL DEFAULT '৳/kg',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY unique_crop_price_date (
        crop_id,
        price_date
    ),
    KEY idx_price_date (price_date),

    CONSTRAINT fk_price_crop
        FOREIGN KEY (crop_id)
        REFERENCES crops(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_price_positive
        CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* =========================================================
   TABLE 26: attachments
========================================================= */

/* ---------------------------------------------------------
   ATTACHMENTS (pictures and PDFs linked to farmers, crops,
   harvest batches and market orders). Files are stored in
   storage/attachments; this table keeps their details.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS attachments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type ENUM('farmer', 'crop', 'batch', 'order') NOT NULL,
    entity_id VARCHAR(20) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(100) NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_attachments_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* The triggers are created near the end of this file. They are removed
   first, so that they do not act on the sample rows on a second import. */
DROP TRIGGER IF EXISTS trg_market_order_before_insert;
DROP TRIGGER IF EXISTS trg_quality_check_before_insert;
DROP TRIGGER IF EXISTS trg_quality_check_after_insert;
DROP TRIGGER IF EXISTS trg_market_order_after_update;
DROP TRIGGER IF EXISTS trg_cold_reading_after_insert;

/* =========================================================
   UPGRADE AN OLDER DATABASE
   CREATE TABLE IF NOT EXISTS never changes a table that is
   already there. Each step below adds a missing column, and does
   nothing when the column exists. No data is removed.
========================================================= */

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventory' AND COLUMN_NAME = 'cold_store_id') = 0,
    'ALTER TABLE inventory ADD COLUMN cold_store_id VARCHAR(10) NULL AFTER location, ADD KEY idx_inventory_cold_store (cold_store_id), ADD CONSTRAINT fk_inventory_cold_store FOREIGN KEY (cold_store_id) REFERENCES cold_stores (id) ON DELETE SET NULL',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'farmers' AND COLUMN_NAME = 'district_id') = 0,
    'ALTER TABLE farmers ADD COLUMN district_id SMALLINT UNSIGNED DEFAULT NULL AFTER location, ADD KEY idx_farmers_district (district_id), ADD CONSTRAINT fk_farmer_district FOREIGN KEY (district_id) REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cold_stores' AND COLUMN_NAME = 'district_id') = 0,
    'ALTER TABLE cold_stores ADD COLUMN district_id SMALLINT UNSIGNED DEFAULT NULL AFTER location, ADD KEY idx_cold_stores_district (district_id), ADD CONSTRAINT fk_cold_store_district FOREIGN KEY (district_id) REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'district_id') = 0,
    'ALTER TABLE products ADD COLUMN district_id SMALLINT UNSIGNED DEFAULT NULL AFTER farmer_id, ADD KEY idx_products_district (district_id), ADD CONSTRAINT fk_product_district FOREIGN KEY (district_id) REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'market_orders' AND COLUMN_NAME = 'district_id') = 0,
    'ALTER TABLE market_orders ADD COLUMN district_id SMALLINT UNSIGNED DEFAULT NULL AFTER buyer, ADD KEY idx_market_orders_district (district_id), ADD CONSTRAINT fk_order_district FOREIGN KEY (district_id) REFERENCES districts (id) ON UPDATE CASCADE ON DELETE SET NULL',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

-- Super shop orders: move the product name and crop into retail_products (3NF).
SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'super_shop_orders' AND COLUMN_NAME = 'product') = 1,
    'INSERT IGNORE INTO retail_products (name, crop_id) SELECT DISTINCT product, crop_id FROM super_shop_orders',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'super_shop_orders' AND COLUMN_NAME = 'retail_product_id') = 0,
    'ALTER TABLE super_shop_orders ADD COLUMN retail_product_id INT UNSIGNED NULL AFTER shop',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'super_shop_orders' AND COLUMN_NAME = 'product') = 1,
    'UPDATE super_shop_orders o INNER JOIN retail_products r ON r.name = o.product COLLATE utf8mb4_unicode_ci AND r.crop_id = o.crop_id SET o.retail_product_id = r.id',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'super_shop_orders' AND COLUMN_NAME = 'product') = 1,
    'ALTER TABLE super_shop_orders DROP FOREIGN KEY fk_super_shop_crop, DROP KEY idx_super_shop_crop, MODIFY retail_product_id INT UNSIGNED NOT NULL, ADD KEY idx_super_shop_product (retail_product_id), ADD CONSTRAINT fk_super_shop_product FOREIGN KEY (retail_product_id) REFERENCES retail_products (id) ON UPDATE CASCADE ON DELETE RESTRICT, DROP COLUMN crop_id, DROP COLUMN product',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;

SET @ddl = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'market_orders' AND INDEX_NAME = 'idx_market_orders_status_date') = 0,
    'ALTER TABLE market_orders ADD KEY idx_market_orders_status_date (status, order_date)',
    'DO 0');
PREPARE upgrade_step FROM @ddl; EXECUTE upgrade_step; DEALLOCATE PREPARE upgrade_step;



/* =========================================================
   PART 2: SAMPLE DATA
========================================================= */


/* =========================================================
   FARMERS
========================================================= */

INSERT IGNORE INTO farmers
(
    id,
    name,
    phone,
    location,
    land,
    status,
    email,
    nid,
    joined
)
VALUES

(
    'F001',
    'Rahim Uddin',
    '01711-234567',
    'Mymensingh',
    12.50,
    'active',
    'rahim@agri.bd',
    'NID1234567890',
    '2022-03-15'
),

(
    'F002',
    'Sufia Begum',
    '01812-345678',
    'Rajshahi',
    8.20,
    'active',
    'sufia@agri.bd',
    'NID2345678901',
    '2022-06-12'
),

(
    'F003',
    'Karim Hossain',
    '01913-456789',
    'Khulna',
    20.00,
    'active',
    'karim@agri.bd',
    'NID3456789012',
    '2022-09-08'
),

(
    'F004',
    'Nasrin Akter',
    '01614-567890',
    'Sylhet',
    5.80,
    'inactive',
    'nasrin@agri.bd',
    'NID4567890123',
    '2023-01-17'
),

(
    'F005',
    'Jalal Ahmed',
    '01515-678901',
    'Chittagong',
    15.30,
    'active',
    'jalal@agri.bd',
    'NID5678901234',
    '2023-04-21'
),

(
    'F006',
    'Fatema Khatun',
    '01716-789012',
    'Dhaka',
    3.10,
    'active',
    'fatema@agri.bd',
    'NID6789012345',
    '2023-08-10'
);


/* =========================================================
   CROPS
========================================================= */

INSERT IGNORE INTO crops
(
    id,
    name,
    category,
    farmer_id,
    land,
    planting_date,
    harvest_date,
    status
)
VALUES

(
    'C001',
    'Aman Rice',
    'Grain',
    'F001',
    5.00,
    '2024-07-15',
    '2024-11-30',
    'Harvested'
),

(
    'C002',
    'Mustard',
    'Oilseed',
    'F001',
    3.50,
    '2024-11-01',
    '2025-02-15',
    'Harvested'
),

(
    'C003',
    'Wheat',
    'Grain',
    'F002',
    8.20,
    '2024-11-20',
    '2025-03-10',
    'Harvested'
),

(
    'C004',
    'Jute',
    'Fiber',
    'F003',
    10.00,
    '2024-04-01',
    '2024-08-30',
    'Harvested'
),

(
    'C005',
    'Potato',
    'Vegetable',
    'F003',
    5.00,
    '2024-10-15',
    '2025-01-20',
    'Harvested'
),

(
    'C006',
    'Tomato',
    'Vegetable',
    'F004',
    2.50,
    '2024-09-20',
    '2024-12-20',
    'Pending'
),

(
    'C007',
    'Maize',
    'Grain',
    'F005',
    8.00,
    '2024-03-10',
    '2024-07-20',
    'Harvested'
),

(
    'C008',
    'Lentil',
    'Legume',
    'F005',
    4.00,
    '2024-10-25',
    '2025-02-28',
    'Harvested'
),

(
    'C009',
    'Brinjal',
    'Vegetable',
    'F006',
    3.10,
    '2024-08-15',
    '2024-11-15',
    'Harvested'
),

(
    'C010',
    'Boro Rice',
    'Grain',
    'F002',
    6.00,
    '2026-12-10',
    '2027-04-25',
    'Growing'
),

(
    'C011',
    'Potato',
    'Vegetable',
    'F001',
    2.40,
    '2026-11-15',
    '2027-02-20',
    'Growing'
);


/* =========================================================
   HARVEST BATCHES
========================================================= */

INSERT IGNORE INTO harvest_batches
(
    id,
    crop_id,
    harvest_date,
    quantity,
    location,
    qc_status,
    inventory_status
)
VALUES

(
    'HB001',
    'C001',
    '2024-11-28',
    7.20,
    'Mymensingh Warehouse',
    'Approved',
    'In Inventory'
),

(
    'HB002',
    'C002',
    '2025-02-14',
    2.00,
    'Gazipur Farm',
    'Pending',
    'Awaiting QC'
),

(
    'HB003',
    'C003',
    '2025-03-08',
    11.80,
    'Rajshahi Warehouse',
    'Approved',
    'In Inventory'
),

(
    'HB004',
    'C004',
    '2024-08-28',
    14.50,
    'Khulna Warehouse',
    'Approved',
    'Sold'
),

(
    'HB005',
    'C005',
    '2025-01-18',
    38.50,
    'Gazipur Farm',
    'Pending',
    'Awaiting QC'
),

(
    'HB006',
    'C007',
    '2024-07-18',
    19.00,
    'Chittagong Depot',
    'Rejected',
    'Rejected'
),

(
    'HB007',
    'C008',
    '2025-02-26',
    3.10,
    'Dhaka Warehouse',
    'Approved',
    'In Inventory'
),

(
    'HB008',
    'C009',
    '2024-11-13',
    11.50,
    'Dhaka Warehouse',
    'Approved',
    'In Inventory'
);


/* =========================================================
   QUALITY CHECKS
========================================================= */

INSERT IGNORE INTO quality_checks
(
    id,
    batch_id,
    inspector,
    inspection_date,
    grade,
    moisture,
    result
)
VALUES

(
    'QC001',
    'HB001',
    'Dr. Mizanur Rahman',
    '2024-11-30',
    'A',
    12.50,
    'Approved'
),

(
    'QC002',
    'HB003',
    'Eng. Taslima Akter',
    '2025-03-10',
    'B+',
    13.20,
    'Approved'
),

(
    'QC003',
    'HB004',
    'Dr. Mizanur Rahman',
    '2024-09-01',
    'A+',
    10.80,
    'Approved'
),

(
    'QC004',
    'HB006',
    'Eng. Taslima Akter',
    '2024-07-20',
    'C',
    18.90,
    'Rejected'
),

(
    'QC005',
    'HB007',
    'Dr. Kamal Pasha',
    '2025-02-28',
    'A',
    11.20,
    'Approved'
),

(
    'QC006',
    'HB008',
    'Dr. Kamal Pasha',
    '2024-11-15',
    'B',
    92.00,
    'Approved'
);


/* =========================================================
   INVENTORY
========================================================= */

/* Sample products (from the AgriHub demo catalogue).
   Dates count from the day of import, so nothing is expired on day one. */
INSERT IGNORE INTO products
(id, farmer_id, title, category, unit_price, unit_type, quantity_available, harvest_date, expiry_date, storage_temp_c, is_organic, image, status) VALUES
('PRD001', 'F001', 'Rajshahi Thai Guava (Peyara)', 'Fruits & Berries', 90.00, 'kg', 1400.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 20 DAY, 8.0, 1, 'guava.webp', 'active'),
('PRD002', 'F003', 'Dinajpur Chinigura Aromatic Rice', 'Grains & Cereals', 165.00, 'kg', 1880.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 268 DAY, 18.0, 1, 'rice.webp', 'active'),
('PRD003', 'F003', 'Sirajganj Chilled Whole Milk', 'Dairy & Cold Chain', 95.00, 'liter', 2360.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 7 DAY, 3.2, 0, 'milk.webp', 'active'),
('PRD004', 'F003', 'Tangail Cold-Pressed Mustard Oil', 'Oils & Seeds', 320.00, 'liter', 2840.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 236 DAY, 20.0, 1, 'mustard-oil.webp', 'active'),
('PRD005', 'F004', 'Bogura Red Tomatoes', 'Vegetables', 85.00, 'kg', 3320.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 13 DAY, 11.0, 1, 'tomato.webp', 'active'),
('PRD006', 'F001', 'Natore Shabri Bananas', 'Fruits & Berries', 70.00, 'kg', 3800.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 10 DAY, 14.0, 1, 'banana.webp', 'active'),
('PRD007', 'F002', 'Munshiganj Diamond Potatoes', 'Vegetables', 45.00, 'kg', 4280.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 117 DAY, 4.0, 0, 'potato.webp', 'active'),
('PRD008', 'F004', 'Sylhet Kamala Oranges', 'Fruits & Berries', 190.00, 'kg', 4760.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 36 DAY, 6.0, 1, 'orange.webp', 'active'),
('PRD009', 'F005', 'Naogaon Miniket Parboiled Rice', 'Grains & Cereals', 78.00, 'kg', 5240.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 269 DAY, 20.0, 0, 'paddy.webp', 'active'),
('PRD010', 'F001', 'Pabna Cow Ghee', 'Dairy & Cold Chain', 1150.00, 'liter', 5720.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 178 DAY, 12.0, 1, 'ghee.webp', 'active'),
('PRD011', 'F004', 'Bogura Green Chillies', 'Vegetables', 140.00, 'kg', 1400.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 15 DAY, 8.0, 0, 'chilli.webp', 'active'),
('PRD012', 'F004', 'Khulna Sun-Dried Sesame (Til)', 'Oils & Seeds', 225.00, 'kg', 1880.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 236 DAY, 19.0, 1, 'mustard-seed.webp', 'active'),
('PRD013', 'F001', 'Natore Ripe Papaya', 'Fruits & Berries', 60.00, 'kg', 2360.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 13 DAY, 10.0, 1, 'papaya.webp', 'active'),
('PRD014', 'F005', 'Thakurgaon Dried Maize Grain', 'Grains & Cereals', 42.00, 'kg', 2840.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 238 DAY, 16.0, 0, 'maize.webp', 'active'),
('PRD015', 'F003', 'Gazipur Hydroponic Baby Spinach', 'Vegetables', 175.00, 'kg', 3320.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 7 DAY, 2.5, 1, 'spinach.webp', 'active'),
('PRD016', 'F001', 'Pabna Fresh Paneer', 'Dairy & Cold Chain', 540.00, 'kg', 3800.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 10 DAY, 3.0, 0, 'paneer.webp', 'active'),
('PRD017', 'F003', 'Tangail Black Mustard Seeds', 'Oils & Seeds', 165.00, 'kg', 4280.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 299 DAY, 21.0, 1, 'mustard-seed.webp', 'active'),
('PRD018', 'F004', 'Barishal Green Coconuts (Daab)', 'Fruits & Berries', 1200.00, 'crate', 4760.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 26 DAY, 12.0, 0, 'coconut.webp', 'low_stock'),
('PRD019', 'F003', 'Dinajpur Kataribhog Rice', 'Grains & Cereals', 155.00, 'kg', 5240.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 267 DAY, 18.0, 1, 'rice.webp', 'active'),
('PRD020', 'F001', 'Jashore Flat Beans (Shim)', 'Vegetables', 72.00, 'kg', 5720.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 10 DAY, 7.0, 1, 'bean.webp', 'active'),
('PRD021', 'F002', 'Chapainawabganj Malta Oranges', 'Fruits & Berries', 160.00, 'kg', 1400.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 44 DAY, 6.0, 1, 'malta.webp', 'active'),
('PRD022', 'F002', 'Kushtia Red Lentils (Moshur Dal)', 'Grains & Cereals', 148.00, 'kg', 1880.00, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 298 DAY, 19.0, 0, 'lentil.webp', 'active'),
('PRD023', 'F002', 'Cumilla Green Cabbage', 'Vegetables', 52.00, 'kg', 2360.00, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 42 DAY, 4.0, 0, 'cabbage.webp', 'active'),
('PRD024', 'F005', 'Mymensingh Sour Yogurt (Tok Doi)', 'Dairy & Cold Chain', 180.00, 'liter', 2840.00, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 10 DAY, 3.8, 1, 'yogurt.webp', 'active'),
('PRD025', 'F004', 'Khulna Refined Sunflower Oil', 'Oils & Seeds', 285.00, 'liter', 3320.00, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 269 DAY, 20.0, 0, 'sunflower-oil.webp', 'active');

/* Sample cold stores and temperature readings */
INSERT IGNORE INTO cold_stores (id, name, location, capacity_ton, min_temp_c, max_temp_c, manager, status) VALUES
('CS001', 'Dhaka Central Cold Hub', 'Tejgaon, Dhaka', 500.00, 2.0, 6.0, 'Mahmudul Hasan', 'operational'),
('CS002', 'Bogura Northern Cold Vault', 'Bogura Sadar', 200.00, 2.0, 8.0, 'Shahin Alam', 'operational'),
('CS003', 'Chattogram Port Cold Store', 'Pahartali, Chattogram', 300.00, 1.0, 5.0, 'Nasima Begum', 'operational');

INSERT IGNORE INTO cold_readings (id, cold_store_id, recorded_at, temperature_c) VALUES
(1, 'CS001', '2026-12-27 06:00:00', 4.2),
(2, 'CS001', '2026-12-27 12:00:00', 4.6),
(3, 'CS001', '2026-12-27 18:00:00', 5.1),
(4, 'CS002', '2026-12-27 06:00:00', 6.8),
(5, 'CS002', '2026-12-27 12:00:00', 9.1),
(6, 'CS002', '2026-12-27 18:00:00', 9.4),
(7, 'CS003', '2026-12-27 06:00:00', 2.6),
(8, 'CS003', '2026-12-27 12:00:00', 2.3);

INSERT IGNORE INTO inventory
(
    id,
    batch_id,
    total,
    available,
    reserved,
    location,
    cold_store_id,
    status,
    threshold
)
VALUES

(
    'INV001',
    'HB001',
    5.20,
    3.70,
    1.50,
    'Mymensingh Central Warehouse',
    NULL,
    'Partially Reserved',
    6.00
),

(
    'INV002',
    'HB003',
    11.80,
    8.00,
    3.80,
    'Rajshahi Agro Store',
    NULL,
    'Partially Reserved',
    5.00
),

(
    'INV003',
    'HB004',
    0.00,
    0.00,
    0.00,
    'Khulna Export Hub',
    NULL,
    'Out of Stock',
    2.00
),

(
    'INV004',
    'HB007',
    3.10,
    2.50,
    0.60,
    'Dhaka Central Warehouse',
    NULL,
    'Partially Reserved',
    3.00
),

(
    'INV005',
    'HB008',
    6.50,
    6.50,
    0.00,
    'Dhaka Central Warehouse',
    'CS001',
    'Available',
    3.00
);


/* =========================================================
   MARKET ORDERS
========================================================= */

INSERT IGNORE INTO market_orders
(
    id,
    inventory_id,
    buyer,
    quantity,
    amount,
    order_date,
    delivery_date,
    payment,
    status
)
VALUES

(
    'ORD001',
    'INV001',
    'Dhaka Fresh Market',
    2.00,
    57000,
    '2024-12-02',
    '2024-12-10',
    'Paid',
    'Delivered'
),

(
    'ORD002',
    'INV002',
    'Rahman Traders',
    3.80,
    121600,
    '2025-03-12',
    '2025-03-20',
    'Partial',
    'In Transit'
),

(
    'ORD003',
    'INV004',
    'BD Export Corp',
    0.60,
    57000,
    '2025-03-05',
    '2025-03-15',
    'Unpaid',
    'Pending'
),

(
    'ORD004',
    'INV005',
    'Sylhet Agri Hub',
    5.00,
    90000,
    '2024-11-17',
    '2024-11-22',
    'Paid',
    'Delivered'
),

(
    'ORD005',
    'INV001',
    'Meghna Food Ltd',
    1.50,
    43500,
    '2025-01-10',
    '2025-01-18',
    'Unpaid',
    'Processing'
);


/* =========================================================
   VEHICLES
========================================================= */

INSERT IGNORE INTO vehicles
(
    id,
    registration,
    type,
    capacity,
    driver,
    phone,
    status
)
VALUES

(
    'VEH001',
    'DHA-GA-1234',
    'Refrigerated Truck',
    10.00,
    'Abdul Karim',
    '01711-223344',
    'Active'
),

(
    'VEH002',
    'CTG-BA-5678',
    'Cargo Van',
    5.00,
    'Ruhul Amin',
    '01812-334455',
    'In Transit'
),

(
    'VEH003',
    'KHU-CA-9012',
    'Flatbed Truck',
    15.00,
    'Mokhles Mia',
    '01913-445566',
    'Maintenance'
),

(
    'VEH004',
    'DHA-GA-3456',
    'Pickup Truck',
    2.00,
    'Unassigned',
    NULL,
    'Available'
);


/* =========================================================
   DELIVERIES
========================================================= */

INSERT IGNORE INTO deliveries
(
    id,
    order_id,
    vehicle_id,
    delivery_date,
    status
)
VALUES

(
    'DEL001',
    'ORD001',
    'VEH001',
    '2024-12-10',
    'Delivered'
),

(
    'DEL002',
    'ORD002',
    'VEH002',
    '2025-03-20',
    'In Transit'
),

(
    'DEL003',
    'ORD004',
    'VEH003',
    '2024-11-22',
    'Delivered'
);


/* =========================================================
   SUPER SHOP ORDERS
========================================================= */

INSERT IGNORE INTO retail_products (name, crop_id) VALUES
('Aman Rice (5kg pack)', 'C001'),
('Lentil (2kg pack)', 'C008'),
('Brinjal (1kg pack)', 'C009'),
('Wheat Flour (2kg)', 'C003');

INSERT IGNORE INTO super_shop_orders (id, shop, retail_product_id, quantity, unit, order_date, delivery_date, status) VALUES
('SS001', 'Shwapno Superstore', (SELECT id FROM retail_products WHERE name = 'Aman Rice (5kg pack)' AND crop_id = 'C001'), 500, 'packs', '2024-12-05', '2024-12-12', 'Delivered'),
('SS002', 'Agora Retail', (SELECT id FROM retail_products WHERE name = 'Lentil (2kg pack)' AND crop_id = 'C008'), 300, 'packs', '2025-03-06', '2025-03-16', 'Processing'),
('SS003', 'Meena Bazar', (SELECT id FROM retail_products WHERE name = 'Brinjal (1kg pack)' AND crop_id = 'C009'), 800, 'packs', '2024-11-18', '2024-11-23', 'Delivered'),
('SS004', 'Unimart', (SELECT id FROM retail_products WHERE name = 'Wheat Flour (2kg)' AND crop_id = 'C003'), 200, 'packs', '2025-03-14', '2025-03-22', 'Pending');


/* =========================================================
   DEMAND FORECASTS
========================================================= */

INSERT IGNORE INTO demand_forecasts
(
    id,
    crop_id,
    current_demand,
    predicted_demand,
    confidence,
    region
)
VALUES

(
    'DF001',
    'C001',
    850,
    920,
    87,
    'Dhaka / Chittagong'
),

(
    'DF002',
    'C003',
    1200,
    1350,
    91,
    'National'
),

(
    'DF003',
    'C005',
    3200,
    3500,
    78,
    'Dhaka / Sylhet'
),

(
    'DF004',
    'C008',
    420,
    480,
    85,
    'Dhaka'
),

(
    'DF005',
    'C007',
    680,
    720,
    82,
    'Chittagong / Khulna'
);


/* =========================================================
   EQUIPMENT BOOKINGS
========================================================= */

INSERT IGNORE INTO equipment_bookings
(
    id,
    equipment,
    purpose,
    farmer_id,
    start_date,
    end_date,
    status
)
VALUES

(
    'EB001',
    'Combine Harvester',
    'Harvesting',
    'F001',
    '2024-11-25',
    '2024-11-28',
    'Returned'
),

(
    'EB002',
    'Tractor (MF 240)',
    'Tillage',
    'F002',
    '2025-03-05',
    '2025-03-08',
    'Active'
),

(
    'EB003',
    'Drip Irrigation Set',
    'Irrigation',
    'F004',
    '2024-09-15',
    '2024-12-15',
    'Active'
),

(
    'EB004',
    'Sprayer Machine',
    'Pest Control',
    'F005',
    '2025-01-20',
    '2025-01-22',
    'Returned'
);


/* =========================================================
   CONSULTATIONS
========================================================= */

INSERT IGNORE INTO consultations
(
    id,
    farmer_id,
    expert,
    topic,
    consultation_date,
    status
)
VALUES

(
    'CON001',
    'F001',
    'Dr. Farid Ahmed',
    'Rice Blast Disease Control',
    '2024-10-15',
    'Completed'
),

(
    'CON002',
    'F002',
    'Agr. Nasima Khanom',
    'Wheat Irrigation Schedule',
    '2024-12-01',
    'Completed'
),

(
    'CON003',
    'F003',
    'Dr. Farid Ahmed',
    'Potato Late Blight Management',
    '2025-01-05',
    'Scheduled'
),

(
    'CON004',
    'F005',
    'Agr. Nasima Khanom',
    'Maize Fertilizer Application',
    '2024-06-10',
    'Completed'
),

(
    'CON005',
    'F005',
    'Dr. Kamal Hasan',
    'Post-harvest Storage Techniques',
    '2024-08-20',
    'Completed'
),

(
    'CON006',
    'F006',
    'Dr. Kamal Hasan',
    'Brinjal Pest Management',
    '2024-09-10',
    'Completed'
);


/* =========================================================
   IOT DEVICES
========================================================= */

INSERT IGNORE INTO iot_devices
(
    id,
    vehicle_id,
    active,
    speed,
    temperature,
    humidity,
    engine,
    latitude,
    longitude,
    delivery_id,
    last_update
)
VALUES

(
    'IOT001',
    'VEH001',
    0,
    0,
    4.70,
    78,
    'Off',
    23.8103000,
    90.4125000,
    'DEL001',
    '2025-03-11 08:30:00'
),

(
    'IOT002',
    'VEH002',
    1,
    64,
    22.30,
    65,
    'On',
    24.1234000,
    88.6789000,
    'DEL002',
    '2025-03-11 09:15:00'
),

(
    'IOT003',
    'VEH003',
    0,
    0,
    29.00,
    82,
    'Off',
    22.8456000,
    89.5432000,
    'DEL003',
    '2025-03-11 07:00:00'
),

(
    'IOT004',
    'VEH004',
    0,
    0,
    25.50,
    70,
    'Off',
    23.7901000,
    90.3987000,
    NULL,
    '2025-03-11 06:00:00'
);


/* =========================================================
   IOT EVENT LOGS
========================================================= */

INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT002',
    '2025-03-11 09:15:00',
    'Location Update',
    'Vehicle location updated during DEL002.',
    'info'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT002'
      AND event_time = '2025-03-11 09:15:00'
      AND event_type = 'Location Update'
);


INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT002',
    '2025-03-11 09:12:00',
    'Speed',
    'Vehicle travelling at 64 km/h.',
    'success'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT002'
      AND event_time = '2025-03-11 09:12:00'
      AND event_type = 'Speed'
);


INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT001',
    '2025-03-11 08:30:00',
    'Engine',
    'Engine turned off after delivery completion.',
    'info'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT001'
      AND event_time = '2025-03-11 08:30:00'
      AND event_type = 'Engine'
);


INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT001',
    '2025-03-11 08:28:00',
    'Temperature',
    'Cargo temperature stable at 4.7°C.',
    'success'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT001'
      AND event_time = '2025-03-11 08:28:00'
      AND event_type = 'Temperature'
);


INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT003',
    '2025-03-11 07:00:00',
    'Maintenance',
    'Vehicle currently unavailable for dispatch.',
    'warning'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT003'
      AND event_time = '2025-03-11 07:00:00'
      AND event_type = 'Maintenance'
);


INSERT INTO iot_event_logs
(
    device_id,
    event_time,
    event_type,
    message,
    level
)
SELECT
    'IOT004',
    '2025-03-11 06:00:00',
    'Vehicle Ready',
    'Pickup truck available for assignment.',
    'success'
WHERE NOT EXISTS (
    SELECT 1
    FROM iot_event_logs
    WHERE device_id = 'IOT004'
      AND event_time = '2025-03-11 06:00:00'
      AND event_type = 'Vehicle Ready'
);


/* =========================================================
   NOTIFICATIONS
========================================================= */

INSERT IGNORE INTO notifications
(
    id,
    title,
    message,
    type,
    is_read,
    link,
    created_at
)
VALUES

(
    'NOT001',
    'New Harvest Batch Ready',
    'HB005 Potato batch (38.5 ton) is awaiting quality check.',
    'harvest',
    0,
    'batch_details.php?id=HB005',
    '2025-03-11 08:00:00'
),

(
    'NOT002',
    'Quality Check Approved',
    'HB007 Lentil has been approved with Grade A.',
    'quality',
    0,
    'quality_checks.php?batch=HB007',
    '2025-03-11 05:00:00'
),

(
    'NOT003',
    'Low Stock Alert',
    'INV001 Aman Rice inventory is below threshold.',
    'inventory',
    0,
    'inventory_details.php?id=INV001',
    '2025-03-10 10:00:00'
),

(
    'NOT004',
    'New Market Order',
    'ORD005 from Meghna Food Ltd for 1.5 ton Aman Rice worth ৳43,500.',
    'order',
    1,
    'market_order_details.php?id=ORD005',
    '2025-03-09 10:00:00'
),

(
    'NOT005',
    'Delivery In Transit',
    'DEL002 for Rahman Traders is currently in transit with driver Ruhul Amin.',
    'delivery',
    1,
    'delivery_details.php?id=DEL002',
    '2025-03-08 10:00:00'
),

(
    'NOT006',
    'Equipment Booking',
    'Tractor (MF 240) is booked for Sufia Begum from March 5 to March 8, 2025.',
    'equipment',
    1,
    'equipment_details.php?id=EB002',
    '2025-03-06 10:00:00'
),

(
    'NOT007',
    'Consultation Scheduled',
    'Dr. Farid Ahmed consultation with Karim Hossain for Potato Late Blight Management.',
    'consultation',
    1,
    'consultation_details.php?id=CON003',
    '2025-03-04 10:00:00'
);


/* =========================================================
   PRICE TRENDS
========================================================= */

/* Aman Rice */

INSERT IGNORE INTO price_trends
(crop_id, price_date, price, unit)
VALUES
('C001', '2024-09-01', 26.50, '৳/kg'),
('C001', '2024-10-01', 27.00, '৳/kg'),
('C001', '2024-11-01', 27.50, '৳/kg'),
('C001', '2024-12-01', 28.50, '৳/kg'),
('C001', '2025-01-01', 28.00, '৳/kg'),
('C001', '2025-02-01', 28.70, '৳/kg'),
('C001', '2025-03-01', 29.00, '৳/kg');


/* Wheat */

INSERT IGNORE INTO price_trends
(crop_id, price_date, price, unit)
VALUES
('C003', '2024-09-01', 30.50, '৳/kg'),
('C003', '2024-10-01', 30.80, '৳/kg'),
('C003', '2024-11-01', 31.00, '৳/kg'),
('C003', '2024-12-01', 31.40, '৳/kg'),
('C003', '2025-01-01', 31.20, '৳/kg'),
('C003', '2025-02-01', 31.80, '৳/kg'),
('C003', '2025-03-01', 32.00, '৳/kg');


/* Lentil */

INSERT IGNORE INTO price_trends
(crop_id, price_date, price, unit)
VALUES
('C008', '2024-09-01', 90.00, '৳/kg'),
('C008', '2024-10-01', 91.00, '৳/kg'),
('C008', '2024-11-01', 92.50, '৳/kg'),
('C008', '2024-12-01', 93.00, '৳/kg'),
('C008', '2025-01-01', 92.80, '৳/kg'),
('C008', '2025-02-01', 94.00, '৳/kg'),
('C008', '2025-03-01', 95.00, '৳/kg');


/* Maize */

INSERT IGNORE INTO price_trends
(crop_id, price_date, price, unit)
VALUES
('C007', '2024-09-01', 26.50, '৳/kg'),
('C007', '2024-10-01', 26.80, '৳/kg'),
('C007', '2024-11-01', 27.20, '৳/kg'),
('C007', '2024-12-01', 27.00, '৳/kg'),
('C007', '2025-01-01', 26.70, '৳/kg'),
('C007', '2025-02-01', 26.90, '৳/kg'),
('C007', '2025-03-01', 27.00, '৳/kg');


/* Potato */

INSERT IGNORE INTO price_trends
(crop_id, price_date, price, unit)
VALUES
('C005', '2024-09-01', 23.00, '৳/kg'),
('C005', '2024-10-01', 24.00, '৳/kg'),
('C005', '2024-11-01', 25.00, '৳/kg'),
('C005', '2024-12-01', 24.50, '৳/kg'),
('C005', '2025-01-01', 23.50, '৳/kg'),
('C005', '2025-02-01', 22.80, '৳/kg'),
('C005', '2025-03-01', 22.00, '৳/kg');


/* =========================================================
   MORE SAMPLE DATA
   At least 15 rows in every main table and 158 cold store readings.
   These rows use numbers from 101 up, so they never mix with records
   that were added in the app before.
========================================================= */

INSERT IGNORE INTO farmers (id, name, phone, location, land, status, email, nid, joined) VALUES
('F101', 'Abdul Mannan', '01721-450101', 'Kahaloo, Bogura', 9.5, 'active', 'mannan@agri.bd', 'NID7100000101', '2023-11-05'),
('F102', 'Rokeya Khatun', '01822-450102', 'Santhia, Pabna', 6.25, 'active', 'rokeya@agri.bd', 'NID7100000102', '2023-12-18'),
('F103', 'Shafiqul Islam', '01923-450103', 'Birganj, Dinajpur', 18.0, 'active', 'shafiqul@agri.bd', 'NID7100000103', '2024-01-22'),
('F104', 'Monowara Begum', '01624-450104', 'Shibganj, Chapainawabganj', 4.75, 'active', 'monowara@agri.bd', 'NID7100000104', '2024-02-14'),
('F105', 'Habibur Rahman', '01525-450105', 'Jhikargacha, Jashore', 11.3, 'active', 'habibur@agri.bd', 'NID7100000105', '2024-04-09'),
('F106', 'Salma Akter', '01726-450106', 'Babuganj, Barishal', 5.4, 'active', 'salma@agri.bd', 'NID7100000106', '2024-06-27'),
('F107', 'Nurul Amin', '01827-450107', 'Chandina, Cumilla', 7.8, 'active', 'nurul@agri.bd', 'NID7100000107', '2024-08-03'),
('F108', 'Delwar Hossain', '01928-450108', 'Subarnachar, Noakhali', 14.6, 'active', 'delwar@agri.bd', 'NID7100000108', '2024-10-11'),
('F109', 'Parvin Sultana', '01629-450109', 'Pirganj, Rangpur', 3.9, 'inactive', 'parvin@agri.bd', 'NID7100000109', '2025-01-16'),
('F110', 'Aminul Haque', '01530-450110', 'Kumarkhali, Kushtia', 10.2, 'active', 'aminul@agri.bd', 'NID7100000110', '2025-03-02');

INSERT IGNORE INTO crops (id, name, category, farmer_id, land, planting_date, harvest_date, status) VALUES
('C101', 'Aus Rice', 'Grain', 'F101', 6.0, '2026-04-10', '2026-08-05', 'Harvested'),
('C102', 'Onion', 'Vegetable', 'F102', 4.0, '2025-11-20', '2026-03-18', 'Harvested'),
('C103', 'Hybrid Maize', 'Grain', 'F103', 12.0, '2026-03-05', '2026-07-12', 'Harvested'),
('C104', 'Green Chilli', 'Vegetable', 'F104', 2.5, '2026-06-15', '2026-10-08', 'Harvested'),
('C105', 'Sesame', 'Oilseed', 'F105', 5.0, '2026-03-01', '2026-06-10', 'Harvested'),
('C106', 'Mung Bean', 'Legume', 'F106', 3.2, '2026-01-25', '2026-04-20', 'Harvested'),
('C107', 'Cauliflower', 'Vegetable', 'F107', 2.8, '2026-09-05', '2026-11-25', 'Harvested'),
('C108', 'Soybean', 'Oilseed', 'F108', 8.5, '2026-01-10', '2026-05-02', 'Harvested'),
('C109', 'Sweet Potato', 'Vegetable', 'F109', 2.2, '2025-10-28', '2026-03-06', 'Harvested'),
('C110', 'Black Gram', 'Legume', 'F110', 4.6, '2026-08-28', '2026-11-20', 'Harvested');

INSERT IGNORE INTO harvest_batches (id, crop_id, harvest_date, quantity, location, qc_status, inventory_status) VALUES
('HB101', 'C101', '2026-08-05', 15.0, 'Bogura Warehouse', 'Approved', 'In Inventory'),
('HB102', 'C102', '2026-03-18', 18.0, 'Pabna Warehouse', 'Approved', 'In Inventory'),
('HB103', 'C103', '2026-07-12', 30.0, 'Dinajpur Depot', 'Approved', 'In Inventory'),
('HB104', 'C104', '2026-10-08', 4.5, 'Chapainawabganj Store', 'Approved', 'In Inventory'),
('HB105', 'C105', '2026-06-10', 5.5, 'Jashore Warehouse', 'Approved', 'In Inventory'),
('HB106', 'C106', '2026-04-20', 3.8, 'Barishal Depot', 'Approved', 'In Inventory'),
('HB107', 'C107', '2026-11-25', 9.0, 'Cumilla Depot', 'Rejected', 'Rejected'),
('HB108', 'C108', '2026-05-02', 12.5, 'Noakhali Depot', 'Approved', 'In Inventory'),
('HB109', 'C109', '2026-03-06', 10.0, 'Rangpur Warehouse', 'Approved', 'In Inventory'),
('HB110', 'C110', '2026-11-20', 5.2, 'Kushtia Warehouse', 'Approved', 'In Inventory'),
('HB111', 'C107', '2026-12-06', 8.4, 'Cumilla Depot', 'Approved', 'In Inventory'),
('HB112', 'C104', '2026-12-18', 3.6, 'Chapainawabganj Store', 'Pending', 'Awaiting QC'),
('HB113', 'C101', '2026-08-12', 9.0, 'Bogura Warehouse', 'Pending', 'Awaiting QC');

INSERT IGNORE INTO quality_checks (id, batch_id, inspector, inspection_date, grade, moisture, result) VALUES
('QC101', 'HB101', 'Dr. Mizanur Rahman', '2026-08-07', 'A', 12.8, 'Approved'),
('QC102', 'HB102', 'Eng. Taslima Akter', '2026-03-20', 'A', 11.5, 'Approved'),
('QC103', 'HB103', 'Dr. Kamal Pasha', '2026-07-14', 'B+', 13.6, 'Approved'),
('QC104', 'HB104', 'Dr. Mizanur Rahman', '2026-10-09', 'A+', 74.0, 'Approved'),
('QC105', 'HB105', 'Eng. Taslima Akter', '2026-06-12', 'A', 7.4, 'Approved'),
('QC106', 'HB106', 'Dr. Kamal Pasha', '2026-04-22', 'B', 12.1, 'Approved'),
('QC107', 'HB107', 'Dr. Mizanur Rahman', '2026-11-26', 'C', 93.5, 'Rejected'),
('QC108', 'HB108', 'Eng. Taslima Akter', '2026-05-04', 'A', 11.0, 'Approved'),
('QC109', 'HB109', 'Dr. Kamal Pasha', '2026-03-08', 'B+', 68.0, 'Approved'),
('QC110', 'HB110', 'Dr. Mizanur Rahman', '2026-11-22', 'A', 10.9, 'Approved'),
('QC111', 'HB111', 'Eng. Taslima Akter', '2026-12-07', 'A', 91.0, 'Approved');

INSERT IGNORE INTO cold_stores (id, name, location, capacity_ton, min_temp_c, max_temp_c, manager, status) VALUES
('CS104', 'Pabna Onion Store', 'Ishwardi, Pabna', 250, 0, 5, 'Rafiqul Bari', 'operational'),
('CS105', 'Chapainawabganj Mango Cold House', 'Sadar, Chapainawabganj', 180, 7, 13, 'Shamima Nasrin', 'operational'),
('CS106', 'Rangpur Potato Cold Storage', 'Mahiganj, Rangpur', 800, 2, 5, 'Golam Mostafa', 'operational'),
('CS107', 'Cumilla Vegetable Cold Store', 'Padua Bazar, Cumilla', 220, 1, 6, 'Tanvir Ahmed', 'operational'),
('CS108', 'Khulna Fish and Produce Hub', 'Rupsha, Khulna', 350, -2, 4, 'Sabina Yasmin', 'operational'),
('CS109', 'Sylhet Citrus Cold Room', 'South Surma, Sylhet', 120, 4, 9, 'Imran Chowdhury', 'operational'),
('CS110', 'Mymensingh Dairy Chill Centre', 'Trishal, Mymensingh', 90, 1, 4, 'Farzana Haque', 'operational'),
('CS111', 'Munshiganj Potato Himagar', 'Tongibari, Munshiganj', 950, 2, 5, 'Kamrul Islam', 'operational'),
('CS112', 'Jashore Flower and Veg Store', 'Gadkhali, Jashore', 140, 2, 7, 'Bilkis Ara', 'operational'),
('CS113', 'Barishal River Cold Store', 'Rupatali, Barishal', 160, 1, 6, 'Mahbub Alam', 'operational'),
('CS114', 'Dinajpur Litchi Cold House', 'Sadar, Dinajpur', 130, 3, 8, 'Nasir Uddin', 'maintenance'),
('CS115', 'Tangail Dairy Cold Hub', 'Elenga, Tangail', 110, 1, 5, 'Jesmin Akter', 'operational');

INSERT IGNORE INTO cold_readings (id, cold_store_id, recorded_at, temperature_c) VALUES
(1001, 'CS001', '2026-12-24 06:00:00', 4.0),
(1002, 'CS001', '2026-12-24 12:00:00', 3.7),
(1003, 'CS001', '2026-12-24 18:00:00', 4.4),
(1004, 'CS001', '2026-12-25 00:00:00', 3.6),
(1005, 'CS001', '2026-12-25 06:00:00', 4.3),
(1006, 'CS001', '2026-12-25 12:00:00', 4.0),
(1007, 'CS001', '2026-12-25 18:00:00', 3.6),
(1008, 'CS001', '2026-12-26 00:00:00', 4.2),
(1009, 'CS001', '2026-12-26 06:00:00', 3.6),
(1010, 'CS001', '2026-12-26 12:00:00', 4.1),
(1011, 'CS002', '2026-12-24 06:00:00', 5.3),
(1012, 'CS002', '2026-12-24 12:00:00', 5.3),
(1013, 'CS002', '2026-12-24 18:00:00', 5.8),
(1014, 'CS002', '2026-12-25 00:00:00', 6.4),
(1015, 'CS002', '2026-12-25 06:00:00', 5.4),
(1016, 'CS002', '2026-12-25 12:00:00', 5.5),
(1017, 'CS002', '2026-12-25 18:00:00', 6.1),
(1018, 'CS002', '2026-12-26 00:00:00', 6.5),
(1019, 'CS002', '2026-12-26 06:00:00', 6.0),
(1020, 'CS002', '2026-12-26 12:00:00', 5.8),
(1021, 'CS003', '2026-12-24 06:00:00', 3.4),
(1022, 'CS003', '2026-12-24 12:00:00', 2.1),
(1023, 'CS003', '2026-12-24 18:00:00', 3.2),
(1024, 'CS003', '2026-12-25 00:00:00', 2.4),
(1025, 'CS003', '2026-12-25 06:00:00', 2.2),
(1026, 'CS003', '2026-12-25 12:00:00', 2.2),
(1027, 'CS003', '2026-12-25 18:00:00', 2.4),
(1028, 'CS003', '2026-12-26 00:00:00', 3.1),
(1029, 'CS003', '2026-12-26 06:00:00', 2.3),
(1030, 'CS003', '2026-12-26 12:00:00', 2.8),
(1031, 'CS104', '2026-12-25 00:00:00', 2.6),
(1032, 'CS104', '2026-12-25 06:00:00', 2.2),
(1033, 'CS104', '2026-12-25 12:00:00', 2.5),
(1034, 'CS104', '2026-12-25 18:00:00', 1.8),
(1035, 'CS104', '2026-12-26 00:00:00', 1.8),
(1036, 'CS104', '2026-12-26 06:00:00', 2.0),
(1037, 'CS104', '2026-12-26 12:00:00', 2.7),
(1038, 'CS104', '2026-12-26 18:00:00', 2.3),
(1039, 'CS104', '2026-12-27 00:00:00', 2.1),
(1040, 'CS104', '2026-12-27 06:00:00', 2.5),
(1041, 'CS105', '2026-12-25 00:00:00', 9.5),
(1042, 'CS105', '2026-12-25 06:00:00', 9.3),
(1043, 'CS105', '2026-12-25 12:00:00', 10.0),
(1044, 'CS105', '2026-12-25 18:00:00', 9.9),
(1045, 'CS105', '2026-12-26 00:00:00', 9.2),
(1046, 'CS105', '2026-12-26 06:00:00', 9.7),
(1047, 'CS105', '2026-12-26 12:00:00', 9.6),
(1048, 'CS105', '2026-12-26 18:00:00', 10.1),
(1049, 'CS105', '2026-12-27 00:00:00', 9.9),
(1050, 'CS105', '2026-12-27 06:00:00', 9.3),
(1051, 'CS106', '2026-12-25 00:00:00', 4.3),
(1052, 'CS106', '2026-12-25 06:00:00', 3.1),
(1053, 'CS106', '2026-12-25 12:00:00', 3.5),
(1054, 'CS106', '2026-12-25 18:00:00', 4.0),
(1055, 'CS106', '2026-12-26 00:00:00', 3.1),
(1056, 'CS106', '2026-12-26 06:00:00', 3.6),
(1057, 'CS106', '2026-12-26 12:00:00', 3.0),
(1058, 'CS106', '2026-12-26 18:00:00', 3.8),
(1059, 'CS106', '2026-12-27 00:00:00', 4.0),
(1060, 'CS106', '2026-12-27 06:00:00', 3.7),
(1061, 'CS107', '2026-12-25 00:00:00', 4.0),
(1062, 'CS107', '2026-12-25 06:00:00', 3.2),
(1063, 'CS107', '2026-12-25 12:00:00', 3.8),
(1064, 'CS107', '2026-12-25 18:00:00', 3.6),
(1065, 'CS107', '2026-12-26 00:00:00', 3.6),
(1066, 'CS107', '2026-12-26 06:00:00', 3.4),
(1067, 'CS107', '2026-12-26 12:00:00', 4.0),
(1068, 'CS107', '2026-12-26 18:00:00', 4.1),
(1069, 'CS107', '2026-12-27 00:00:00', 3.5),
(1070, 'CS107', '2026-12-27 06:00:00', 3.7),
(1071, 'CS108', '2026-12-25 00:00:00', 0.6),
(1072, 'CS108', '2026-12-25 06:00:00', 1.5),
(1073, 'CS108', '2026-12-25 12:00:00', 1.4),
(1074, 'CS108', '2026-12-25 18:00:00', 1.9),
(1075, 'CS108', '2026-12-26 00:00:00', 1.7),
(1076, 'CS108', '2026-12-26 06:00:00', 0.9),
(1077, 'CS108', '2026-12-26 12:00:00', 1.0),
(1078, 'CS108', '2026-12-26 18:00:00', 1.4),
(1079, 'CS108', '2026-12-27 00:00:00', 0.5),
(1080, 'CS108', '2026-12-27 06:00:00', 1.1),
(1081, 'CS109', '2026-12-25 00:00:00', 5.9),
(1082, 'CS109', '2026-12-25 06:00:00', 5.9),
(1083, 'CS109', '2026-12-25 12:00:00', 5.8),
(1084, 'CS109', '2026-12-25 18:00:00', 6.8),
(1085, 'CS109', '2026-12-26 00:00:00', 5.9),
(1086, 'CS109', '2026-12-26 06:00:00', 6.0),
(1087, 'CS109', '2026-12-26 12:00:00', 6.2),
(1088, 'CS109', '2026-12-26 18:00:00', 6.9),
(1089, 'CS109', '2026-12-27 00:00:00', 9.8),
(1090, 'CS109', '2026-12-27 06:00:00', 10.4),
(1091, 'CS110', '2026-12-25 00:00:00', 2.7),
(1092, 'CS110', '2026-12-25 06:00:00', 3.1),
(1093, 'CS110', '2026-12-25 12:00:00', 3.0),
(1094, 'CS110', '2026-12-25 18:00:00', 3.1),
(1095, 'CS110', '2026-12-26 00:00:00', 2.3),
(1096, 'CS110', '2026-12-26 06:00:00', 2.5),
(1097, 'CS110', '2026-12-26 12:00:00', 2.4),
(1098, 'CS110', '2026-12-26 18:00:00', 3.1),
(1099, 'CS110', '2026-12-27 00:00:00', 3.2),
(1100, 'CS110', '2026-12-27 06:00:00', 2.1),
(1101, 'CS111', '2026-12-25 00:00:00', 2.9),
(1102, 'CS111', '2026-12-25 06:00:00', 3.0),
(1103, 'CS111', '2026-12-25 12:00:00', 3.0),
(1104, 'CS111', '2026-12-25 18:00:00', 3.4),
(1105, 'CS111', '2026-12-26 00:00:00', 3.5),
(1106, 'CS111', '2026-12-26 06:00:00', 3.1),
(1107, 'CS111', '2026-12-26 12:00:00', 2.7),
(1108, 'CS111', '2026-12-26 18:00:00', 3.3),
(1109, 'CS111', '2026-12-27 00:00:00', 3.2),
(1110, 'CS111', '2026-12-27 06:00:00', 3.5),
(1111, 'CS112', '2026-12-25 00:00:00', 5.1),
(1112, 'CS112', '2026-12-25 06:00:00', 4.8),
(1113, 'CS112', '2026-12-25 12:00:00', 4.5),
(1114, 'CS112', '2026-12-25 18:00:00', 4.7),
(1115, 'CS112', '2026-12-26 00:00:00', 4.7),
(1116, 'CS112', '2026-12-26 06:00:00', 3.9),
(1117, 'CS112', '2026-12-26 12:00:00', 5.1),
(1118, 'CS112', '2026-12-26 18:00:00', 4.9),
(1119, 'CS112', '2026-12-27 00:00:00', 5.0),
(1120, 'CS112', '2026-12-27 06:00:00', 4.9),
(1121, 'CS113', '2026-12-25 00:00:00', 3.6),
(1122, 'CS113', '2026-12-25 06:00:00', 3.7),
(1123, 'CS113', '2026-12-25 12:00:00', 3.2),
(1124, 'CS113', '2026-12-25 18:00:00', 4.0),
(1125, 'CS113', '2026-12-26 00:00:00', 3.2),
(1126, 'CS113', '2026-12-26 06:00:00', 3.2),
(1127, 'CS113', '2026-12-26 12:00:00', 3.4),
(1128, 'CS113', '2026-12-26 18:00:00', 3.3),
(1129, 'CS113', '2026-12-27 00:00:00', 3.6),
(1130, 'CS113', '2026-12-27 06:00:00', 3.2),
(1131, 'CS114', '2026-12-25 00:00:00', 4.5),
(1132, 'CS114', '2026-12-25 06:00:00', 4.7),
(1133, 'CS114', '2026-12-25 12:00:00', 4.6),
(1134, 'CS114', '2026-12-25 18:00:00', 5.0),
(1135, 'CS114', '2026-12-26 00:00:00', 4.5),
(1136, 'CS114', '2026-12-26 06:00:00', 5.7),
(1137, 'CS114', '2026-12-26 12:00:00', 5.4),
(1138, 'CS114', '2026-12-26 18:00:00', 4.7),
(1139, 'CS114', '2026-12-27 00:00:00', 4.9),
(1140, 'CS114', '2026-12-27 06:00:00', 5.0),
(1141, 'CS115', '2026-12-25 00:00:00', 2.8),
(1142, 'CS115', '2026-12-25 06:00:00', 2.5),
(1143, 'CS115', '2026-12-25 12:00:00', 3.5),
(1144, 'CS115', '2026-12-25 18:00:00', 3.7),
(1145, 'CS115', '2026-12-26 00:00:00', 3.0),
(1146, 'CS115', '2026-12-26 06:00:00', 3.0),
(1147, 'CS115', '2026-12-26 12:00:00', 2.4),
(1148, 'CS115', '2026-12-26 18:00:00', 2.4),
(1149, 'CS115', '2026-12-27 00:00:00', 2.8),
(1150, 'CS115', '2026-12-27 06:00:00', 2.7);

INSERT IGNORE INTO inventory (id, batch_id, total, available, reserved, location, cold_store_id, status, threshold) VALUES
('INV101', 'HB101', 9.0, 5.0, 4.0, 'Bogura Warehouse', NULL, 'Partially Reserved', 2.0),
('INV102', 'HB102', 10.5, 7.5, 3.0, 'Pabna Warehouse', 'CS104', 'Partially Reserved', 2.0),
('INV103', 'HB103', 10.0, 10.0, 0, 'Dinajpur Depot', NULL, 'Available', 2.0),
('INV104', 'HB104', 2.5, 2.5, 0, 'Chapainawabganj Store', 'CS105', 'Available', 2.0),
('INV105', 'HB105', 2.5, 2.5, 0, 'Jashore Warehouse', NULL, 'Available', 2.0),
('INV106', 'HB106', 2.0, 2.0, 0, 'Barishal Depot', NULL, 'Available', 2.0),
('INV107', 'HB108', 6.5, 4.0, 2.5, 'Noakhali Depot', NULL, 'Partially Reserved', 2.0),
('INV108', 'HB109', 6.0, 6.0, 0, 'Rangpur Warehouse', 'CS106', 'Available', 2.0),
('INV109', 'HB110', 5.2, 2.7, 2.5, 'Kushtia Warehouse', NULL, 'Partially Reserved', 2.0),
('INV110', 'HB111', 8.4, 5.4, 3.0, 'Cumilla Depot', 'CS107', 'Partially Reserved', 2.0);

INSERT IGNORE INTO market_orders (id, inventory_id, buyer, district_id, quantity, amount, order_date, delivery_date, payment, status) VALUES
('ORD101', 'INV101', 'Karwan Bazar Traders', 14, 6.0, 264000, '2026-08-12', '2026-08-16', 'Paid', 'Delivered'),
('ORD102', 'INV102', 'Khatunganj Wholesale', 10, 7.5, 412500, '2026-04-02', '2026-04-07', 'Paid', 'Delivered'),
('ORD103', 'INV103', 'Aftab Feed Mills', 19, 12.0, 384000, '2026-07-20', '2026-07-24', 'Paid', 'Delivered'),
('ORD104', 'INV103', 'Kazi Poultry Feed', 50, 8.0, 256000, '2026-08-03', '2026-08-08', 'Paid', 'Delivered'),
('ORD105', 'INV104', 'Dhaka Fresh Market', 14, 2.0, 260000, '2026-10-12', '2026-10-14', 'Paid', 'Delivered'),
('ORD106', 'INV105', 'Jashore Oil Mills', 23, 3.0, 540000, '2026-06-18', '2026-06-21', 'Paid', 'Delivered'),
('ORD107', 'INV106', 'Barishal Grocers', 4, 1.8, 216000, '2026-05-01', '2026-05-04', 'Paid', 'Delivered'),
('ORD108', 'INV107', 'Noakhali Soy Foods', 48, 6.0, 402000, '2026-05-15', '2026-05-19', 'Partial', 'Delivered'),
('ORD109', 'INV108', 'Rangpur Bazar Samity', 56, 4.0, 112000, '2026-03-15', '2026-03-18', 'Paid', 'Delivered'),
('ORD110', 'INV109', 'Kushtia Dal Mill', 31, 2.5, 325000, '2026-12-20', '2026-12-29', 'Partial', 'In Transit'),
('ORD111', 'INV110', 'Cumilla Kitchen Market', 13, 3.0, 105000, '2026-12-22', '2026-12-28', 'Unpaid', 'In Transit'),
('ORD112', 'INV101', 'Sylhet Agri Hub', 62, 4.0, 178000, '2026-12-21', '2026-12-30', 'Paid', 'In Transit'),
('ORD113', 'INV102', 'Meghna Food Ltd', 43, 3.0, 168000, '2026-12-23', '2027-01-04', 'Unpaid', 'Processing'),
('ORD114', 'INV107', 'BD Export Corp', 10, 2.5, 172500, '2026-12-24', '2027-01-06', 'Unpaid', 'Pending'),
('ORD115', 'INV105', 'Rahman Traders', 14, 1.0, 181000, '2026-07-02', '2026-07-06', 'Unpaid', 'Cancelled');

INSERT IGNORE INTO vehicles (id, registration, type, capacity, driver, phone, status) VALUES
('VEH101', 'DHA-TA-4101', 'Refrigerated Truck', 12.0, 'Sohel Rana', '01733-510101', 'In Transit'),
('VEH102', 'CUM-NA-4102', 'Cargo Van', 5.0, 'Mizan Sarkar', '01834-510102', 'In Transit'),
('VEH103', 'BOG-TA-4103', 'Flatbed Truck', 14.0, 'Alamgir Kabir', '01935-510103', 'In Transit'),
('VEH104', 'RAJ-TA-4104', 'Cargo Van', 6.0, 'Jahangir Alam', '01636-510104', 'Available'),
('VEH105', 'CTG-TA-4105', 'Refrigerated Truck', 10.0, 'Liton Das', '01537-510105', 'Available'),
('VEH106', 'DIN-TA-4106', 'Flatbed Truck', 16.0, 'Babul Miah', '01738-510106', 'Available'),
('VEH107', 'JAS-NA-4107', 'Pickup Truck', 3.0, 'Rubel Hossain', '01839-510107', 'Available'),
('VEH108', 'BAR-NA-4108', 'Pickup Truck', 2.5, 'Shahidul Islam', '01940-510108', 'Available'),
('VEH109', 'NOA-TA-4109', 'Cargo Van', 7.0, 'Kamal Uddin', '01641-510109', 'Active'),
('VEH110', 'RAN-TA-4110', 'Flatbed Truck', 13.0, 'Tofazzal Hossain', '01542-510110', 'Maintenance'),
('VEH111', 'SYL-TA-4111', 'Refrigerated Truck', 8.0, 'Faisal Ahmed', '01743-510111', 'Available'),
('VEH112', 'KHU-NA-4112', 'Pickup Truck', 2.0, 'Unassigned', NULL, 'Available');

INSERT IGNORE INTO deliveries (id, order_id, vehicle_id, delivery_date, status) VALUES
('DEL101', 'ORD101', 'VEH103', '2026-08-16', 'Delivered'),
('DEL102', 'ORD102', 'VEH105', '2026-04-07', 'Delivered'),
('DEL103', 'ORD103', 'VEH106', '2026-07-24', 'Delivered'),
('DEL104', 'ORD104', 'VEH106', '2026-08-08', 'Delivered'),
('DEL105', 'ORD105', 'VEH104', '2026-10-14', 'Delivered'),
('DEL106', 'ORD106', 'VEH107', '2026-06-21', 'Delivered'),
('DEL107', 'ORD107', 'VEH108', '2026-05-04', 'Delivered'),
('DEL108', 'ORD108', 'VEH109', '2026-05-19', 'Delivered'),
('DEL109', 'ORD109', 'VEH110', '2026-03-18', 'Delivered'),
('DEL110', 'ORD110', 'VEH101', '2026-12-29', 'In Transit'),
('DEL111', 'ORD111', 'VEH102', '2026-12-28', 'In Transit'),
('DEL112', 'ORD112', 'VEH103', '2026-12-30', 'In Transit');

INSERT IGNORE INTO retail_products (name, crop_id) VALUES
('Miniket Rice (10kg pack)', 'C101'),
('Onion (1kg net)', 'C102'),
('Maize Flour (1kg)', 'C103'),
('Green Chilli (250g pack)', 'C104'),
('Sesame Seed (500g pack)', 'C105'),
('Mung Dal (1kg pack)', 'C106'),
('Cauliflower (piece)', 'C107'),
('Soybean (1kg pack)', 'C108'),
('Sweet Potato (1kg net)', 'C109'),
('Mashkalai Dal (1kg pack)', 'C110'),
('Onion (1kg net)', 'C102'),
('Mustard Oil Seed (1kg)', 'C002');

INSERT IGNORE INTO super_shop_orders (id, shop, retail_product_id, quantity, unit, order_date, delivery_date, status) VALUES
('SS101', 'Shwapno Superstore', (SELECT id FROM retail_products WHERE name = 'Miniket Rice (10kg pack)' AND crop_id = 'C101'), 420, 'packs', '2026-08-15', '2026-08-20', 'Delivered'),
('SS102', 'Agora Retail', (SELECT id FROM retail_products WHERE name = 'Onion (1kg net)' AND crop_id = 'C102'), 900, 'packs', '2026-04-05', '2026-04-08', 'Delivered'),
('SS103', 'Meena Bazar', (SELECT id FROM retail_products WHERE name = 'Maize Flour (1kg)' AND crop_id = 'C103'), 350, 'packs', '2026-07-25', '2026-07-30', 'Delivered'),
('SS104', 'Unimart', (SELECT id FROM retail_products WHERE name = 'Green Chilli (250g pack)' AND crop_id = 'C104'), 1200, 'packs', '2026-10-11', '2026-10-13', 'Delivered'),
('SS105', 'Prince Bazar', (SELECT id FROM retail_products WHERE name = 'Sesame Seed (500g pack)' AND crop_id = 'C105'), 260, 'packs', '2026-06-20', '2026-06-25', 'Delivered'),
('SS106', 'Daily Shopping', (SELECT id FROM retail_products WHERE name = 'Mung Dal (1kg pack)' AND crop_id = 'C106'), 480, 'packs', '2026-05-06', '2026-05-10', 'Delivered'),
('SS107', 'Shwapno Superstore', (SELECT id FROM retail_products WHERE name = 'Cauliflower (piece)' AND crop_id = 'C107'), 650, 'packs', '2026-12-10', '2026-12-12', 'Delivered'),
('SS108', 'Agora Retail', (SELECT id FROM retail_products WHERE name = 'Soybean (1kg pack)' AND crop_id = 'C108'), 310, 'packs', '2026-05-20', '2026-05-26', 'Delivered'),
('SS109', 'Meena Bazar', (SELECT id FROM retail_products WHERE name = 'Sweet Potato (1kg net)' AND crop_id = 'C109'), 540, 'packs', '2026-03-16', '2026-03-19', 'Delivered'),
('SS110', 'Unimart', (SELECT id FROM retail_products WHERE name = 'Mashkalai Dal (1kg pack)' AND crop_id = 'C110'), 380, 'packs', '2026-12-19', '2026-12-30', 'Processing'),
('SS111', 'Prince Bazar', (SELECT id FROM retail_products WHERE name = 'Onion (1kg net)' AND crop_id = 'C102'), 700, 'packs', '2026-12-22', '2027-01-03', 'Pending'),
('SS112', 'Daily Shopping', (SELECT id FROM retail_products WHERE name = 'Mustard Oil Seed (1kg)' AND crop_id = 'C002'), 220, 'packs', '2026-02-10', '2026-02-14', 'Cancelled');

INSERT IGNORE INTO demand_forecasts (id, crop_id, current_demand, predicted_demand, confidence, region) VALUES
('DF101', 'C101', 760, 810, 84, 'Rajshahi / Rangpur'),
('DF102', 'C102', 2100, 2450, 88, 'National'),
('DF103', 'C103', 1450, 1620, 83, 'Gazipur / Dhaka'),
('DF104', 'C104', 320, 365, 76, 'Dhaka'),
('DF105', 'C105', 190, 205, 80, 'Jashore / Khulna'),
('DF106', 'C106', 240, 275, 79, 'Barishal'),
('DF107', 'C107', 880, 940, 74, 'Cumilla / Dhaka'),
('DF108', 'C108', 560, 640, 82, 'Chattogram'),
('DF109', 'C109', 410, 395, 71, 'Rangpur'),
('DF110', 'C110', 290, 330, 77, 'Khulna');

INSERT IGNORE INTO equipment_bookings (id, equipment, purpose, farmer_id, start_date, end_date, status) VALUES
('EB101', 'Combine Harvester', 'Harvesting', 'F101', '2026-08-03', '2026-08-06', 'Returned'),
('EB102', 'Sprayer Machine', 'Pest Control', 'F102', '2026-01-12', '2026-01-13', 'Returned'),
('EB103', 'Combine Harvester', 'Harvesting', 'F103', '2026-07-10', '2026-07-13', 'Returned'),
('EB104', 'Drip Irrigation Set', 'Irrigation', 'F104', '2026-07-01', '2026-09-30', 'Returned'),
('EB105', 'Tractor (MF 240)', 'Tillage', 'F105', '2026-02-24', '2026-02-26', 'Returned'),
('EB106', 'Sprayer Machine', 'Pest Control', 'F106', '2026-02-20', '2026-02-21', 'Returned'),
('EB107', 'Tractor (MF 240)', 'Tillage', 'F107', '2026-08-30', '2026-09-01', 'Returned'),
('EB108', 'Tractor (MF 240)', 'Tillage', 'F108', '2026-01-05', '2026-01-07', 'Returned'),
('EB109', 'Drip Irrigation Set', 'Irrigation', 'F110', '2026-12-15', '2027-02-15', 'Active'),
('EB110', 'Sprayer Machine', 'Pest Control', 'F101', '2026-12-26', '2026-12-29', 'Active'),
('EB111', 'Tractor (MF 240)', 'Tillage', 'F103', '2027-01-04', '2027-01-06', 'Pending'),
('EB112', 'Combine Harvester', 'Harvesting', 'F105', '2026-06-08', '2026-06-09', 'Cancelled');

INSERT IGNORE INTO consultations (id, farmer_id, expert, topic, consultation_date, status) VALUES
('CON101', 'F101', 'Dr. Farid Ahmed', 'Aus Rice Weed Control', '2026-05-14', 'Completed'),
('CON102', 'F102', 'Agr. Nasima Khanom', 'Onion Purple Blotch Treatment', '2026-01-22', 'Completed'),
('CON103', 'F103', 'Dr. Kamal Hasan', 'Fall Armyworm in Maize', '2026-04-18', 'Completed'),
('CON104', 'F104', 'Dr. Farid Ahmed', 'Chilli Leaf Curl Virus', '2026-08-09', 'Completed'),
('CON105', 'F105', 'Agr. Nasima Khanom', 'Sesame Drainage Plan', '2026-04-02', 'Completed'),
('CON106', 'F106', 'Dr. Kamal Hasan', 'Mung Bean Seed Selection', '2026-01-11', 'Completed'),
('CON107', 'F107', 'Dr. Farid Ahmed', 'Cauliflower Black Rot', '2026-10-15', 'Completed'),
('CON108', 'F108', 'Agr. Nasima Khanom', 'Soybean in Saline Soil', '2026-02-05', 'Completed'),
('CON109', 'F110', 'Dr. Kamal Hasan', 'Black Gram Storage Pests', '2026-12-30', 'Scheduled'),
('CON110', 'F103', 'Dr. Farid Ahmed', 'Boro Seedbed Preparation', '2027-01-08', 'Scheduled');

INSERT IGNORE INTO iot_devices (id, vehicle_id, active, speed, temperature, humidity, engine, latitude, longitude, delivery_id, last_update) VALUES
('IOT101', 'VEH101', 1, 48, 4.2, 60, 'On', 23.95, 89.42, 'DEL110', '2026-12-27 09:00:00'),
('IOT102', 'VEH102', 1, 55, 21.5, 61, 'On', 23.49, 91.02, 'DEL111', '2026-12-27 09:05:00'),
('IOT103', 'VEH103', 1, 62, 24.8, 62, 'On', 24.31, 90.65, 'DEL112', '2026-12-27 10:10:00'),
('IOT104', 'VEH104', 0, 0, 22.1, 63, 'Off', 24.37, 88.61, NULL, '2026-12-27 10:15:00'),
('IOT105', 'VEH105', 0, 0, 22.8, 64, 'Off', 22.34, 91.8, NULL, '2026-12-27 11:20:00'),
('IOT106', 'VEH106', 0, 0, 23.5, 65, 'Off', 25.62, 88.65, NULL, '2026-12-27 11:25:00'),
('IOT107', 'VEH107', 0, 0, 24.2, 66, 'Off', 23.17, 89.2, NULL, '2026-12-27 12:30:00'),
('IOT108', 'VEH108', 0, 0, 24.9, 67, 'Off', 22.71, 90.36, NULL, '2026-12-27 12:35:00'),
('IOT109', 'VEH109', 0, 0, 25.6, 68, 'Off', 22.88, 91.09, NULL, '2026-12-27 13:40:00'),
('IOT110', 'VEH110', 0, 0, 26.3, 69, 'Off', 25.74, 89.26, NULL, '2026-12-27 13:45:00'),
('IOT111', 'VEH111', 0, 0, 27.0, 70, 'Off', 24.89, 91.86, NULL, '2026-12-27 14:50:00');

INSERT IGNORE INTO iot_event_logs (id, device_id, event_time, event_type, message, level) VALUES
(1001, 'IOT101', '2026-12-27 09:00:00', 'Speed', 'Vehicle travelling at 48 km/h.', 'success'),
(1002, 'IOT101', '2026-12-27 06:00:00', 'Departure', 'Vehicle left the warehouse for DEL110.', 'info'),
(1003, 'IOT102', '2026-12-27 09:05:00', 'Speed', 'Vehicle travelling at 55 km/h.', 'success'),
(1004, 'IOT102', '2026-12-27 06:10:00', 'Departure', 'Vehicle left the warehouse for DEL111.', 'info'),
(1005, 'IOT103', '2026-12-27 10:10:00', 'Speed', 'Vehicle travelling at 62 km/h.', 'success'),
(1006, 'IOT103', '2026-12-27 06:20:00', 'Departure', 'Vehicle left the warehouse for DEL112.', 'info'),
(1007, 'IOT104', '2026-12-27 10:15:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1008, 'IOT105', '2026-12-27 11:20:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1009, 'IOT106', '2026-12-27 11:25:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1010, 'IOT107', '2026-12-27 12:30:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1011, 'IOT108', '2026-12-27 12:35:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1012, 'IOT109', '2026-12-27 13:40:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success'),
(1013, 'IOT110', '2026-12-27 13:45:00', 'Maintenance', 'Vehicle is in the workshop.', 'warning'),
(1014, 'IOT111', '2026-12-27 14:50:00', 'Vehicle Ready', 'Vehicle is parked and ready.', 'success');

INSERT IGNORE INTO notifications (id, title, message, type, is_read, link, created_at) VALUES
('NOT101', 'Batch Waiting for Quality Check', 'HB112 Green Chilli (3.6 ton) is awaiting quality check.', 'harvest', 0, 'batch_details.php?id=HB112', '2026-12-18 10:15:00'),
('NOT102', 'Batch Rejected', 'HB107 Cauliflower was rejected with Grade C.', 'quality', 1, 'quality_checks.php?batch=HB107', '2026-11-26 15:40:00'),
('NOT103', 'Delivery In Transit', 'DEL110 for Kushtia Dal Mill has left the warehouse.', 'delivery', 0, 'delivery_details.php?id=DEL110', '2026-12-27 06:00:00'),
('NOT104', 'Delivery In Transit', 'DEL111 for Cumilla Kitchen Market has left the warehouse.', 'delivery', 0, 'delivery_details.php?id=DEL111', '2026-12-27 06:10:00'),
('NOT105', 'New Market Order', 'ORD113 from Meghna Food Ltd for 3 ton Onion.', 'order', 0, 'market_order_details.php?id=ORD113', '2026-12-23 11:20:00'),
('NOT106', 'New Market Order', 'ORD114 from BD Export Corp for 2.5 ton Soybean.', 'order', 0, 'market_order_details.php?id=ORD114', '2026-12-24 09:05:00'),
('NOT107', 'Consultation Scheduled', 'Dr. Kamal Hasan will advise Aminul Haque on 30 December.', 'consultation', 1, 'consultation_details.php?id=CON109', '2026-12-20 12:00:00'),
('NOT108', 'Equipment Booking', 'Sprayer Machine is booked for Abdul Mannan until 29 December.', 'equipment', 1, 'equipment_details.php?id=EB110', '2026-12-26 08:30:00');

INSERT IGNORE INTO price_trends (crop_id, price_date, price, unit) VALUES
('C002', '2026-06-01', 96.60, '৳/kg'),
('C002', '2026-07-01', 93.60, '৳/kg'),
('C002', '2026-08-01', 89.20, '৳/kg'),
('C002', '2026-09-01', 94.90, '৳/kg'),
('C002', '2026-10-01', 96.20, '৳/kg'),
('C002', '2026-11-01', 93.00, '৳/kg'),
('C002', '2026-12-01', 94.40, '৳/kg'),
('C101', '2026-06-01', 41.90, '৳/kg'),
('C101', '2026-07-01', 42.50, '৳/kg'),
('C101', '2026-08-01', 45.40, '৳/kg'),
('C101', '2026-09-01', 47.80, '৳/kg'),
('C101', '2026-10-01', 49.40, '৳/kg'),
('C101', '2026-11-01', 48.50, '৳/kg'),
('C101', '2026-12-01', 48.20, '৳/kg'),
('C102', '2026-06-01', 56.30, '৳/kg'),
('C102', '2026-07-01', 58.70, '৳/kg'),
('C102', '2026-08-01', 59.50, '৳/kg'),
('C102', '2026-09-01', 62.10, '৳/kg'),
('C102', '2026-10-01', 61.40, '৳/kg'),
('C102', '2026-11-01', 60.00, '৳/kg'),
('C102', '2026-12-01', 62.80, '৳/kg'),
('C103', '2026-06-01', 33.10, '৳/kg'),
('C103', '2026-07-01', 34.80, '৳/kg'),
('C103', '2026-08-01', 36.50, '৳/kg'),
('C103', '2026-09-01', 38.20, '৳/kg'),
('C103', '2026-10-01', 39.70, '৳/kg'),
('C103', '2026-11-01', 38.80, '৳/kg'),
('C103', '2026-12-01', 39.30, '৳/kg'),
('C104', '2026-06-01', 127.10, '৳/kg'),
('C104', '2026-07-01', 121.20, '৳/kg'),
('C104', '2026-08-01', 115.50, '৳/kg'),
('C104', '2026-09-01', 113.60, '৳/kg'),
('C104', '2026-10-01', 111.40, '৳/kg'),
('C104', '2026-11-01', 115.10, '৳/kg'),
('C104', '2026-12-01', 122.60, '৳/kg'),
('C105', '2026-06-01', 178.60, '৳/kg'),
('C105', '2026-07-01', 189.80, '৳/kg'),
('C105', '2026-08-01', 202.80, '৳/kg'),
('C105', '2026-09-01', 215.90, '৳/kg'),
('C105', '2026-10-01', 214.60, '৳/kg'),
('C105', '2026-11-01', 209.50, '৳/kg'),
('C105', '2026-12-01', 204.80, '৳/kg'),
('C106', '2026-06-01', 117.80, '৳/kg'),
('C106', '2026-07-01', 114.80, '৳/kg'),
('C106', '2026-08-01', 117.70, '৳/kg'),
('C106', '2026-09-01', 124.50, '৳/kg'),
('C106', '2026-10-01', 130.80, '৳/kg'),
('C106', '2026-11-01', 131.80, '৳/kg'),
('C106', '2026-12-01', 135.60, '৳/kg'),
('C108', '2026-06-01', 69.00, '৳/kg'),
('C108', '2026-07-01', 66.30, '৳/kg'),
('C108', '2026-08-01', 68.20, '৳/kg'),
('C108', '2026-09-01', 72.30, '৳/kg'),
('C108', '2026-10-01', 75.40, '৳/kg'),
('C108', '2026-11-01', 78.40, '৳/kg'),
('C108', '2026-12-01', 79.00, '৳/kg');

-- Sample buyers. '!' is not a password hash, so nobody can log in to these accounts.
INSERT IGNORE INTO users (full_name, email, phone, location, password, role) VALUES
('Tahmid Rahman', 'tahmid.buyer@example.com', '01750-620001', 'Dhaka', '!', 'User'),
('Nusrat Jahan', 'nusrat.buyer@example.com', '01751-620002', 'Dhaka', '!', 'User'),
('Arif Hossain', 'arif.buyer@example.com', '01752-620003', 'Chattogram', '!', 'User'),
('Sadia Islam', 'sadia.buyer@example.com', '01753-620004', 'Sylhet', '!', 'User'),
('Rakib Hasan', 'rakib.buyer@example.com', '01754-620005', 'Rajshahi', '!', 'User'),
('Maliha Chowdhury', 'maliha.buyer@example.com', '01755-620006', 'Dhaka', '!', 'User'),
('Sabbir Ahmed', 'sabbir.buyer@example.com', '01756-620007', 'Khulna', '!', 'User'),
('Tasnim Akter', 'tasnim.buyer@example.com', '01757-620008', 'Cumilla', '!', 'User'),
('Fahim Shahriar', 'fahim.buyer@example.com', '01758-620009', 'Gazipur', '!', 'User'),
('Rumana Afroz', 'rumana.buyer@example.com', '01759-620010', 'Barishal', '!', 'User'),
('Zahid Karim', 'zahid.buyer@example.com', '01760-620011', 'Bogura', '!', 'User'),
('Lamia Haque', 'lamia.buyer@example.com', '01761-620012', 'Dhaka', '!', 'User'),
('Shakil Mahmud', 'shakil.buyer@example.com', '01762-620013', 'Rangpur', '!', 'User'),
('Afsana Mim', 'afsana.buyer@example.com', '01763-620014', 'Mymensingh', '!', 'User'),
('Rezaul Karim', 'rezaul.buyer@example.com', '01764-620015', 'Narayanganj', '!', 'User');

INSERT IGNORE INTO product_orders (id, user_id, name, phone, district_id, address, total, status, created_at) VALUES
('PO101', (SELECT id FROM users WHERE email = 'tahmid.buyer@example.com'), 'Tahmid Rahman', '01750-620001', 14, 'House 12, Dhanmondi', 945, 'Delivered', '2026-12-08 09:15:00'),
('PO102', (SELECT id FROM users WHERE email = 'nusrat.buyer@example.com'), 'Nusrat Jahan', '01751-620002', 14, 'Road 5, Mirpur 10', 565, 'Delivered', '2026-12-09 10:15:00'),
('PO103', (SELECT id FROM users WHERE email = 'arif.buyer@example.com'), 'Arif Hossain', '01752-620003', 10, 'GEC Circle', 348, 'Delivered', '2026-12-10 11:15:00'),
('PO104', (SELECT id FROM users WHERE email = 'sadia.buyer@example.com'), 'Sadia Islam', '01753-620004', 62, 'Zindabazar', 1574, 'Delivered', '2026-12-11 12:15:00'),
('PO105', (SELECT id FROM users WHERE email = 'rakib.buyer@example.com'), 'Rakib Hasan', '01754-620005', 54, 'Shaheb Bazar', 3356, 'Delivered', '2026-12-12 13:15:00'),
('PO106', (SELECT id FROM users WHERE email = 'maliha.buyer@example.com'), 'Maliha Chowdhury', '01755-620006', 14, 'Sector 7, Uttara', 1120, 'Delivered', '2026-12-13 14:15:00'),
('PO107', (SELECT id FROM users WHERE email = 'sabbir.buyer@example.com'), 'Sabbir Ahmed', '01756-620007', 28, 'Sonadanga', 3254, 'Cancelled', '2026-12-14 15:15:00'),
('PO108', (SELECT id FROM users WHERE email = 'tasnim.buyer@example.com'), 'Tasnim Akter', '01757-620008', 13, 'Kandirpar', 735, 'Delivered', '2026-12-15 16:15:00'),
('PO109', (SELECT id FROM users WHERE email = 'fahim.buyer@example.com'), 'Fahim Shahriar', '01758-620009', 19, 'Board Bazar', 5535, 'Delivered', '2026-12-16 09:15:00'),
('PO110', (SELECT id FROM users WHERE email = 'rumana.buyer@example.com'), 'Rumana Afroz', '01759-620010', 4, 'Nathullabad', 2680, 'Delivered', '2026-12-17 10:15:00'),
('PO111', (SELECT id FROM users WHERE email = 'zahid.buyer@example.com'), 'Zahid Karim', '01760-620011', 6, 'Satmatha', 405, 'Delivered', '2026-12-18 11:15:00'),
('PO112', (SELECT id FROM users WHERE email = 'lamia.buyer@example.com'), 'Lamia Haque', '01761-620012', 14, 'Banani Road 11', 565, 'Confirmed', '2026-12-19 12:15:00'),
('PO113', (SELECT id FROM users WHERE email = 'shakil.buyer@example.com'), 'Shakil Mahmud', '01762-620013', 56, 'Jahaj Company More', 798, 'Confirmed', '2026-12-20 13:15:00'),
('PO114', (SELECT id FROM users WHERE email = 'afsana.buyer@example.com'), 'Afsana Mim', '01763-620014', 40, 'Ganginar Par', 1294, 'New', '2026-12-21 14:15:00'),
('PO115', (SELECT id FROM users WHERE email = 'rezaul.buyer@example.com'), 'Rezaul Karim', '01764-620015', 43, 'Chashara', 3356, 'New', '2026-12-22 15:15:00');

INSERT IGNORE INTO product_order_items (id, order_id, product_id, title, unit_type, unit_price, quantity) VALUES
(1001, 'PO101', 'PRD001', 'Rajshahi Thai Guava (Peyara)', 'kg', 90, 2),
(1002, 'PO101', 'PRD007', 'Munshiganj Diamond Potatoes', 'kg', 45, 5),
(1003, 'PO101', 'PRD016', 'Pabna Fresh Paneer', 'kg', 540, 1),
(1004, 'PO102', 'PRD005', 'Bogura Red Tomatoes', 'kg', 85, 5),
(1005, 'PO102', 'PRD011', 'Bogura Green Chillies', 'kg', 140, 1),
(1006, 'PO103', 'PRD009', 'Naogaon Miniket Parboiled Rice', 'kg', 78, 1),
(1007, 'PO103', 'PRD001', 'Rajshahi Thai Guava (Peyara)', 'kg', 90, 3),
(1008, 'PO104', 'PRD022', 'Kushtia Red Lentils (Moshur Dal)', 'kg', 148, 3),
(1009, 'PO104', 'PRD005', 'Bogura Red Tomatoes', 'kg', 85, 10),
(1010, 'PO104', 'PRD011', 'Bogura Green Chillies', 'kg', 140, 2),
(1011, 'PO105', 'PRD004', 'Tangail Cold-Pressed Mustard Oil', 'liter', 320, 10),
(1012, 'PO105', 'PRD009', 'Naogaon Miniket Parboiled Rice', 'kg', 78, 2),
(1013, 'PO106', 'PRD008', 'Sylhet Kamala Oranges', 'kg', 190, 2),
(1014, 'PO106', 'PRD022', 'Kushtia Red Lentils (Moshur Dal)', 'kg', 148, 5),
(1015, 'PO107', 'PRD016', 'Pabna Fresh Paneer', 'kg', 540, 5),
(1016, 'PO107', 'PRD004', 'Tangail Cold-Pressed Mustard Oil', 'liter', 320, 1),
(1017, 'PO107', 'PRD009', 'Naogaon Miniket Parboiled Rice', 'kg', 78, 3),
(1018, 'PO108', 'PRD002', 'Dinajpur Chinigura Aromatic Rice', 'kg', 165, 1),
(1019, 'PO108', 'PRD008', 'Sylhet Kamala Oranges', 'kg', 190, 3),
(1020, 'PO109', 'PRD007', 'Munshiganj Diamond Potatoes', 'kg', 45, 3),
(1021, 'PO109', 'PRD016', 'Pabna Fresh Paneer', 'kg', 540, 10),
(1022, 'PO110', 'PRD011', 'Bogura Green Chillies', 'kg', 140, 10),
(1023, 'PO110', 'PRD002', 'Dinajpur Chinigura Aromatic Rice', 'kg', 165, 2),
(1024, 'PO110', 'PRD008', 'Sylhet Kamala Oranges', 'kg', 190, 5),
(1025, 'PO111', 'PRD001', 'Rajshahi Thai Guava (Peyara)', 'kg', 90, 2),
(1026, 'PO111', 'PRD007', 'Munshiganj Diamond Potatoes', 'kg', 45, 5),
(1027, 'PO112', 'PRD005', 'Bogura Red Tomatoes', 'kg', 85, 5),
(1028, 'PO112', 'PRD011', 'Bogura Green Chillies', 'kg', 140, 1),
(1029, 'PO113', 'PRD009', 'Naogaon Miniket Parboiled Rice', 'kg', 78, 1),
(1030, 'PO113', 'PRD001', 'Rajshahi Thai Guava (Peyara)', 'kg', 90, 3),
(1031, 'PO113', 'PRD007', 'Munshiganj Diamond Potatoes', 'kg', 45, 10),
(1032, 'PO114', 'PRD022', 'Kushtia Red Lentils (Moshur Dal)', 'kg', 148, 3),
(1033, 'PO114', 'PRD005', 'Bogura Red Tomatoes', 'kg', 85, 10),
(1034, 'PO115', 'PRD004', 'Tangail Cold-Pressed Mustard Oil', 'liter', 320, 10),
(1035, 'PO115', 'PRD009', 'Naogaon Miniket Parboiled Rice', 'kg', 78, 2);

/* =========================================================
   LINK RECORDS TO THEIR DISTRICT
   Only fills empty links, so choices made in the app are kept.
========================================================= */

UPDATE farmers f
INNER JOIN districts d
    ON f.location COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', d.name, '%') OR f.location COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', d.old_name, '%')
SET f.district_id = d.id
WHERE f.district_id IS NULL;

UPDATE cold_stores c
INNER JOIN districts d
    ON c.location COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', d.name, '%') OR c.location COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', d.old_name, '%')
SET c.district_id = d.id
WHERE c.district_id IS NULL;

-- A product named after a place comes from that place...
UPDATE products p
INNER JOIN districts d
    ON p.title COLLATE utf8mb4_unicode_ci LIKE CONCAT(d.name, ' %') OR p.title COLLATE utf8mb4_unicode_ci LIKE CONCAT(d.old_name, ' %')
SET p.district_id = d.id
WHERE p.district_id IS NULL;

-- ...and any other product comes from its farmer's district.
UPDATE products p
INNER JOIN farmers f ON f.id = p.farmer_id
SET p.district_id = f.district_id
WHERE p.district_id IS NULL;

-- Where the sample buyers take delivery.
UPDATE market_orders o
INNER JOIN (
    SELECT 'Dhaka Fresh Market' AS buyer, 'Dhaka' AS district
    UNION ALL SELECT 'Rahman Traders', 'Dhaka'
    UNION ALL SELECT 'BD Export Corp', 'Chattogram'
    UNION ALL SELECT 'Sylhet Agri Hub', 'Sylhet'
    UNION ALL SELECT 'Meghna Food Ltd', 'Narayanganj'
) sample ON o.buyer COLLATE utf8mb4_unicode_ci = sample.buyer
INNER JOIN districts d ON d.name COLLATE utf8mb4_unicode_ci = sample.district
SET o.district_id = d.id
WHERE o.district_id IS NULL;


/* =========================================================
   CORRECT THE OLD SAMPLE STOCK
   Earlier versions shipped totals that ignored the delivered
   orders. Each line matches the exact old sample values, so stock
   you have changed yourself is never touched.
========================================================= */

UPDATE inventory SET total = 5.20, available = 3.70, reserved = 1.50, status = 'Partially Reserved'
WHERE id = 'INV001' AND batch_id = 'HB001' AND total = 7.20 AND available = 5.50 AND reserved = 1.70;
UPDATE inventory SET total = 0
WHERE id = 'INV003' AND batch_id = 'HB004' AND total = 14.50 AND available = 0 AND reserved = 0;
UPDATE inventory SET status = 'Partially Reserved'
WHERE id = 'INV004' AND batch_id = 'HB007' AND available = 2.50 AND reserved = 0.60 AND status = 'Available';
UPDATE inventory SET total = 6.50, available = 6.50
WHERE id = 'INV005' AND batch_id = 'HB008' AND total = 11.50 AND available = 11.50 AND reserved = 0;
UPDATE vehicles SET capacity = 5.00
WHERE id = 'VEH002' AND registration = 'CTG-BA-5678' AND capacity = 3.00;


/* =========================================================
   PART 3: VIEWS
========================================================= */

/* =========================================================
   VIEW: what each district supplies (used by the 3D map)
========================================================= */

CREATE OR REPLACE VIEW district_supply AS
SELECT
    d.id, d.name, d.name_bn, d.division, d.latitude, d.longitude,
    (SELECT COUNT(*) FROM farmers f
        WHERE f.district_id = d.id AND f.status = 'active') AS active_farmers,
    (SELECT COUNT(*) FROM products p
        WHERE p.district_id = d.id AND p.status IN ('active', 'low_stock')
          AND p.quantity_available > 0) AS products_on_sale,
    (SELECT COUNT(*) FROM cold_stores c WHERE c.district_id = d.id) AS cold_stores
FROM districts d;

/* =========================================================
   VIEW: farmers without private data (hides phone, email and NID,
   and leaves out inactive farmers)
========================================================= */

CREATE OR REPLACE VIEW farmer_directory AS
SELECT f.id, f.name, d.name AS district, d.division, f.land, f.joined,
       (SELECT COUNT(*) FROM crops c WHERE c.farmer_id = f.id) AS crops_grown
FROM farmers f
LEFT JOIN districts d ON d.id = f.district_id
WHERE f.status = 'active';


/* =========================================================
   VIEW: one line per market order, from the farm to the delivery
========================================================= */

CREATE OR REPLACE VIEW order_overview AS
SELECT mo.id AS order_id, mo.order_date, mo.buyer, d.name AS district,
       c.name AS crop, f.name AS farmer, mo.quantity, mo.amount,
       mo.payment, mo.status, v.registration AS vehicle, de.delivery_date
FROM market_orders mo
INNER JOIN inventory i ON i.id = mo.inventory_id
INNER JOIN harvest_batches hb ON hb.id = i.batch_id
INNER JOIN crops c ON c.id = hb.crop_id
INNER JOIN farmers f ON f.id = c.farmer_id
LEFT JOIN districts d ON d.id = mo.district_id
LEFT JOIN deliveries de ON de.order_id = mo.id
LEFT JOIN vehicles v ON v.id = de.vehicle_id;


/* =========================================================
   PART 4: TRIGGERS
   Two BEFORE triggers refuse bad data with SIGNAL.
   Three AFTER triggers update or log in another table.
========================================================= */

DELIMITER $$

-- 1. Refuses an order for more stock than is available.
CREATE TRIGGER trg_market_order_before_insert
BEFORE INSERT ON market_orders FOR EACH ROW
BEGIN
    DECLARE stock_left DECIMAL(10,2);
    SELECT available INTO stock_left FROM inventory WHERE id = NEW.inventory_id;
    IF NEW.status <> 'Cancelled' AND NEW.quantity > stock_left THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order quantity is more than the available stock.';
    END IF;
END$$

-- 2. Refuses a quality check dated before the harvest.
CREATE TRIGGER trg_quality_check_before_insert
BEFORE INSERT ON quality_checks FOR EACH ROW
BEGIN
    DECLARE harvested DATE;
    SELECT harvest_date INTO harvested FROM harvest_batches WHERE id = NEW.batch_id;
    IF NEW.inspection_date < harvested THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inspection date is earlier than the harvest date.';
    END IF;
END$$

-- 3. Copies the result of a quality check to its harvest batch.
CREATE TRIGGER trg_quality_check_after_insert
AFTER INSERT ON quality_checks FOR EACH ROW
BEGIN
    UPDATE harvest_batches
    SET qc_status = NEW.result,
        inventory_status = IF(NEW.result = 'Approved', 'In Inventory', 'Rejected')
    WHERE id = NEW.batch_id;
END$$

-- 4. Logs every status change of a market order.
CREATE TRIGGER trg_market_order_after_update
AFTER UPDATE ON market_orders FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO market_order_log (order_id, old_status, new_status, changed_by)
        VALUES (NEW.id, OLD.status, NEW.status, USER());
    END IF;
END$$

-- 5. Adds a notification when a cold store is outside its temperature range.
--    One unread notification per store is enough.
CREATE TRIGGER trg_cold_reading_after_insert
AFTER INSERT ON cold_readings FOR EACH ROW
BEGIN
    DECLARE store_name VARCHAR(120);
    DECLARE lowest, highest DECIMAL(4,1);
    DECLARE page VARCHAR(255);
    SET page = CONCAT('cold_store_details.php?id=', NEW.cold_store_id);
    SELECT name, min_temp_c, max_temp_c INTO store_name, lowest, highest
    FROM cold_stores WHERE id = NEW.cold_store_id;
    IF (NEW.temperature_c < lowest OR NEW.temperature_c > highest)
       AND NOT EXISTS (SELECT 1 FROM notifications WHERE link = page COLLATE utf8mb4_unicode_ci AND is_read = 0) THEN
        INSERT INTO notifications (id, title, message, type, link)
        SELECT CONCAT('NOT', LPAD(COALESCE(MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)), 0) + 1, 3, '0')),
               'Cold Store Temperature Alert',
               CONCAT(store_name, ' is at ', NEW.temperature_c, ' C. The safe range is ', lowest, ' to ', highest, ' C.'),
               'inventory', page
        FROM notifications;
    END IF;
END$$

DELIMITER ;

/* =========================================================
   PART 5: QUERIES
   The website skips everything from here to the end of the file.
========================================================= */

/* ---------------------------------------------------------
   A. JOINS OF 4 OR MORE TABLES
--------------------------------------------------------- */

-- Q1. Where did each delivered order come from? (6 tables, INNER JOIN)
SELECT mo.id AS order_id, mo.buyer, c.name AS crop, f.name AS farmer,
       d.name AS farm_district, mo.quantity, mo.amount
FROM market_orders mo
INNER JOIN inventory i ON i.id = mo.inventory_id
INNER JOIN harvest_batches hb ON hb.id = i.batch_id
INNER JOIN crops c ON c.id = hb.crop_id
INNER JOIN farmers f ON f.id = c.farmer_id
INNER JOIN districts d ON d.id = f.district_id
WHERE mo.status = 'Delivered'
ORDER BY mo.amount DESC;

-- Q2. Every order with its vehicle and sensor, also when no vehicle is assigned yet.
--     (4 tables, LEFT JOIN)
SELECT mo.id AS order_id, mo.buyer, mo.status, v.registration, v.driver, iot.temperature
FROM market_orders mo
LEFT JOIN deliveries de ON de.order_id = mo.id
LEFT JOIN vehicles v ON v.id = de.vehicle_id
LEFT JOIN iot_devices iot ON iot.vehicle_id = v.id
ORDER BY mo.order_date DESC;

-- Q3. Every harvest batch with its check and storage, also when not checked yet.
--     (6 tables, INNER and LEFT JOIN)
SELECT hb.id AS batch, c.name AS crop, f.name AS farmer, hb.quantity,
       qc.grade, i.available, cs.name AS cold_store
FROM harvest_batches hb
INNER JOIN crops c ON c.id = hb.crop_id
INNER JOIN farmers f ON f.id = c.farmer_id
LEFT JOIN quality_checks qc ON qc.batch_id = hb.id
LEFT JOIN inventory i ON i.batch_id = hb.id
LEFT JOIN cold_stores cs ON cs.id = i.cold_store_id
ORDER BY hb.harvest_date DESC;

-- Q4. What did each buyer order from the website? (4 tables, INNER JOIN)
SELECT u.full_name, o.id AS order_id, p.title, oi.quantity, oi.unit_type, oi.unit_price
FROM users u
INNER JOIN product_orders o ON o.user_id = u.id
INNER JOIN product_order_items oi ON oi.order_id = o.id
INNER JOIN products p ON p.id = oi.product_id
ORDER BY u.full_name, o.id;


/* ---------------------------------------------------------
   B. SUBQUERIES
--------------------------------------------------------- */

-- Q5. Farmers who have at least one approved batch. (IN)
SELECT id, name
FROM farmers
WHERE id IN (
    SELECT c.farmer_id
    FROM crops c
    INNER JOIN harvest_batches hb ON hb.crop_id = c.id
    WHERE hb.qc_status = 'Approved'
);

-- Q6. Products that cost more than the average of their own category. (correlated)
SELECT p.title, p.category, p.unit_price
FROM products p
WHERE p.unit_price > (
    SELECT AVG(p2.unit_price)
    FROM products p2
    WHERE p2.category = p.category
)
ORDER BY p.category, p.unit_price DESC;

-- Q7. Cold stores that were ever outside their temperature range. (correlated EXISTS)
SELECT cs.id, cs.name, cs.min_temp_c, cs.max_temp_c
FROM cold_stores cs
WHERE EXISTS (
    SELECT 1
    FROM cold_readings r
    WHERE r.cold_store_id = cs.id
      AND (r.temperature_c < cs.min_temp_c OR r.temperature_c > cs.max_temp_c)
);

-- Q8. Farmers who have never booked equipment. (NOT EXISTS)
SELECT f.id, f.name
FROM farmers f
WHERE NOT EXISTS (SELECT 1 FROM equipment_bookings eb WHERE eb.farmer_id = f.id);


/* ---------------------------------------------------------
   C. GROUP BY, AGGREGATES AND HAVING
--------------------------------------------------------- */

-- Q9. Crops that earned more than 200,000 taka from delivered orders. (HAVING)
SELECT c.name AS crop, COUNT(*) AS orders, SUM(mo.quantity) AS tons, SUM(mo.amount) AS income
FROM market_orders mo
INNER JOIN inventory i ON i.id = mo.inventory_id
INNER JOIN harvest_batches hb ON hb.id = i.batch_id
INNER JOIN crops c ON c.id = hb.crop_id
WHERE mo.status = 'Delivered'
GROUP BY c.id, c.name
HAVING SUM(mo.amount) > 200000
ORDER BY income DESC;

-- Q10. Cold stores with an average temperature above 5 C. (HAVING)
SELECT cs.name, COUNT(*) AS readings, ROUND(AVG(r.temperature_c), 2) AS average_c,
       MIN(r.temperature_c) AS lowest_c, MAX(r.temperature_c) AS highest_c
FROM cold_stores cs
INNER JOIN cold_readings r ON r.cold_store_id = cs.id
GROUP BY cs.id, cs.name
HAVING AVG(r.temperature_c) > 5
ORDER BY average_c DESC;

-- Q11. Price range of every crop.
SELECT c.name AS crop, COUNT(*) AS months, MIN(pt.price) AS lowest, MAX(pt.price) AS highest,
       ROUND(AVG(pt.price), 2) AS average
FROM price_trends pt
INNER JOIN crops c ON c.id = pt.crop_id
GROUP BY c.id, c.name
ORDER BY average DESC;

-- Q12. Divisions with two or more active farmers. (HAVING)
SELECT d.division, COUNT(*) AS farmers, SUM(f.land) AS acres
FROM farmers f
INNER JOIN districts d ON d.id = f.district_id
WHERE f.status = 'active'
GROUP BY d.division
HAVING COUNT(*) >= 2
ORDER BY acres DESC;


/* ---------------------------------------------------------
   VIEWS IN USE
--------------------------------------------------------- */

-- farmer_directory hides phone, email and NID, and inactive farmers.
SELECT * FROM farmer_directory ORDER BY name;
SELECT * FROM order_overview ORDER BY order_date DESC LIMIT 10;
SELECT name, active_farmers, products_on_sale, cold_stores
FROM district_supply
WHERE active_farmers + products_on_sale + cold_stores > 0
ORDER BY products_on_sale DESC, name;


/* =========================================================
   PART 6: DATABASE USERS, GRANT AND REVOKE
   Needs root. The website does not use these two users. The
   passwords are examples: change them before anyone else can
   reach this MySQL server.
========================================================= */

CREATE USER IF NOT EXISTS 'agrihub_viewer'@'localhost' IDENTIFIED BY 'Viewer#2026';
CREATE USER IF NOT EXISTS 'agrihub_manager'@'localhost' IDENTIFIED BY 'Manager#2026';

-- The viewer sees only the views, so never a phone number or NID.
GRANT SELECT ON agrihub.farmer_directory TO 'agrihub_viewer'@'localhost';
GRANT SELECT ON agrihub.order_overview TO 'agrihub_viewer'@'localhost';

-- The manager reads everything and works with orders.
GRANT SELECT ON agrihub.* TO 'agrihub_manager'@'localhost';
GRANT INSERT, UPDATE, DELETE ON agrihub.market_orders TO 'agrihub_manager'@'localhost';
SHOW GRANTS FOR 'agrihub_manager'@'localhost';

-- Orders must be cancelled, not deleted, so that right is taken back.
REVOKE DELETE ON agrihub.market_orders FROM 'agrihub_manager'@'localhost';
SHOW GRANTS FOR 'agrihub_manager'@'localhost';
SHOW GRANTS FOR 'agrihub_viewer'@'localhost';


/* =========================================================
   PART 7: INDEXES WITH EXPLAIN
   IGNORE INDEX shows the plan as if the index did not exist.
   ALL reads the whole table, ref reads only matching rows.
   Row numbers can differ a little on another computer.
========================================================= */

-- Refreshes the statistics that the optimizer uses to choose an index.
ANALYZE TABLE cold_readings, market_orders, price_trends;

-- Index 1, composite: cold_readings (cold_store_id, recorded_at)
-- Why: the site shows the latest temperatures of one store.
-- Before: type ALL, 158 rows, filesort.  After: type ref, 10 rows, no filesort.
EXPLAIN SELECT recorded_at, temperature_c
FROM cold_readings IGNORE INDEX (idx_cold_readings_store)
WHERE cold_store_id = 'CS106' ORDER BY recorded_at DESC LIMIT 5;

EXPLAIN SELECT recorded_at, temperature_c
FROM cold_readings
WHERE cold_store_id = 'CS106' ORDER BY recorded_at DESC LIMIT 5;

-- Index 2, composite: market_orders (status, order_date)
-- Why: staff look up the orders with one status, oldest first.
-- Before: type ALL, 20 rows, filesort.   After: type ref, 4 rows, no filesort.
EXPLAIN SELECT id, buyer, order_date
FROM market_orders IGNORE INDEX (idx_market_orders_status_date)
WHERE status = 'In Transit' ORDER BY order_date;

EXPLAIN SELECT id, buyer, order_date
FROM market_orders
WHERE status = 'In Transit' ORDER BY order_date;

-- Index 3: price_trends (price_date)
-- Why: compares the prices of all crops in one month.
-- Before: type ALL, 91 rows.             After: type ref, 8 rows.
EXPLAIN SELECT crop_id, price
FROM price_trends IGNORE INDEX (idx_price_date)
WHERE price_date = '2026-12-01';

EXPLAIN SELECT crop_id, price
FROM price_trends
WHERE price_date = '2026-12-01';


/* =========================================================
   PART 8: TRIGGER TESTS
   The test rows are removed again by ROLLBACK.
========================================================= */

SHOW TRIGGERS;

-- Tries to save two bad rows. The BEFORE triggers refuse them with SIGNAL.
-- The procedure catches each error and keeps its message, so the import can go on.
-- It shows nothing itself: phpMyAdmin stops with error #2014 when CALL returns rows.
DROP PROCEDURE IF EXISTS test_signal_triggers;

DELIMITER $$

CREATE PROCEDURE test_signal_triggers(OUT order_message TEXT, OUT check_message TEXT)
BEGIN
    DECLARE message TEXT DEFAULT 'NOT REFUSED';

    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
            GET DIAGNOSTICS CONDITION 1 message = MESSAGE_TEXT;
        INSERT INTO market_orders (id, inventory_id, buyer, quantity, amount, order_date, status)
        SELECT 'ORD9901', id, 'Test Buyer', available + 1, 1000, '2026-12-28', 'Pending'
        FROM inventory ORDER BY id LIMIT 1;
    END;
    SET order_message = message;

    SET message = 'NOT REFUSED';
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
            GET DIAGNOSTICS CONDITION 1 message = MESSAGE_TEXT;
        INSERT INTO quality_checks (id, batch_id, inspector, inspection_date, grade, moisture, result)
        VALUES ('QC9901', 'HB9901', 'Test Inspector', '2026-11-30', 'A', 12.00, 'Approved');
    END;
    SET check_message = message;
END$$

DELIMITER ;

START TRANSACTION;

-- A test batch, a test order and a test cold store.
INSERT INTO harvest_batches (id, crop_id, harvest_date, quantity, location, qc_status, inventory_status)
SELECT 'HB9901', id, '2026-12-01', 5.00, 'Test Depot', 'Pending', 'Awaiting QC' FROM crops ORDER BY id LIMIT 1;
INSERT INTO market_orders (id, inventory_id, buyer, quantity, amount, order_date, status)
SELECT 'ORD9902', id, 'Test Buyer', 0.10, 1000, '2026-12-28', 'Pending' FROM inventory ORDER BY available DESC LIMIT 1;
INSERT INTO cold_stores (id, name, location, capacity_ton, min_temp_c, max_temp_c)
VALUES ('CS9901', 'Test Cold Store', 'Dhaka', 10, 2.0, 5.0);

-- BEFORE INSERT: both rows are refused.
CALL test_signal_triggers(@order_message, @check_message);
SELECT 'Order for too much stock' AS test, @order_message AS error_message
UNION ALL
SELECT 'Check dated before the harvest', @check_message;

-- AFTER INSERT: the result of a quality check is copied to the batch.
INSERT INTO quality_checks (id, batch_id, inspector, inspection_date, grade, moisture, result)
VALUES ('QC9902', 'HB9901', 'Test Inspector', '2026-12-02', 'A', 12.00, 'Approved');
SELECT id, qc_status, inventory_status FROM harvest_batches WHERE id = 'HB9901';

-- AFTER UPDATE: the status change is written to market_order_log.
UPDATE market_orders SET status = 'Processing' WHERE id = 'ORD9902';
SELECT order_id, old_status, new_status, changed_by FROM market_order_log WHERE order_id = 'ORD9902';

-- AFTER INSERT: a reading that is too warm adds a notification.
INSERT INTO cold_readings (cold_store_id, temperature_c) VALUES ('CS9901', 11.5);
SELECT title, message FROM notifications WHERE link = 'cold_store_details.php?id=CS9901';

ROLLBACK;

DROP PROCEDURE IF EXISTS test_signal_triggers;

/* LIVE DEMO FOR CLASS
   Paste ONE statement at a time into the SQL tab and click Go.

1. A bad order. It must fail with the message of the trigger:

INSERT INTO market_orders (id, inventory_id, buyer, quantity, amount, order_date, status)
VALUES ('ORD9903', 'INV103', 'Test Buyer', 999, 1000, '2026-12-28', 'Pending');

2. Change the status of an order:

UPDATE market_orders SET status = 'Processing' WHERE id = 'ORD114';

3. See that the trigger logged it:

SELECT * FROM market_order_log ORDER BY id DESC;

4. Change it back:

UPDATE market_orders SET status = 'Pending' WHERE id = 'ORD114';
*/


/* =========================================================
   PART 9: COURSE PRACTICE
   Safe to run after the setup above. Practice A creates and
   drops its own demo_ tables. The others only read data.
========================================================= */


/* ---------------------------------------------------------
   PRACTICE A: ALTER TABLE on a demo table (never touches real tables)
--------------------------------------------------------- */

DROP TABLE IF EXISTS demo_student;
DROP TABLE IF EXISTS demo_course;

CREATE TABLE demo_course (
    course_code VARCHAR(20) PRIMARY KEY,
    course_name VARCHAR(20) NOT NULL,
    credit INT
);

CREATE TABLE demo_student (
    ID INT PRIMARY KEY,
    Name VARCHAR(20) NOT NULL,
    Age INT,
    course_taken VARCHAR(20),
    CONSTRAINT fk_demo_course_taken FOREIGN KEY (course_taken)
        REFERENCES demo_course(course_code)
);

-- ADD a column
ALTER TABLE demo_student ADD COLUMN Email VARCHAR(20);

-- ADD several columns
ALTER TABLE demo_student ADD COLUMN (
    CGPA FLOAT(3,2),
    Hobby VARCHAR(20)
);

-- CHANGE the datatype of a column
ALTER TABLE demo_course MODIFY COLUMN credit FLOAT(2,1);

-- DROP a column
ALTER TABLE demo_student DROP COLUMN Hobby;

-- RENAME a table
ALTER TABLE demo_course RENAME demo_courses;

-- Check the result, then clean up
DESCRIBE demo_student;
DESCRIBE demo_courses;

DROP TABLE IF EXISTS demo_student;
DROP TABLE IF EXISTS demo_courses;


/* ---------------------------------------------------------
   PRACTICE B: SELECT, WHERE, LIKE, IN, BETWEEN, ORDER BY, LIMIT
--------------------------------------------------------- */

-- Farmers with 1 to 5 acres of land, biggest first
SELECT name, land
FROM farmers
WHERE land BETWEEN 1 AND 5
ORDER BY land DESC
LIMIT 3;

-- Crops whose name contains the letter 'a'
SELECT id, name, category
FROM crops
WHERE name LIKE '%a%';

-- Crops in a given set of categories
SELECT DISTINCT category
FROM crops
WHERE category IN ('Grain', 'Oilseed');

-- Market orders still waiting, with an alias for the amount
SELECT id, buyer, amount AS order_value, status
FROM market_orders
WHERE status IN ('Pending', 'Processing')
ORDER BY amount DESC;


/* ---------------------------------------------------------
   PRACTICE C: JOIN types, GROUP BY, HAVING, aggregates
--------------------------------------------------------- */

-- INNER JOIN: each crop with its farmer
SELECT c.name AS crop, f.name AS farmer
FROM crops c
INNER JOIN farmers f ON f.id = c.farmer_id;

-- LEFT JOIN: every farmer, even those with no crops
SELECT f.name AS farmer, c.name AS crop
FROM farmers f
LEFT JOIN crops c ON c.farmer_id = f.id;

-- CROSS JOIN: every farmer paired with every crop category
SELECT DISTINCT f.name AS farmer, c.category
FROM farmers f
CROSS JOIN crops c
LIMIT 5;

-- GROUP BY + aggregates: total harvest quantity per crop
SELECT c.name AS crop,
       COUNT(hb.id) AS batches,
       SUM(hb.quantity) AS total_quantity,
       AVG(hb.quantity) AS avg_quantity,
       MIN(hb.quantity) AS smallest,
       MAX(hb.quantity) AS largest
FROM crops c
JOIN harvest_batches hb ON hb.crop_id = c.id
GROUP BY c.id, c.name;

-- HAVING: only farmers who grow at least 2 crops
SELECT f.name AS farmer, COUNT(c.id) AS crops_grown
FROM farmers f
JOIN crops c ON c.farmer_id = f.id
GROUP BY f.id, f.name
HAVING COUNT(c.id) >= 2;


/* ---------------------------------------------------------
   PRACTICE D: Subqueries
--------------------------------------------------------- */

-- Scalar subquery: farmer's land compared with the average
SELECT name,
       land,
       (SELECT AVG(land) FROM farmers) AS avg_land
FROM farmers
WHERE land > (SELECT AVG(land) FROM farmers);

-- Column subquery with IN: crops that have at least one harvest batch
SELECT name
FROM crops
WHERE id IN (SELECT crop_id FROM harvest_batches);

-- Column subquery with ANY / ALL
SELECT id, buyer, amount
FROM market_orders
WHERE amount > ALL (SELECT amount FROM market_orders WHERE status = 'Cancelled');

-- Row subquery: the single batch with the largest quantity
SELECT id, crop_id, quantity
FROM harvest_batches
WHERE quantity = (SELECT MAX(quantity) FROM harvest_batches);

-- Derived table (subquery in FROM): biggest total per crop
SELECT MAX(t.total_qty) AS max_total_per_crop
FROM (
    SELECT crop_id, SUM(quantity) AS total_qty
    FROM harvest_batches
    GROUP BY crop_id
) AS t;

-- Correlated subquery: each crop with its own farmer's crop count
SELECT c.name, c.farmer_id,
       (SELECT COUNT(*) FROM crops c2 WHERE c2.farmer_id = c.farmer_id) AS farmer_crop_count
FROM crops c;


/* ---------------------------------------------------------
   PRACTICE E: Functions (CASE, IF, IFNULL, COALESCE, string, numeric, date)
--------------------------------------------------------- */

-- CASE: group farmers by land size
SELECT name,
       land,
       CASE
           WHEN land >= 5 THEN 'Large'
           WHEN land >= 2 THEN 'Medium'
           ELSE 'Small'
       END AS size_group
FROM farmers;

-- IF and IFNULL / COALESCE
SELECT id,
       IF(amount >= 100000, 'High', 'Normal') AS value_band,
       IFNULL(delivery_date, 'Not scheduled') AS delivery,
       COALESCE(delivery_date, order_date) AS best_date
FROM market_orders;

-- String functions
SELECT UPPER(name) AS upper_name,
       LOWER(name) AS lower_name,
       LENGTH(name) AS name_length,
       CONCAT(name, ' (', location, ')') AS farmer_label,
       SUBSTR(name, 1, 5) AS short_name
FROM farmers;

-- Numeric functions
SELECT name,
       land,
       ROUND(land, 0) AS land_rounded,
       CEIL(land) AS land_up,
       FLOOR(land) AS land_down
FROM farmers;

-- Date functions
SELECT id,
       DATE_FORMAT(order_date, '%M %d, %Y') AS ordered_on,
       DATEDIFF(delivery_date, order_date) AS days_to_deliver,
       YEAR(order_date) AS order_year,
       MONTH(order_date) AS order_month
FROM market_orders
WHERE delivery_date IS NOT NULL;

/* =========================================================
   END OF AGRIHUB DATABASE SETUP
========================================================= */

/* =========================================================
   AGRIHUB
   Agriculture Supply Chain Management System
   Master Database Setup (MySQL 8 / MariaDB 10.4+)

   Import order: run this whole file once (phpMyAdmin > Import,
   or:  mysql -u root < database.sql ).
   Re-running it is safe: tables use IF NOT EXISTS and sample
   rows use INSERT IGNORE, so existing data is not duplicated.

   COURSE TOPICS COVERED
   ---------------------------------------------------------
   DDL   CREATE DATABASE / CREATE TABLE / IF NOT EXISTS
         PRIMARY KEY, FOREIGN KEY (ON UPDATE CASCADE,
         ON DELETE RESTRICT), UNIQUE, NOT NULL, DEFAULT,
         CHECK, AUTO_INCREMENT, ENUM, DECIMAL, DATE,
         DATETIME, TIMESTAMP, VARCHAR, INT UNSIGNED, TINYINT(1)
         -> sections 1 to 18 below
   DDL   ALTER TABLE (ADD / MODIFY / DROP COLUMN, RENAME,
         DROP TABLE)  -> COURSE PRACTICE, part A
   DML   INSERT / UPDATE / DELETE -> sample data + part B
   DQL   SELECT, WHERE, LIKE, IN, BETWEEN, ORDER BY, LIMIT,
         DISTINCT, aliases -> COURSE PRACTICE, part B
   DQL   Joins (INNER, LEFT, CROSS) -> part C
   DQL   GROUP BY, HAVING, COUNT/SUM/AVG/MIN/MAX -> part C
   DQL   Subqueries (scalar, column with IN/ANY/ALL, row,
         derived table, correlated) -> part D
   DQL   Functions: CASE, IF, IFNULL, COALESCE, string,
         numeric, date (DATE_FORMAT, DATEDIFF, YEAR, MONTH)
         -> part E
   ---------------------------------------------------------
   Everything in part A creates and drops its own demo_ tables,
   so running the course practice never changes AgriHub data.
   ========================================================= */

/* =========================================================
   AGRIHUB
   Agriculture Supply Chain Management System
   Master Database Setup
========================================================= */

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS agrihub
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE agrihub;


/* =========================================================
   1. USERS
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
   2. DISTRICTS
   The 64 districts of Bangladesh with their map position.
   Farmers, cold stores, products and orders point here, which
   is what places them on the 3D map.
========================================================= */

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
   3. FARMERS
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
   4. CROPS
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
   5. HARVEST BATCHES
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
   6. QUALITY CHECKS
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
   7. INVENTORY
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

/* ---------------------------------------------------------
   Used only when the site runs on Vercel, where files do not last:
   logins and carts, and the content of uploaded files.
--------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) NOT NULL,
    data MEDIUMTEXT NOT NULL,
    last_used INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sessions_last_used (last_used)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attachment_files (
    stored_name VARCHAR(100) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    PRIMARY KEY (stored_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
   8. MARKET ORDERS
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
   9. VEHICLES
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
   10. DELIVERIES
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
   11. SUPER SHOP ORDERS
========================================================= */

CREATE TABLE IF NOT EXISTS super_shop_orders (
    id VARCHAR(10) NOT NULL,
    shop VARCHAR(150) NOT NULL,
    product VARCHAR(150) NOT NULL,
    crop_id VARCHAR(10) NOT NULL,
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

    KEY idx_super_shop_crop (crop_id),

    CONSTRAINT fk_super_shop_crop
        FOREIGN KEY (crop_id)
        REFERENCES crops(id)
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
   12. DEMAND FORECASTS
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
   13. EQUIPMENT BOOKINGS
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
   14. CONSULTATIONS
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
   15. IOT DEVICES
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
   16. IOT EVENT LOGS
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
   17. NOTIFICATIONS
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
   18. PRICE TRENDS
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


/* =========================================================
   SEED DATA
========================================================= */


/* =========================================================
   FARMERS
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

INSERT IGNORE INTO super_shop_orders
(
    id,
    shop,
    product,
    crop_id,
    quantity,
    unit,
    order_date,
    delivery_date,
    status
)
VALUES

(
    'SS001',
    'Shwapno Superstore',
    'Aman Rice (5kg pack)',
    'C001',
    500,
    'packs',
    '2024-12-05',
    '2024-12-12',
    'Delivered'
),

(
    'SS002',
    'Agora Retail',
    'Lentil (2kg pack)',
    'C008',
    300,
    'packs',
    '2025-03-06',
    '2025-03-16',
    'Processing'
),

(
    'SS003',
    'Meena Bazar',
    'Brinjal (1kg pack)',
    'C009',
    800,
    'packs',
    '2024-11-18',
    '2024-11-23',
    'Delivered'
),

(
    'SS004',
    'Unimart',
    'Wheat Flour (2kg)',
    'C003',
    200,
    'packs',
    '2025-03-14',
    '2025-03-22',
    'Pending'
);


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
   COURSE PRACTICE
   Safe to run after the setup above. Parts A and E create and
   drop their own demo_ tables. Parts B to D only read data.
========================================================= */

USE agrihub;


/* ---------------------------------------------------------
   PART A: ALTER TABLE on a demo table (never touches real tables)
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
   PART B: SELECT, WHERE, LIKE, IN, BETWEEN, ORDER BY, LIMIT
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
   PART C: JOIN types, GROUP BY, HAVING, aggregates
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
   PART D: Subqueries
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
   PART E: Functions (CASE, IF, IFNULL, COALESCE, string, numeric, date)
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

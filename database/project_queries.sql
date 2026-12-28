/* =========================================================
   AGRIHUB PROJECT QUERIES
   Import database.sql first, then run this file, or copy one
   query at a time into the SQL tab of phpMyAdmin.
   DATABASE-REQUIREMENTS.md explains each part.
========================================================= */

USE agrihub;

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
   D. VIEWS (created in database.sql)
--------------------------------------------------------- */

-- farmer_directory hides phone, email and NID, and inactive farmers.
SELECT * FROM farmer_directory ORDER BY name;
SELECT * FROM order_overview ORDER BY order_date DESC LIMIT 10;
SELECT name, active_farmers, products_on_sale, cold_stores
FROM district_supply
WHERE active_farmers + products_on_sale + cold_stores > 0
ORDER BY products_on_sale DESC, name;


/* ---------------------------------------------------------
   E. DATABASE USERS, GRANT AND REVOKE (run as root)
   The website does not use these two users. The passwords are
   examples: choose your own before anyone else can reach MySQL.
--------------------------------------------------------- */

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


/* ---------------------------------------------------------
   F. INDEXES WITH EXPLAIN
   IGNORE INDEX shows the plan as if the index did not exist.
--------------------------------------------------------- */

-- Refreshes the statistics that the optimizer uses to choose an index.
ANALYZE TABLE cold_readings, market_orders, price_trends;

-- Index 1, composite: cold_readings (cold_store_id, recorded_at)
EXPLAIN SELECT recorded_at, temperature_c
FROM cold_readings IGNORE INDEX (idx_cold_readings_store)
WHERE cold_store_id = 'CS106' ORDER BY recorded_at DESC LIMIT 5;

EXPLAIN SELECT recorded_at, temperature_c
FROM cold_readings
WHERE cold_store_id = 'CS106' ORDER BY recorded_at DESC LIMIT 5;

-- Index 2, composite: market_orders (status, order_date)
EXPLAIN SELECT id, buyer, order_date
FROM market_orders IGNORE INDEX (idx_market_orders_status_date)
WHERE status = 'In Transit' ORDER BY order_date;

EXPLAIN SELECT id, buyer, order_date
FROM market_orders
WHERE status = 'In Transit' ORDER BY order_date;

-- Index 3: price_trends (price_date)
EXPLAIN SELECT crop_id, price
FROM price_trends IGNORE INDEX (idx_price_date)
WHERE price_date = '2026-12-01';

EXPLAIN SELECT crop_id, price
FROM price_trends
WHERE price_date = '2026-12-01';


/* ---------------------------------------------------------
   G. TRIGGERS (created in database.sql)
   Everything here is undone by ROLLBACK.
--------------------------------------------------------- */

SELECT trigger_name, action_timing, event_manipulation, event_object_table
FROM information_schema.triggers
WHERE trigger_schema = 'agrihub';

START TRANSACTION;

-- AFTER UPDATE: the status change is written to market_order_log.
UPDATE market_orders SET status = 'Processing' WHERE id = 'ORD114';
SELECT order_id, old_status, new_status, changed_by FROM market_order_log WHERE order_id = 'ORD114';

-- AFTER INSERT: approving a batch updates harvest_batches.
INSERT INTO quality_checks (id, batch_id, inspector, inspection_date, grade, moisture, result)
VALUES ('QC900', 'HB112', 'Dr. Kamal Pasha', '2026-12-20', 'A', 72.00, 'Approved');
SELECT id, qc_status, inventory_status FROM harvest_batches WHERE id = 'HB112';

-- AFTER INSERT: a reading that is too warm adds a notification.
INSERT INTO cold_readings (cold_store_id, temperature_c) VALUES ('CS106', 11.5);
SELECT title, message FROM notifications WHERE link = 'cold_store_details.php?id=CS106';

ROLLBACK;

/* BEFORE triggers with SIGNAL. Each statement below must FAIL, so they are
   comments here. Run them one at a time to see the error message.

INSERT INTO market_orders (id, inventory_id, buyer, quantity, amount, order_date, status)
VALUES ('ORD900', 'INV103', 'Test Buyer', 999, 1000, '2026-12-28', 'Pending');

INSERT INTO quality_checks (id, batch_id, inspector, inspection_date, grade, moisture, result)
VALUES ('QC901', 'HB113', 'Test', '2020-01-01', 'A', 12, 'Approved');
*/

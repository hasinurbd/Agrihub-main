# Database requirements

Everything is in one file, `database/database.sql`. Import it once in phpMyAdmin as `root`: it creates the tables, sample data, views and triggers, and then runs the queries, GRANT and REVOKE, EXPLAIN and trigger tests.

The file has nine parts. Search for `PART 5`, for example, to jump to the queries.

phpMyAdmin only says that the import succeeded. To see results, click the `agrihub` database, open the SQL tab, paste Part 5 or Part 7 and click Go. In Parts 6, 8 and 9, paste one statement at a time. Part 8 ends with a short live demo of the triggers.

| # | Requirement | Where |
|---|---|---|
| 1 | 7+ tables in 3NF with constraints | Part 1, 26 tables |
| 2 | 15+ rows in each main table | Part 2, 15 to 64 rows in each main table |
| 2 | 120+ rows in the largest log | Part 2, `cold_readings`, 158 rows |
| 3 | 12+ queries | Part 5, Q1 to Q12 |
| 3a | 3 joins of 4+ tables, with a LEFT JOIN | Q1, Q2, Q3, Q4 (LEFT JOIN in Q2 and Q3) |
| 3b | 3 subqueries: correlated, IN or EXISTS | Q5 (IN), Q6 (correlated), Q7 (EXISTS), Q8 (NOT EXISTS) |
| 3c | 3 GROUP BY, 2 with HAVING | Q9, Q10, Q12 (HAVING), Q11 |
| 3d | ORDER BY in 3 queries | Q1 to Q4, Q6, Q9 to Q12 |
| 4 | 3 views, one hiding sensitive data | Part 3, `farmer_directory` (hides), `order_overview`, `district_supply` |
| 4 | 2 users with GRANT and REVOKE | Part 6, `agrihub_viewer`, `agrihub_manager` |
| 5 | 3 indexes, one composite, with EXPLAIN | Part 7, and "Indexes" below |
| 6 | 4 triggers, BEFORE with SIGNAL, AFTER that logs | Part 4 (5 triggers), tests in Part 8 |

## 1. Tables and 3NF

- Every table has a primary key, and each fact is stored once. An order points to its stock, the stock to its batch, the batch to its crop, and the crop to its farmer.
- Districts have their own table, so the division and coordinates are not repeated for each farmer.
- `retail_products` holds each super shop pack with its crop. Before, `super_shop_orders` stored both, so the crop depended on the product name and not on the order.

Some values are repeated on purpose, and it is good to be able to explain them:

- `product_order_items` keeps the title and price **at the time of the order**. A later price change must not change an old order. `product_orders.total` is saved for the same reason.
- `harvest_batches.qc_status` repeats the result of the quality check, so lists open quickly. A trigger keeps the two equal.
- `inventory.status` can be worked out from the stock numbers. The website sets it each time the stock changes.

Constraint examples: UNIQUE on `farmers.nid`, CHECK `available + reserved <= total` in `inventory`, DEFAULT `'Pending'` for a new batch.

`attachments` and `market_order_log` start empty. The first fills when a user uploads a file, the second when an order changes status.

## 4. Views and users

`farmer_directory` leaves out phone, email and NID, and hides inactive farmers. `agrihub_viewer` may read this view but not the `farmers` table:

```text
SELECT phone, nid FROM farmers;
ERROR 1142 (42000): SELECT command denied to user 'agrihub_viewer'@'localhost' for table `agrihub`.`farmers`
```

`agrihub_manager` first receives `INSERT, UPDATE, DELETE` on `market_orders`. Then `DELETE` is revoked, because orders are cancelled and never deleted:

```text
DELETE FROM market_orders WHERE id = 'ORD114';
ERROR 1142 (42000): DELETE command denied to user 'agrihub_manager'@'localhost' for table `agrihub`.`market_orders`
```

## 5. Indexes

Measured with EXPLAIN on MariaDB with the sample data. "Before" uses `IGNORE INDEX`. Row numbers can differ a little on your computer.

| Index | Used for | Before | After |
|---|---|---|---|
| `cold_readings (cold_store_id, recorded_at)`, composite | Latest temperatures of one store | type ALL, 158 rows, filesort | type ref, 10 rows, no filesort |
| `market_orders (status, order_date)`, composite | Orders with one status, oldest first | type ALL, 20 rows, filesort | type ref, 4 rows, no filesort |
| `price_trends (price_date)` | All prices of one month | type ALL, 91 rows | type ref, 8 rows |

`ALL` means that the whole table is read. `ref` means that only the matching rows are read. In the two composite indexes, the first column finds the rows and the second already has them in the right order, so no sorting (`filesort`) is needed.

## 6. Triggers

| Trigger | When | What it does |
|---|---|---|
| `trg_market_order_before_insert` | BEFORE INSERT | Refuses an order for more than the available stock (SIGNAL) |
| `trg_quality_check_before_insert` | BEFORE INSERT | Refuses an inspection dated before the harvest (SIGNAL) |
| `trg_quality_check_after_insert` | AFTER INSERT | Copies the result to `harvest_batches` |
| `trg_market_order_after_update` | AFTER UPDATE | Writes each status change to `market_order_log` |
| `trg_cold_reading_after_insert` | AFTER INSERT | Adds a notification when a store is too warm or too cold |

```text
ERROR 1644 (45000): Order quantity is more than the available stock.
ERROR 1644 (45000): Inspection date is earlier than the harvest date.
```

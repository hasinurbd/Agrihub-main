# 🌾 AgriHub — Agriculture Supply Chain Management System

AgriHub is a web-based **Agriculture Supply Chain Management System (SCMS)** that manages agricultural activities from farmer registration to product delivery. It brings together farmers, crops, harvest batches, quality control, inventory, orders, transportation, equipment bookings, consultations, forecasting, price trends, notifications, and simulated IoT vehicle monitoring.

## 🚀 Core Workflow

**Farmer → Crop → Harvest Batch → Quality Check → Inventory → Market Order → Vehicle & Delivery**

## ✨ Features

- Secure user registration, login, password hashing, and password changes
- Dashboard with database-driven statistics and dynamic crop and price charts
- Farmer and crop management
- Harvest batch tracking and quality inspections
- Inventory and stock management
- Market and super shop order management
- Vehicle management and delivery tracking
- Demand forecasting and historical price trends
- Agricultural equipment bookings and farmer consultations
- Simulated IoT and telematics monitoring
- Notifications and user profile management
- Responsive admin interface

## 🧩 Main Modules

| Module | Description |
| --- | --- |
| Farmers & Crops | Manage farmer profiles, land, crop information, planting dates, expected harvest dates, and status. |
| Harvest Batches | Track harvested quantities, dates, locations, quality-control status, and inventory status. |
| Quality Control | Record inspectors, grades, moisture levels, and approval or rejection results. |
| Inventory | Manage warehouse locations, available and reserved stock, thresholds, and stock status. |
| Market Orders | Create buyer orders from available inventory and reserve stock. |
| Vehicles & Deliveries | Manage vehicles, assign orders, and track deliveries. |
| Super Shop Orders | Manage packaged-product orders for retail customers. |
| Demand Forecasting | Display predicted crop demand, confidence levels, and regional information. |
| Equipment Booking | Manage agricultural equipment bookings. |
| Consultations | Schedule and manage consultations with agricultural experts. |
| IoT & Telematics | Display simulated vehicle speed, temperature, humidity, engine status, location, and event logs. |
| Price Trends | Visualize historical commodity prices. |
| Notifications | Display notifications and track read/unread status. |

## 🛠️ Technology Stack

- **Backend:** PHP, PDO
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript, SVG charts
- **Local server:** Apache via XAMPP

## ⚙️ Local Installation (Windows / XAMPP)

### 1. Install and start XAMPP

Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Clone the repository

Open a terminal in `C:\xampp\htdocs` and run:

```bash
git clone https://github.com/hasinurbd/Agrihub-main.git Agrihub
```

Alternatively, download the repository ZIP, extract it, and rename the extracted folder to `Agrihub`.

Your project directory should be:

```text
C:\xampp\htdocs\Agrihub
```

### 3. Import the database

1. Open [phpMyAdmin](http://localhost/phpmyadmin/).
2. Select the **Import** tab.
3. Choose `C:\xampp\htdocs\Agrihub\database\database.sql`.
4. Click **Import** (or **Go**).

If the `agrihub` database already exists, you can skip this: open the site and click **Set up the database**.

The file creates the `agrihub` database with its tables and sample data. Importing it into an older AgriHub database is safe too: it keeps your records and adds only what is missing.

### 4. Configure the database connection

In the `config` folder, copy `db.example.php` to `db.php`. Keep the existing PHP connection logic and set the local credentials to:

```php
$host = "localhost";
$dbname = "agrihub";
$username = "root";
$password = "";
```

> These are typical local XAMPP settings. If your MySQL credentials differ, use your actual values. `config/db.php` is excluded from Git tracking to protect local credentials.

### 5. Open the application

Visit **http://localhost/Agrihub/**, register an account, and log in.

### Troubleshooting

- **Page not found:** Confirm the folder is named `Agrihub` inside `htdocs` and Apache is running.
- **Database connection error:** Confirm MySQL is running, the SQL import succeeded, and `config/db.php` has the correct credentials.
- **Port conflict:** Check the Apache and MySQL ports in XAMPP and adjust the local URL if Apache is configured to use a non-default port.

## ▲ Run It on Vercel

Vercel builds `Dockerfile.vercel`, which runs the site on Apache and PHP as XAMPP does. The database runs at a separate provider. TiDB Cloud works with MySQL code and can be added from the Vercel Marketplace.

1. In Vercel, choose **Add New > Project** and import this repository. If Vercel asks for a preset, choose **Container**. Deploy it.
2. In the project, open **Storage**, add **TiDB Cloud** and connect it to the project. If it asks for a framework, choose **General**. Pick the region nearest to your project's Function region, because every page reads from the database.
3. Open **Deployments** and choose **Redeploy**, so the site receives the database settings.
4. Open the site and click **Set up the database**. This adds the tables and the sample data once.

For another MySQL 8 provider, set these under **Settings > Environment Variables** instead of step 2: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`. If the provider gives you a CA certificate, put its text in `DB_SSL_CA`.

Differences from XAMPP, all handled in the `hosting` folder:

- Logins, carts and uploaded files are kept in the database, because files on Vercel do not last.
- An uploaded file can be up to 4 MB instead of 5 MB.

## 🗄️ Database and Relationships

The application uses a relational MySQL database named **`agrihub`**. The file `database/database.sql` holds the schema and sample data.

Key relationships include:

- Farmer → Crops → Harvest Batches
- Harvest Batch → Quality Check
- Harvest Batch → Inventory → Market Orders → Delivery
- Vehicle → Delivery
- Vehicle → IoT Device
- District → Farmers, Products, Cold Stores and Market Orders

Foreign-key and check constraints help maintain data integrity.

## 🗺️ 3D Map

The home, login, register, dashboard and IoT pages show a 3D map of Bangladesh built from the database.

- `includes/map_box.php` collects the records and prints the map. Vehicles, orders and temperatures are only on pages that need a login.
- `assets/map/agri-map.js` draws the map. It works without internet, and shows a flat map if the browser has no WebGL.
- A record appears on the map when it has a district, so end each location with a district name, such as `Sadar, Bogura`.

## 🔐 Security and Data Integrity

The project includes:

- PHP password hashing and verification
- PDO prepared statements
- Session-based authentication
- Input validation
- Foreign-key and database check constraints
- Restricted deletion of referenced records
- Local database credentials excluded from version control

> **Production note:** Review security and configuration before public deployment. Role-based access control and CSRF protection are listed as future improvements, not implemented features.

## 📁 Project Structure

```text
Agrihub/
├── assets/
├── auth/
├── config/
│   └── db.example.php
├── hosting/              # only used on Vercel
├── includes/
├── dashboard.php
├── farmers.php
├── crops.php
├── harvest_batches.php
├── quality_checks.php
├── inventory.php
├── market_orders.php
├── vehicles.php
├── deliveries.php
├── super_shop_orders.php
├── demand_forecast.php
├── equipment_booking.php
├── consultation.php
├── iot_telematics.php
├── price_trends.php
├── notification.php
├── profile.php
├── cart.php
├── product_orders.php
├── database/
│   └── database.sql
├── .gitignore
└── README.md
```

## 🎯 Project Purpose

AgriHub demonstrates how a centralized information system can improve visibility and management across an agricultural supply chain. It was developed as an academic/software-development project and can be extended for production use.

## 🔮 Possible Future Improvements

- Role-based access control and CSRF protection
- Automatic event-based notifications
- REST API
- Advanced analytics and reporting
- Equipment master inventory
- Soft delete and archive functionality
- Real IoT device integration
- Advanced demand forecasting models
- Cloud deployment

---

⭐ If you find AgriHub useful, consider starring the [repository](https://github.com/hasinurbd/Agrihub-main).

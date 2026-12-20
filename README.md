# ☀️ Sola – Solar Energy Management System

A web-based Solar Energy Management System developed to manage solar energy business operations through a centralized platform.

Sola provides an organized way to manage customers, solar products, inventory, orders, maintenance activities, and business reports.

## 🚀 Project Overview

The Sola Solar Energy Management System is designed to simplify daily management activities for a solar energy business. It provides a centralized dashboard and management modules to help organize business information and operations.

## ✨ Features

### 1. Dashboard
- Centralized system dashboard.
- Quick access to management modules.

### 2. Customer Management
- Add new customers.
- View customer information.
- Edit customer details.
- Delete customer records.

### 3. Product & Inventory Management
- Add new solar products.
- View available products.
- Edit product information.
- Delete products.
- Manage stock information.

### 4. Order Management
- Create customer orders.
- View order details.
- Manage order statuses.
- Update order information.

### 5. Maintenance Management
- Register maintenance jobs.
- View maintenance records.
- View individual maintenance details.
- Update maintenance job statuses.

### 6. Reports Management
- View business overview reports.
- Generate inventory reports.
- Select report periods.

### 7. System Settings
- Access system configuration settings.
- Manage available system settings.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | User interface and styling |
| JavaScript | Client-side functionality |
| PHP | Server-side development |
| MySQL | Database management |
| PDO | PHP database connectivity |
| XAMPP | Local development environment |
| Git & GitHub | Version control and source code hosting |

## 📁 Project Structure

```text
SolaSystem/
│
├── assets/
├── auth/
├── config/
│   ├── database.php
│   ├── database.example.php
│   └── database.local.php
│
├── css/
│   └── style.css
│
├── database/
│   └── sola_db.sql
│
├── includes/
├── js/
│
├── modules/
│   ├── customers/
│   ├── products/
│   ├── orders/
│   ├── maintenance/
│   ├── reports/
│   └── settings/
│
├── .gitignore
├── index.php
└── README.md
```

## ⚙️ Installation & Setup

Follow these steps to run the project on your local computer.

### Prerequisites

Install the following software:

- [XAMPP](https://www.apachefriends.org/)
- [Visual Studio Code](https://code.visualstudio.com/)
- A web browser

### Step 1 – Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/vanuja-dev/Sola-Solar-Energy-Management-System.git
```

### Step 2 – Move the Project

Move the downloaded project folder into your XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\SolaSystem
```

### Step 3 – Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4 – Create the Database

1. Open phpMyAdmin:

   http://localhost/phpmyadmin

2. Create a database named:

```text
sola_db
```

3. Select the `sola_db` database.
4. Open the Import tab.
5. Select the `database/sola_db.sql` file.
6. Click Import.

### Step 5 – Configure Database Connection

1. Open the `config` directory.
2. Copy `database.example.php`.
3. Rename the copied file to `database.local.php`.
4. Update the database credentials according to your local MySQL configuration.

Example:

```php
<?php

$host = "localhost";
$dbname = "sola_db";
$username = "root";
$password = "";

```

Keep your actual database credentials private.

### Step 6 – Run the Application

Open your browser and visit:

```text
http://localhost/SolaSystem/
```

The Sola Solar Energy Management System should now be accessible locally.

## 🔒 Security

- Database credentials should not be committed to public repositories.
- Keep private configuration files excluded using `.gitignore`.
- Do not upload real customer information or confidential database records.
- Use sample data when sharing the project publicly.

## 👨‍💻 Developer

**Vanuja Vidmal Badullage**

GitHub: [@vanuja-dev](https://github.com/vanuja-dev)

## 📌 Project Information

**Project Name:** Sola – Solar Energy Management System

**Project Type:** Web-Based Application

**Development Status:** In Development

---

⭐ If you find this project interesting, feel free to explore the repository.
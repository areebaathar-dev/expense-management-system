# 💸 Expense Management System

A full-stack web application for tracking, managing, and organizing daily expenses — built with **PHP and MySQL**.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-8511FA?style=flat&logo=bootstrap&logoColor=white)

---

## 📖 Overview

Expense Management System is a CRUD-based web app that lets users add, update, delete, and categorize their daily expenses, then view their spending through an analytics dashboard. Built to practice full-stack development with a relational database backend.

---

## ✨ Features

* Add, update, and delete expense records
* Categorize expenses
* View full expense history
* Analytics dashboard with spending breakdown
* Responsive, mobile-friendly UI

---

## 🛠️ Tech Stack

| Layer      | Technology         |
|------------|---------------------|
| Backend    | PHP                 |
| Database   | MySQL                |
| Frontend   | HTML, CSS, Bootstrap |

---

## 🚀 Getting Started

### Prerequisites
* [XAMPP](https://www.apachefriends.org/) or WAMP installed
* PHP 7.4+ and MySQL

### Installation
1. Clone the repo into your `htdocs` (XAMPP) or `www` (WAMP) folder:
```bash
   git clone https://github.com/areebaathar-dev/expense-management-system.git
```
2. Start Apache and MySQL from your XAMPP/WAMP control panel
3. Create a database and import the schema:
```bash
   mysql -u root -p expense_tracker < database/schema.sql
```
4. Copy the config template and add your local DB credentials:
```bash
   cp config/db.example.php config/db.php
```
5. Visit `http://localhost/expense-management-system` in your browser

---

## 📁 Project Structure
expense-management-system/
├── config/          # Database configuration
├── includes/        # Shared PHP components (header, footer, auth)
├── pages/           # Feature pages (add, edit, delete, dashboard)
├── assets/          # CSS, JS, images
└── database/        # SQL schema

---

## 📸 Screenshots

### Login Page
<img width="1910" height="957" alt="image" src="https://github.com/user-attachments/assets/34121e20-a125-46e9-be61-498f630f1f01" />

### Dashboard
<img width="1889" height="958" alt="image" src="https://github.com/user-attachments/assets/4e9a4fd2-9cb1-4e49-a8c0-23063a8a146b" />
<img width="1915" height="961" alt="image" src="https://github.com/user-attachments/assets/0903a174-b101-4b72-b884-f5b5e27b1bb7" />

### Analytics
<img width="1897" height="962" alt="image" src="https://github.com/user-attachments/assets/e1307bee-6d45-4eb4-90bf-d43e3d0cfd60" />

### Settings
<img width="1920" height="933" alt="image" src="https://github.com/user-attachments/assets/6310e9cf-17c5-42b4-aa5e-faac2fd77f39" />
<img width="1876" height="326" alt="image" src="https://github.com/user-attachments/assets/655a06c2-af5b-406e-a99f-68da823a26e9" />

---

## 🔭 Future Improvements

* Export expenses to CSV/PDF
* Multi-user support with authentication roles
* Budget limits with alerts

---

## 📄 License

This project is licensed under the MIT License.

---

## 👩‍💻 Author

**Areeba Athar**
[LinkedIn](https://linkedin.com/in/areeba-athar) · [GitHub](https://github.com/areebaathar-dev)

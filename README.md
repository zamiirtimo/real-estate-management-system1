
🏠 Real Estate Property Management System
"A complete professional system for managing properties, tenants, and payments"

📋 What is this?
A complete Real Estate Management System built with PHP, MySQL, Bootstrap, and JavaScript. Manage:

Properties

Owners

Tenants

Leases & Payments

Maintenance Requests

✨ Features
Module	Features
🔐 Authentication	Login, Logout, password hashing, role-based access (Admin/Agent)
📊 Dashboard	Statistics cards, interactive charts, recent activities
🏢 Owners	Add, edit, delete, view profile with contact info
🏠 Properties	Address, size, status, image upload, gallery
👥 Tenants	Contact information, rental history
📝 Leases	Create rental agreements, start/end dates
💰 Payments	Record payments, track status, payment history
🔧 Maintenance	Submit requests, update status, priority levels
🌓 Dark Mode	Eye-friendly dark theme toggle
📄 PDF Export	Generate reports and export to PDF
🔍 Search	Advanced search and filtering
🛠️ Technologies Used
Backend: PHP 7.4+ (PDO for secure database access)

Database: MySQL 5.7+

Frontend: HTML5, CSS3, JavaScript

Framework: Bootstrap 5 (fully responsive)

Libraries: Chart.js, jQuery, DataTables, FontAwesome

Security: Password hashing, session management, input validation

📸 Screenshots
(Add your screenshots here)

Dashboard	Property Management
https://assets/images/dashboard-preview.png	https://assets/images/properties-preview.png
🔧 Installation Guide
Requirements
PHP 7.4 or higher

MySQL 5.7 or higher

Web server (XAMPP/WAMP/Laragon/MAMP)

Quick Setup
1. Download the code

bash
git clone https://github.com/yourusername/real-estate-management.git
cd real-estate-management
2. Create Database

Open phpMyAdmin

Create new database: real_estate_db

Import database.sql file

3. Configure Database Connection

Open config/database.php

Update credentials:

php
private $host = 'localhost';
private $db_name = 'real_estate_db';
private $username = 'root'; // your database username
private $password = ''; // your database password
4. Set Upload Permissions

bash
chmod 755 assets/images/uploads/
5. Run the Application

Start your web server

Open browser and go to: http://localhost/real-estate-management

Login with:

Role	Username	Password
Admin	admin	admin123
Agent	agent	agent123
📁 Project Structure
text
real-estate-management/
│
├── assets/              # CSS, JavaScript, Images
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/              # Database configuration
│   └── database.php
│
├── includes/            # Header, Footer, Sidebar templates
│
├── modules/             # All feature modules
│   ├── dashboard/
│   ├── properties/
│   ├── tenants/
│   ├── payments/
│   └── ...
│
├── auth/                # Login/Logout system
│
├── api/                 # AJAX endpoints
│
├── index.php            # Main dashboard
├── database.sql         # Database schema
└── README.md            # This file
🎯 User Roles
👑 Admin
Full system access

Manage users and permissions

View all reports

Configure system settings

🕴️ Agent
Manage assigned properties

Handle tenants

View payments

Submit maintenance requests

🚦 How to Use
1. Add New Property
Go to Properties → Add New Property

Fill in details: address, size, owner, type

Upload images

Click Save

2. Add New Tenant
Go to Tenants → Add New Tenant

Enter name, phone, email

Assign to property

Click Save

3. Record Payment
Go to Payments → Record Payment

Select tenant and property

Enter amount and date

Click Save

4. Submit Maintenance Request
Go to Maintenance → New Request

Describe the issue

Set priority (Low/Medium/High/Urgent)

Click Submit

🔒 Security Features
✅ Password Hashing - bcrypt for secure password storage

✅ SQL Injection Prevention - PDO prepared statements

✅ Session Management - Secure login sessions

✅ Input Validation - All user inputs validated

✅ XSS Protection - Output escaping

✅ CSRF Protection - Form tokens

🤝 Contributing
Contributions are welcome!

Fork the repository

Create a branch: git checkout -b feature/YourFeature

Commit: git commit -m 'Add YourFeature'

Push: git push origin feature/YourFeature

Open a Pull Request

📞 Contact
Email: zamiirtimo@gmail.com

whatsapp: 252 063 3412658



📝 License
This project is MIT Licensed - free to use, modify, and distribute.

⭐ Support
If you find this project helpful, please give it a star (★) and share with others!

💡 Coming Soon
Mobile app (Flutter)

SMS notifications

Online payment integration

Multiple languages

Email reminders

Maintenance tracking app

🎉 Thank You!
Built with ❤️ for the real estate community

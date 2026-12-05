# Hotel Room Booking System

A beginner-friendly PHP and MySQL university project starter.

## Technologies
- PHP 8+
- MySQL / MariaDB
- HTML5 and CSS3
- Bootstrap 5
- Vanilla JavaScript
- PDO

## Requirements
- XAMPP
- PHP 8 or newer
- MySQL or MariaDB
- VS Code

## Setup
1. Copy this folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Import `database.sql`.
5. Check the database username and password in `config/db.php`.
6. Open `http://localhost/hotel-booking-project/`.

## Test pages
- Homepage: `http://localhost/hotel-booking-project/`
- Hotel listing: `http://localhost/hotel-booking-project/pages/hotels.php`
- Registration: `http://localhost/hotel-booking-project/pages/register.php`
- Login: `http://localhost/hotel-booking-project/pages/login.php`

## Important
- Register a customer account through the registration page.
- This package does not yet implement room booking submission, payment processing, email sending, owner dashboard or hotel/room CRUD.
- Demo payment records are only planned in the database. No real payment provider is connected.
- Change database credentials in `config/db.php` if your local setup is different.
- Do not upload real passwords, API keys, payment credentials or private customer data to GitHub.

## Contribution split
See `documentation/contribution-map.md` for the planned first implementation slice for each member.

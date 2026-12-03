# Enterprise Management System · Graduation Project

My graduation project for the B.Sc. in Computer Engineering (Modern Academy for Engineering and Technology, 2026):
a multi-service web platform with three sections, a shopping cart and an admin dashboard, in Arabic and English.

## Features

- **Industrial products** - catalog of machines and equipment with categories, prices and specifications.
- **Restaurant / food menu** - menu items with available quantities, a cart and customer orders with delivery address.
- **Educational projects** - graduation project proposals by department, students and supervisor, with PDF upload and download.
- **Accounts** - register, login and logout with hashed passwords and admin / user roles.
- **Admin dashboard** - manage each section (add, edit, delete) and follow orders.
- **JSON API** (`api/`) - login, product lists per section and file download.
- **Arabic / English** interface with a language switch (`includes/lang.php`).

## Tech

PHP 8 · MySQL (PDO, prepared statements) · HTML · CSS · JavaScript

## Mobile app

The same system has a React Native (Expo) app that uses the JSON API in `api/`:
[erp-mobile-app](https://github.com/Magedhammad11/erp-mobile-app).

## Run locally

1. Install XAMPP (Apache + MySQL) and copy this folder into `htdocs/`.
2. Start Apache and MySQL, then open `http://localhost/enterprise-management-system/`.
   If the database does not exist yet, `setup_database.php` creates it with sample data
   (or import `database.sql` manually).
3. Database settings are in `includes/config.php` (default: `root` with no password on `localhost`).

Uploaded files (product images and project PDFs) are not included in the repository; the `uploads/` folders are
created automatically on first run.

## License

© 2026 Maged Magdi Hammad. All rights reserved. Published for viewing and evaluation only - see [LICENSE](LICENSE).

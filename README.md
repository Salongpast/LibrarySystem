# Library Management System

A PHP and MariaDB/MySQL library management application for XAMPP. The system includes student registration, login, role-based dashboards, secure password hashing, and a database schema for library operations.

## Features

- Student account registration
- Login and logout
- Passwords stored with PHP `password_hash()`
- Separate student and administrator dashboards
- Role-based access control
- Active/inactive account status
- Database support for books, authors, categories, copies, borrowings, reservations, appointments, fines, pages, and settings

## Technology Stack

- PHP 8.2+
- MariaDB or MySQL
- PDO
- HTML
- CSS
- Apache through XAMPP

## Project Structure

```text
LibrarySystem/
|-- admin/
|   `-- dashboard.php
|-- config/
|   `-- database.php
|-- design/
|   `-- style.css
|-- includes/
|   `-- auth.php
|-- student/
|   `-- dashboard.php
|-- index.php
|-- login.php
|-- logout.php
|-- register.php
`-- library_management.sql
```

## Requirements

- XAMPP with Apache and MySQL/MariaDB
- PHP 8.0 or newer
- A modern web browser

## Installation

1. Start Apache and MySQL from the XAMPP Control Panel.
2. Copy or clone this project into:

   ```text
   C:\xampp\htdocs\LibrarySystem
   ```

3. Open phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

4. Create a database named `library_management`.
5. Import `library_management.sql` from the project root.
6. Confirm the database settings in `config/database.php`:

   ```php
   $host = "localhost";
   $dbname = "library_management";
   $username = "root";
   $password = "";
   ```

7. Open the application:

   ```text
   http://localhost/LibrarySystem/
   ```

Update the database values in `config/database.php` if your MySQL credentials differ.

## Usage

### Student

1. Open `http://localhost/LibrarySystem/register.php`.
2. Enter a student number, name, email, and a password of at least eight characters.
3. Sign in from `login.php`.
4. Students are redirected to the student dashboard.
5. Use the logout link to end the session.

### Administrator

Administrators must have a user record with `role = 'admin'` and `status = 'active'` in the `users` table. Administrator accounts are authenticated through the same login page and are redirected to the admin dashboard.

## Database

The SQL file creates the `library_management` tables and seed settings/categories. It includes:

| Table | Purpose |
| --- | --- |
| `users` | Student and administrator accounts |
| `authors` | Book author records |
| `categories` | Book categories |
| `books` | Book titles and metadata |
| `book_authors` | Links books to authors |
| `book_copies` | Individual physical copies |
| `borrowings` | Borrow requests and loan records |
| `reservations` | Book reservations |
| `appointments` | Library visit appointments |
| `fines` | Overdue, damaged, or lost-item fines |
| `pages` | Editable library content |
| `settings` | Library configuration values |

## Security Notes

- Change MySQL credentials before deploying outside a local development environment.
- Use HTTPS in production.
- Keep password hashing and server-side account validation enabled.
- Set the PHP session cookie flags and session timeout appropriately for production.

## Development Status

Authentication and role-based page access are implemented. Additional features represented by the database schema, such as full borrowing, reservation, appointment, fine, and catalog management, can be built in the existing admin and student dashboard areas.

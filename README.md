# PHP ToDo App

A simple ToDo application built with PHP, MySQL, PDO, HTML, and CSS. It supports creating, viewing, editing, completing/uncompleting, and deleting tasks.

## Requirements

- PHP 8.0+ with the PDO MySQL extension enabled
- MySQL 5.7+ or MariaDB 10.4+
- Apache, Nginx, or PHP's built-in development server

## Setup

1. Create the database and table:

   ```bash
   mysql -u root -p < sql/schema.sql
   ```

2. Open `config/database.php` and update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` if needed.

3. Start the app from the project directory:

   ```bash
   php -S localhost:8000 -t public
   ```

4. Visit http://localhost:8000 in your browser.

## CRUD behavior

- **Create:** submit the Add a task form.
- **Read:** all tasks are displayed on the home page.
- **Update:** use Edit to change a task, or Mark complete/Mark active to update its status.
- **Delete:** use Delete and confirm the browser prompt.

All database operations use PDO prepared statements, and form actions include a session-based CSRF token.

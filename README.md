# Back-End Task Manager

A personal task management application developed using PHP, MySQL,
HTML5, CSS, JavaScript and Chart.js.

## Live Application

https://tunarix.alwaysdata.net/taskmanager/index.php

## Requirements

- PHP 8.3 recommended
- MySQL or compatible MariaDB database
- PHP PDO MySQL and mbstring extensions
- Internet connection for Chart.js visualizations

## Installation

1. Extract the TaskManager project.
2. Create an empty MySQL database named `task_manager`.
3. Import `database/task_manager.sql` using phpMyAdmin.
4. Create a dedicated MySQL user with SELECT, INSERT, UPDATE
   and DELETE privileges on the project database.
5. Create a directory named `taskmanager-local-private`
   alongside the TaskManager directory.
6. Copy `config/db.example.php` into that directory as `db.php`.
7. Update the database credentials in the private configuration file.
8. Open a terminal inside the TaskManager directory.
9. Start the PHP development server:

   ```bash
   php -S 127.0.0.1:8003
   ```

10. Open http://127.0.0.1:8003/index.php

## Main Features

- Task creation, editing and deletion
- Task status management and status history
- Search, filtering and sorting
- Categories, priorities and requirements
- Overdue and upcoming tasks
- Statistical reports and Chart.js visualizations
- CSV export
- Responsive user interface

## Security

The application uses PDO prepared statements, server-side validation,
HTML escaping, PHP sessions, CSRF tokens and database transactions.

Actual database credentials are stored outside the public web directory
and are not included in the submitted archive.

The application is designed for a single user and does not require
an authentication system.

Do not upload SQL backup files to the public web directory.
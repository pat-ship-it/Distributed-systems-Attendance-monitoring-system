# Distributed Systems Attendance Monitoring System

A web-based attendance monitoring application built with PHP, PDO, MariaDB/MySQL, HTML, CSS, and JavaScript. The system provides separate portals for administrators, instructors, students, and parents.

## Features

### Administrator
- View system-wide statistics and recent activity
- Manage instructors, students, and classes
- Assign instructors and rooms to classes
- Review attendance and audit logs
- Manage account profiles and passwords

### Instructor
- View assigned classes and attendance statistics
- Generate short-lived session codes
- Set code expiration and maximum usage limits
- Mark attendance manually or through session codes
- View and export class attendance reports
- Manage instructor profile and password

### Student
- Register and log in to a personal portal
- Enroll in available classes
- View class schedules and class details
- Mark attendance using a valid session code
- Review attendance history
- View notifications and update account details

### Parent/Guardian
- Register and log in to a parent portal
- Link to and view linked student details
- Monitor child attendance information
- View attendance notifications
- Manage profile and password

## Technology Stack

- **Backend:** PHP 8.x
- **Database:** MariaDB/MySQL
- **Database access:** PDO
- **Frontend:** HTML5, CSS3, JavaScript
- **Local server:** XAMPP (Apache and MySQL/MariaDB)

## Project Structure

```text
attendance/
├── index.php                 # Main portal and role selection page
├── monitor.sql               # Database schema and seed data
├── admin/                    # Administrator portal
├── instructor/               # Instructor portal
├── student/                  # Student portal
└── parent/                   # Parent/guardian portal
```

## Database Tables

The `monitor.sql` file creates the following main tables:

- `admins`
- `instructors`
- `students`
- `parents_guardians`
- `student_parent_relationship`
- `classes`
- `class_enrollment`
- `attendance_records`
- `session_codes`
- `session_code_usage`
- `notifications`
- `devices`
- `audit_logs`

Foreign keys connect users, classes, enrollments, attendance records, session codes, and notifications.

## Installation

### 1. Prerequisites

Install XAMPP or another PHP development environment containing:

- Apache
- PHP 8.x
- MySQL or MariaDB
- PHP PDO MySQL extension

### 2. Place the Project

Copy or clone this repository into an Apache web root directory. With XAMPP on Windows, the default location is:

```text
C:\xampp\htdocs\attendance
```

### 3. Create the Database

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`.
3. Create a database named `monitor`.
4. Select the `monitor` database.
5. Open the **Import** tab.
6. Choose `monitor.sql` from the project root.
7. Run the import.

Alternatively, import it from a terminal:

```bash
mysql -u root -p -e "CREATE DATABASE monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p monitor < monitor.sql
```

### 4. Configure the Database Connection

The application uses the following default XAMPP settings in the PHP files:

```php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'monitor';
$DB_USER = 'root';
$DB_PASS = '';
```

If your MariaDB/MySQL credentials differ, update these values in each PHP file that creates the PDO connection. Keeping database credentials in a single shared configuration file is recommended for future deployments.

### 5. Run the System

Open:

```text
http://localhost/attendance/
```

Choose one of the role portals: **Student**, **Instructor**, **Parent/Guardian**, or **Admin**.

## Initial Setup and Accounts

The SQL dump contains seed data for demonstration and testing. Use the registration pages to create additional accounts, or create account records through phpMyAdmin. Change or reset seeded passwords before deploying the system beyond a local test environment.

When registering users:

- Store passwords using PHP `password_hash()`.
- Verify passwords using `password_verify()`.
- Keep sensitive account fields and password hashes protected.

## Attendance Workflow

1. An instructor assigns or opens a class in the system.
2. The instructor generates a session code for the class.
3. The code is valid only for the configured class, expiry time, and maximum usage count.
4. A student enters the code from the student dashboard.
5. The system checks enrollment, active code status, expiry, duplicate use, schedule, and class time window.
6. Attendance is stored as **Present** or **Late**, and the code usage is recorded.
7. Instructors and administrators can review the resulting attendance records and reports.

## Security Recommendations

This project is intended primarily for learning and local deployment. Before production use:

- Add centralized environment-based database configuration.
- Use HTTPS and secure session cookie settings.
- Regenerate session IDs after login.
- Strengthen CSRF protection for all state-changing forms.
- Apply server-side validation and consistent authorization checks.
- Remove or replace seed credentials.
- Configure database backups and least-privilege database accounts.
- Review and harden PHP error reporting and exception output.

## Troubleshooting

### Database connection failed
- Confirm MySQL/MariaDB is running.
- Confirm the `monitor` database exists.
- Verify the PDO host, username, and password.
- Confirm the `pdo_mysql` PHP extension is enabled.

### Page redirects to login repeatedly
- Make sure PHP sessions are enabled.
- Log in through the portal matching the account role.
- Verify that the account exists in the corresponding database table.

### Session code is rejected
- Confirm that the code is active and not expired.
- Confirm the code has not reached its maximum uses.
- Confirm the student is enrolled in the class.
- Confirm the student has not already used the code.
- Confirm that the current day and time fall within the class schedule and allowed attendance window.

## License

No license has been specified for this repository. Add a license file if the project is to be distributed or reused publicly.

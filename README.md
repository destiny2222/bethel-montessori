# Bethel Montessori School Management System

Laravel application for managing school operations across branches and campuses. It includes an administrative dashboard and a versioned REST API for school workflows and client applications.

## Features

- Branches, admission programs, and online enrollment
- Student, guardian, and staff records
- Academic sessions, classes, sections, subjects, and classrooms
- Lessons, lesson plans, homework, assignments, syllabi, and study materials
- Student and staff attendance
- Exams, grading, marks, and online exams
- Fees, invoices, payments, and online payment gateways
- Certificates, student ID cards, reports, settings, and audit logs
- Sanctum authentication, role-based permissions, and branch-aware access

## Technology

- PHP 8.3+
- Laravel 13
- Laravel Sanctum and Spatie Laravel Permission
- SQLite by default; MySQL is also supported
- Vite and Tailwind CSS for frontend assets

## Getting started

### Requirements

Install PHP 8.3 or later with the required Laravel extensions, Composer, Node.js with npm, and SQLite (or configure another supported database).

### Install

```bash
git clone https://github.com/destiny2222/bethel-montessori.git
cd bethel-montessori
composer install
cp .env.example .env
php artisan key:generate
```

For the default SQLite setup, create the database file and run the migrations:

```bash
touch database/database.sqlite
php artisan migrate
```

Install and build the frontend assets, then start the application:

```bash
npm install
npm run build
php artisan serve
```

The application is available at `http://127.0.0.1:8000`; the admin login is at `/admin/login`. Configure database connection details in `.env` if you are using MySQL or another supported database.

## API

The REST API is versioned under `/api/v1`. Protected endpoints use Laravel Sanctum bearer tokens and branch context. The API endpoint reference is in [API_ENDPOINTS.md](API_ENDPOINTS.md).

## Tests

Run the test suite with:

```bash
php artisan test
```

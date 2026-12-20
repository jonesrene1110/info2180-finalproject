# Dolphin CRM

## Project Overview

Dolphin CRM is a web-based Customer Relationship Management (CRM) system developed for INFO2180 Project 2.

The application allows users to manage customer contacts, organize contacts by type, assign contacts to users, and record notes associated with contacts.

## Technologies Used

- PHP
- MariaDB / MySQL
- HTML
- CSS
- JavaScript
- Fetch API (AJAX)

## Features:

### Authentication
- User login using email and password.
- Session-based authentication.
- Secure password hashing.
- Logout functionality.

### Dashboard
- Displays customer contacts.
- Filter contacts by:
  - All Contacts
  - Sales Leads
  - Support
  - Assigned to Me

### Contact Management
- Create new contacts.
- Store contact information.
- Assign contacts to users.
- Change contact types between Sales Lead and Support.
- View contact details.

### Notes
- Add notes to individual contacts.
- Display notes with their authors and creation dates.
- Update contact timestamps when notes are added.

### User Management
- Administrators can create users.
- Administrators can view registered users.
- Members have access to contact management features without administrator-only user management access.

## Installation and Setup

### Requirements

- PHP with PDO MySQL support.
- MariaDB or MySQL.
- A web browser.

### 1. Set Up the Database

Create the database and tables by importing `schema.sql` into MariaDB or MySQL.

The schema file creates the `dolphin_crm` database, its required tables, and the initial administrator account.

### 2. Configure the Database Connection

Open `config/db.php` and configure the database host, database name, username, and password to match your local MariaDB or MySQL installation.

Do not commit personal database credentials to the shared repository.

### 3. Start the PHP Development Server

From the project directory, run:

```bash
php -S 127.0.0.1:8001
```

### 4. Open the Application

Visit:

`http://127.0.0.1:8001/login.php`

### 5. Administrator Login

Initial administrator credentials:

- Email: `admin@project2.com`
- Password: `password123`

The administrator can create additional user accounts through the user management section.

## Project Files

- `login.php` – Login page.
- `logout.php` – Logs out the current user.
- `dashboard.php` – Main contact dashboard.
- `add_contact.php` – Contact creation.
- `contact_details.php` – Displays and manages contact information.
- `add_note.php` – Handles contact notes.
- `users.php` – Administrator user listing.
- `new_user.php` – User creation.
- `api/` – Backend API endpoints.
- `assets/css/` – Stylesheets.
- `assets/js/` – JavaScript functionality.
- `config/db.php` – Database connection.
- `schema.sql` – Database structure and initial administrator account.

## Security and Validation


The application uses PHP sessions for authentication, password hashing
for user passwords, server-side input validation, and database queries
through PDO.

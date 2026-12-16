# CampusFind

PHP and MySQL campus lost-and-found system for XAMPP.

## Setup in XAMPP

1. The project has been copied to `C:\xampp\htdocs\campusfind`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. In phpMyAdmin, import `campusfind_database.sql`.
4. Open `config.php` and update `DB_USER` / `DB_PASS` if your local MySQL credentials differ from the XAMPP defaults.
5. Visit `http://localhost/campusfind/`.
6. Register a student account.

## Create the first administrator

Registration is intentionally limited to the student role. After registering, use phpMyAdmin's SQL tab to promote your account, replacing the email with your registered email:

```sql
USE campusfind;
UPDATE users SET role = 'admin' WHERE email = 'you@school.edu';
```

Sign out and back in to load the administrator role. Admins can assign security guard/admin roles and disable user accounts from **Users**.

## Included

- Student registration and login with hashed passwords
- Role-aware admin, security guard, and student navigation
- Lost and found reports, image uploads, filters, and report history
- Claim submission and staff review with notifications
- User role and active-account management
- Editable student profiles with photo uploads
- CSRF protection on forms and parameterized database queries

Uploaded photos are stored under `uploads/items`. Supported formats are JPG, PNG, and WebP, up to 5 MB.
Profile photos are stored under `uploads/profiles`, up to 3 MB.
Uploaded photos and `config.local.php` are excluded from Git so private images and local credentials do not get published.

To use per-installation database credentials, copy `config.local.example.php` to `config.local.php` and edit the values there. Keep `config.local.php` private.

### Upgrade an existing database

If you created the database before profile photos were added, import `database_migrations/2026_profile_photo.sql` in phpMyAdmin once. New database imports already include this field.

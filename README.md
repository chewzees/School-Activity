# School Activity — Aktiviti Kokurikulum

PHP web app for managing school co-curricular (**kokurikulum**) activity reports, with role-based dashboards for **Admin**, **Principal**, and **Teacher**.

**Repository:** [chewzees/School-Activity](https://github.com/chewzees/School-Activity)

## Features

- Role-based sign-in (Admin / Principal / Teacher)
- Activity report create, list, view, and approval workflow
- Class, student, and kokurikulum management (Admin)
- User management (Admin / Principal)
- Light / dark theme toggle
- Built-in user manual

## Demo accounts

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |
| Principal | `principal` | `principal123` |
| Teacher | `teacher` | `teacher123` |

## Local setup (XAMPP)

1. Place the project under `htdocs` (e.g. `C:\xampp\htdocs\Kokurikulum`).
2. Start **Apache** and **MySQL** in XAMPP.
3. Import `create_tables.sql` (and run `update_database.php` if needed).
4. Open: `http://localhost/Kokurikulum/`

---

## Screenshots

![Admin dashboard](docs/screenshots/03-admin-dashboard.png)

![Teacher dashboard](docs/screenshots/15-teacher-dashboard.png)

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

### Public

#### Sign In
![Sign In](docs/screenshots/01-login.png)

#### User Manual
![User Manual](docs/screenshots/02-user-manual.png)

### Admin

#### Dashboard
![Admin Dashboard](docs/screenshots/03-admin-dashboard.png)

#### Create Report
![Admin Create Report](docs/screenshots/04-admin-create-report.png)

#### View Reports
![Admin View Reports](docs/screenshots/05-admin-reports-list.png)

#### Manage Class
![Manage Class](docs/screenshots/06-admin-manage-class.png)

#### Manage Students
![Manage Students](docs/screenshots/07-admin-manage-students.png)

#### Manage Kokurikulum
![Manage Kokurikulum](docs/screenshots/08-admin-manage-kokurikulum.png)

#### Manage Users
![Manage Users](docs/screenshots/09-admin-manage-users.png)

#### Profile
![Admin Profile](docs/screenshots/10-admin-profile.png)

### Principal

#### Dashboard
![Principal Dashboard](docs/screenshots/11-principal-dashboard.png)

#### View Reports
![Principal View Reports](docs/screenshots/12-principal-view.png)

#### Manage Users
![Principal Management](docs/screenshots/13-principal-management.png)

#### Profile
![Principal Profile](docs/screenshots/14-principal-profile.png)

### Teacher

#### Dashboard
![Teacher Dashboard](docs/screenshots/15-teacher-dashboard.png)

#### Create Activity Report
![Teacher Create Report](docs/screenshots/16-teacher-create-report.png)

#### My Reports
![Teacher Reports List](docs/screenshots/17-teacher-reports-list.png)

#### Profile
![Teacher Profile](docs/screenshots/18-teacher-profile.png)

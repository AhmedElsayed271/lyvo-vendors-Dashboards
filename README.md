# 🚀 Lyvo – Vendors Dashboard

A comprehensive vendor administration dashboard built with **Laravel 10**, designed to provide a centralized platform for managing users, roles, permissions, categories, and application settings.

Lyvo Vendors Dashboard features a structured administration panel, RESTful API, secure authentication, and role-based access control. It supports both Arabic and English interfaces, providing a flexible experience with RTL and LTR layouts.

## 📸 Project Screenshots

> Add your project screenshots inside the `screenshots/` directory.

### Dashboard Overview
![Dashboard Overview](screenshots/dashboard.png)

### Users Management
![Users Management](screenshots/users.png)

### Roles & Permissions
![Roles and Permissions](screenshots/roles-permissions.png)

### Categories Management
![Categories Management](screenshots/categories.png)

### Settings & Profile
![Settings](screenshots/settings.png)

---

## ✨ Key Features

### 🔐 Authentication & Security
- Secure admin login and logout.
- JWT-based authentication for API endpoints.
- User registration and login through REST API.
- Protected API routes using authentication middleware.
- Password change and profile management.

### 👥 User Management
- Create, view, update, and delete users.
- Assign roles to users.
- Manage user profiles and profile images.
- Track user activities through Activity Logs.
- Export user data to JSON.

### 🛡️ Roles & Permissions
- Dynamic role management.
- Create and manage custom permissions.
- Assign multiple permissions to different roles.
- Permission-based access control.
- Middleware protection for dashboard routes.

### 📂 Categories Management
- Full CRUD operations for categories.
- Hierarchical parent-child category structure.
- Arabic and English category translations.
- Category status management.

### 🌍 Multi-Language Support
- Arabic and English language support.
- RTL and LTR layout compatibility.
- Localized dashboard routes.
- Translatable category content.

### ⚙️ Application Settings
- Manage website name and logo.
- Configure date formats.
- Configure application time zones.
- Manage personal profile information.

### 📊 Data Management
- Dynamic data tables.
- AJAX-based data loading.
- Search and filtering capabilities.
- JSON data export.
- Activity tracking for important operations.

### 🖼️ Media Management
- Upload and manage profile images.
- Image processing and resizing.
- Centralized media management using Spatie Media Library.

---

## 🛠️ Tech Stack

### Backend
| Technology | Purpose |
|---|---|
| PHP 8.1+ | Backend Programming Language |
| Laravel 10 | Backend Framework |
| MySQL | Relational Database |
| Laravel JWT Auth | API Authentication |
| Laratrust | Roles & Permissions |
| Laravel Localization | Multi-Language Support |
| Spatie Media Library | Media Management |
| Intervention Image | Image Processing |
| Yajra DataTables | Server-Side Data Tables |

### Frontend
| Technology | Purpose |
|---|---|
| Blade Templates | Server-Side Rendering |
| AdminLTE | Admin Dashboard UI |
| Bootstrap 4 | Responsive UI Framework |
| JavaScript | Frontend Functionality |
| jQuery | DOM Manipulation |
| Axios | HTTP Requests |
| DataTables | Interactive Data Tables |
| Laravel Mix 6 | Asset Compilation |
| Lodash | JavaScript Utilities |

### Development Tools
- Composer
- NPM
- Git & GitHub
- PHPUnit

---

## 🏗️ Project Architecture

The project follows Laravel's MVC architecture with additional service and middleware layers.

```text
lyvo-vendors-Dashboards/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Dashboard/
│   │   │   └── Api/
│   │   ├── Middleware/
│   │   └── Requests/
│   │
│   ├── Models/
│   ├── Services/
│   ├── Repositories/
│   ├── Traits/
│   └── View/
│
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
│
├── public/
├── resources/
│   ├── lang/
│   ├── views/
│   ├── css/
│   └── js/
│
├── routes/
│   ├── web.php
│   ├── admin.php
│   └── api.php
│
├── tests/
├── .env.example
├── composer.json
└── package.json
```

---

## ⚙️ Installation & Setup

### 1. Clone the Repository

```bash
git clone https://github.com/AhmedElsayed271/lyvo-vendors-Dashboards.git

cd lyvo-vendors-Dashboards
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Configure Environment Variables

Copy the example environment file:

**Linux / macOS:**
```bash
cp .env.example .env
```

**Windows:**
```bash
copy .env.example .env
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Configure Database

Update your `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lyvo_dashboard
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Run Database Migrations

```bash
php artisan migrate --seed
```

### 7. Install Frontend Dependencies

```bash
npm install
```

### 8. Compile Frontend Assets

For development:

```bash
npm run dev
```

For production:

```bash
npm run prod
```

### 9. Start the Development Server

```bash
php artisan serve
```

Open your browser:

```text
http://127.0.0.1:8000
```

---

## 🔗 Important Routes

| Route | Description |
|---|---|
| `/dashboard/login` | Admin Login |
| `/dashboard` | Admin Dashboard |
| `/dashboard/users` | Users Management |
| `/dashboard/roles` | Roles Management |
| `/dashboard/categories` | Categories Management |
| `/dashboard/settings/edit` | Application Settings |
| `/dashboard/profile` | User Profile |

### API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/users/login` | User Login |
| POST | `/api/users/register` | User Registration |
| POST | `/api/users/logout` | User Logout |
| GET | `/api/users/profile` | Get User Profile |
| POST | `/api/users/profile/update` | Update Profile |
| POST | `/api/users/profile/changePassword` | Change Password |
| POST | `/api/users/profile/changeImage` | Update Profile Image |

Protected endpoints require a valid JWT token.

---

## 🔒 Security

- JWT authentication for API access.
- Role-based authorization.
- Permission middleware.
- Request validation.
- Protected dashboard routes.
- Secure password handling.

---

## 👨‍💻 Developer

**Ahmed Elsayed**

GitHub: [@AhmedElsayed271](https://github.com/AhmedElsayed271)


**Ahmed Maher**

GitHub: [@ahmedmaher179200 ](https://github.com/ahmedmaher179200)

**Islam Hamdy**

GitHub: [@Islam412 ](https://github.com/Islam412)

---

## 📄 License

This project is distributed under the MIT License.

---

<p align="center">
  Built with ❤️ using Laravel
</p>

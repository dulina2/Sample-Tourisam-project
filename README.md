# AI-Powered Smart Tourism Platform

Welcome to the **AI-Powered Smart Tourism Platform** project repository. This codebase is built on **Laravel 10**, **MySQL**, and **Vite** with modern frontend and backend integrations, optimized for local Docker development using **Laravel Sail** and multi-environment deployment (local, staging, production).

---

## 🚀 Technology Stack
- **Backend Framework**: Laravel 10 (PHP 8.2)
- **Database**: MySQL 8.0 (Local, Staging, Production supported)
- **Frontend Stack**: 
  - **Livewire v3**: For reactive dynamic components
  - **Alpine.js**: Lightweight JavaScript framework for micro-interactions
  - **Bootstrap 5**: Responsive layout styling
  - **Chart.js**: Rich interactive reports & analytics
  - **Axios**: Promised-based HTTP client for API interactions
- **Integrations**: Spatie Laravel Permission (Roles & Permissions), OpenAI PHP SDK (AI Travel Companion & smart generation features)

---

## 📁 Workspace Folder Structure
Below is the directory layout generated for the platform:

```text
├── app/
│   ├── Console/                # Scheduled tasks & custom artisan commands
│   ├── Exceptions/             # Error and Exception handler
│   ├── Http/
│   │   ├── Controllers/        # HTTP Controllers (Admin, Vendor, Customer)
│   │   └── Middleware/         # Custom middleware (Role-based access controls)
│   ├── Models/                 # Eloquent models (User, Tour, Booking, etc.)
│   └── Providers/              # Application Service Providers
├── bootstrap/
│   └── cache/                  # Autoload optimization cache files
├── config/
│   ├── database.php            # Dynamic database connection configuration
│   └── ...                     # Standard configurations
├── database/
│   ├── factories/              # Database model factories
│   ├── migrations/             # Database schemas
│   └── seeders/                # Database seeders (RolesAndPermissionsSeeder)
├── public/
│   ├── css/                    # Static CSS assets
│   ├── js/                     # Static JS assets
│   └── ...
├── resources/
│   ├── css/
│   │   └── app.css             # Stylesheet (Bootstrap imports + custom themes)
│   ├── js/
│   │   ├── bootstrap.js        # Axios and Bootstrap JS initialization
│   │   └── app.js              # Entrypoint (Alpine.js & Chart.js registration)
│   └── views/                  # Blade templates & Livewire views
├── routes/
│   ├── web.php                 # Web application routes
│   └── api.php                 # REST API endpoints
├── storage/                    # File uploads, logs, and framework sessions
├── tests/
│   ├── Feature/                # Feature integration tests
│   └── Unit/                   # Core PHP unit tests
├── .env.example                # Config template (Local, Staging, Production variables)
├── .gitignore                  # Git tracking exclusions
├── composer.json               # PHP backend packages & Laravel dependencies
├── docker-compose.yml          # Laravel Sail local Docker environment setup
├── package.json                # Frontend packages & Vite dependencies
└── vite.config.js              # Vite compiler config
```

---

## 🛠️ Step-by-Step Setup Guide

### Prerequisites
Make sure you have the following installed on your machine:
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (WSL2 backend recommended for Windows)
- [Node.js & NPM](https://nodejs.org/) (Optional, if compiling assets outside Docker)

---

### Step 1: Clone & Initialize Environment Variables
Duplicate the environment template to create your local active configuration:
```bash
cp .env.example .env
```
Open `.env` and fill in:
- `OPENAI_API_KEY`: Your OpenAI integration key.
- DB Credentials (pre-configured for Laravel Sail defaults).

---

### Step 2: Install Composer Dependencies
If you have PHP and Composer installed locally:
```bash
composer install
```
If you do **not** have PHP/Composer installed locally, boot a temporary helper container to install them:
```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php82-cli:latest \
    composer install --ignore-platform-reqs
```

---

### Step 3: Run Docker Containers (Laravel Sail)
Laravel Sail provides a seamless Docker wrapper. Start the environment in background mode:
```bash
./vendor/bin/sail up -d
```
> **Windows (PowerShell) Note**: If running from PowerShell, use `.\vendor\bin\sail up -d` or set an alias `alias sail="./vendor/bin/sail"`.

To check running services:
```bash
./vendor/bin/sail ps
```

---

### Step 4: Generate Application Encryption Key
Run this command inside the Sail container to secure user sessions and passwords:
```bash
./vendor/bin/sail artisan key:generate
```

---

### Step 5: Database Migrations & Seeding Roles
We have configured a dynamic MySQL environment system in `config/database.php`.

#### Environment Configuration Table
Depending on `APP_ENV`, the connection dynamically points to:
- **Local**: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (defaulting to the local MySQL Docker container).
- **Staging**: Reads `DB_HOST_STAGING`, `DB_DATABASE_STAGING`, etc.
- **Production**: Reads `DB_HOST_PRODUCTION`, `DB_DATABASE_PRODUCTION`, etc.

Run migrations and seed the user roles (Admin, Vendor, Customer) and permissions:
```bash
./vendor/bin/sail artisan migrate --seed --seeder=RolesAndPermissionsSeeder
```

---

### Step 6: Install NPM Packages & Compile Assets
Compile Vite frontend assets:
```bash
# Install NPM modules
./vendor/bin/sail npm install

# Run Vite dev server for hot reloading
./vendor/bin/sail npm run dev

# (Production deployment compile step)
./vendor/bin/sail npm run build
```

---

## 👥 Role and Permissions Structure
The application defines three user levels with dedicated authorization bounds in [RolesAndPermissionsSeeder](file:///d:/My%20projects/Sample%20Tourisam%20system/database/seeders/RolesAndPermissionsSeeder.php):

| Role | Target Group | Key System Permissions |
| :--- | :--- | :--- |
| **Admin** | System Administrators | User management, verification audits, global system settings. |
| **Vendor** | Tour Operators / Travel Agency | Listing management, tour scheduling, slot allocations, customer booking views, dashboard reporting. |
| **Customer**| Tourists / End Users | Tour searching/booking, cancellations, writing travel reviews, AI Travel Companion. |

For role-based route protection, use the Spatie role middleware in your `routes/web.php`:
```php
Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'index']);
});
```

---

## ✉️ Local Mail Box Verification
The local environment contains **Mailpit** (a modern mail server alternative to Mailtrap).
- Outgoing emails triggered locally will land in the Mailpit inbox.
- Open your browser and visit: `http://localhost:8025` to inspect messages.
- Staging and Production deployment parameters can be set inside `.env` utilizing Mailtrap or Amazon SES.

# Simption ERP — Setup & Run Commands

## Prerequisites

- PHP >= 8.2
- Composer
- Node.js (with npm)
- MySQL / MariaDB
- Git

---

## 1. Clone & Install Dependencies

```bash
# Clone the repository
git clone <repo-url> school-management-software
cd school-management-software

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

---

## 2. Environment Setup

```bash
# Copy the example env file
cp .env.example .env

# Generate application key
php artisan key:generate
```

Now edit `.env` and set your database credentials:

```
DB_CONNECTION=central
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simption_master
DB_USERNAME=root
DB_PASSWORD=your_password_here
```

---

## 3. Create the Database

Open MySQL and create the central (master) database:

```sql
CREATE DATABASE simption_master;
```

---

## 4. Run Migrations

```bash
# Run central database migrations
php artisan migrate
```

---

## 5. Seed the Database (Optional)

```bash
# Seed with default data (tenants, logos, etc.)
php artisan db:seed
```

---

## 6. Create a Tenant (if not seeded)

```bash
# Use tinker to create a tenant manually
php artisan tinker
```

Inside tinker:

```php
$tenant = App\Models\Tenant::create(['id' => 'demo']);
$tenant->domains()->create(['domain' => 'demo.localhost']);
```

---

## 7. Build Frontend Assets

```bash
# For production build
npm run build

# OR for development (with hot reload)
npm run dev
```

---

## 8. Start the Development Server

### Option A: All-in-one (recommended)

```bash
composer run dev
```

This starts **all 4 services** concurrently:
- Laravel server (`php artisan serve`)
- Queue worker (`php artisan queue:listen`)
- Log watcher (`php artisan pail`)
- Vite dev server (`npm run dev`)

### Option B: Manual (run each in a separate terminal)

```bash
# Terminal 1 — Laravel server
php artisan serve

# Terminal 2 — Vite dev server (for CSS/JS hot reload)
npm run dev

# Terminal 3 — Queue worker (optional, for background jobs)
php artisan queue:listen

# Terminal 4 — Log watcher (optional)
php artisan pail
```

---

## 9. Access the Application

| URL | Description |
|-----|-------------|
| `http://localhost:8000` | Central domain (no routes) |
| `http://demo.localhost:8000/admin/login` | Tenant login page |

> **Note:** For subdomain routing to work on localhost, you may need to add entries to your hosts file:
>
> **Windows:** Edit `C:\Windows\System32\drivers\etc\hosts`
> **Mac/Linux:** Edit `/etc/hosts`
>
> Add:
> ```
> 127.0.0.1   demo.localhost
> ```

---

## 10. Run Tests

```bash
composer run test
```

Or directly:

```bash
php artisan test
```

---

## Quick Setup (One Command)

If you already have the database created and `.env` configured:

```bash
composer run setup
```

This runs: `composer install` → copy `.env` → `key:generate` → `migrate` → `npm install` → `npm run build`

---

## Useful Artisan Commands

```bash
# Clear all caches
php artisan optimize:clear

# List all routes
php artisan route:list

# Run tenant migrations specifically
php artisan tenants:migrate

# Rollback tenant migrations
php artisan tenants:rollback

# Create a new Filament user
php artisan make:filament-user
```

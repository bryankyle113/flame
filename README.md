# FLAME

Integrated Management System for Equipment, Personnel, Vehicles, and Resources of **Gaffud Fire and Rescue Volunteer Brigade**.

## Stack
- **Backend:** Laravel 11 (PHP 8.3)
- **Database:** MySQL 8.0
- **Frontend & PWA:** Blade, Bootstrap 5, Vite, Web App Manifest + Service Worker (App Shell + Offline Fallback)
- **Local Environment:** Docker Compose

## Quick Start (Docker Compose)

1. **Ensure Docker Desktop is running**, then copy the environment file:
   ```bash
   cp .env.example .env
   ```

2. **Build and start containers:**
   ```bash
   docker compose up -d --build
   ```

3. **Install PHP dependencies, set permissions, & generate app key:**
   ```bash
   docker compose exec app composer install
   docker compose exec app chmod -R 777 storage bootstrap/cache
   docker compose exec app php artisan key:generate
   ```

4. **Run database migrations and seeders:**
   ```bash
   docker compose exec app php artisan migrate --seed
   ```

5. **Build frontend assets (Bootstrap 5 + Vite):**
   ```bash
   docker compose run --rm node npm install
   docker compose run --rm node npm run build
   ```

6. **Open the app:**  
   Visit [http://localhost:8080](http://localhost:8080)

### Local Development Demo Accounts
Seeded **only** when `APP_ENV=local` or `APP_ENV=testing`:
- **Officer:** `officer` / `Officer@1234`
- **Personnel:** `personnel` / `Personnel@1234`

## Running Tests
```bash
docker compose exec app php artisan test
```

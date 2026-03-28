# IPTV Reseller Panel

Laravel admin panel for IPTV resellers (legacy OVOO-style schema), with a Vue 3 + Inertia.js SPA and Tailwind CSS.

## Stack

- **Backend:** PHP 8.2+, Laravel 12, Inertia Laravel, Sanctum, Ziggy
- **Frontend:** Vue 3, Vite 7, Tailwind CSS, Inertia Vue 3
- **Database:** MySQL (recommended)

## Requirements

- PHP 8.2 or newer with common extensions (`openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, etc.)
- [Composer](https://getcomposer.org/)
- Node.js 18+ and npm
- MySQL 8 (or compatible)

## First-time setup

1. **Install PHP dependencies**

   ```bash
   composer install
   ```

   On Windows, if Composer fails with “file is being used by another process” during downloads, close other terminals/IDE locks on `vendor`, pause real-time AV for the project folder briefly, and run `composer install` again.

2. **Environment**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp` if needed.

   Edit `.env` and set `DB_*` to your MySQL database.

3. **Install JavaScript dependencies**

   ```bash
   npm install
   ```

   If npm reports a peer dependency conflict between Vite and `@vitejs/plugin-vue`, align versions (e.g. use `@vitejs/plugin-vue` v6 with Vite 7) or use `npm install --legacy-peer-deps` only as a last resort.

4. **Database**

   ```bash
   php artisan migrate
   ```

5. **Seed data (optional)**

   - Default seeder (packages):

     ```bash
     php artisan db:seed
     ```

   - Other seeders are run by class name, for example:

     ```bash
     php artisan db:seed --class=Database\\Seeders\\MenuSeeder
     php artisan db:seed --class=Database\\Seeders\\UserSeeder
     php artisan db:seed --class=Database\\Seeders\\CreditPackageSeeder
     ```

   Re-running `db:seed` may duplicate rows where the seeder uses `create` without idempotency; use `migrate:fresh --seed` only on disposable databases.

## Running locally

Use two terminals from the project root:

```bash
php artisan serve
```

```bash
npm run dev
```

Open the URL shown by `artisan serve` (typically [http://127.0.0.1:8000](http://127.0.0.1:8000)).

Production asset build:

```bash
npm run build
```

## Project notes

- **Users:** Authentication uses the `user` table (primary key `user_id`), not Laravel’s default `users` table. Models and registration logic should stay consistent with that schema.
- **Menus:** Menu rows live in `menus`; href values are in-app paths (see `database/seeders/MenuSeeder.php`).
- **Movie match:** The `processed_files` table is created by migration and backs the Movie Match UI; populate rows as your ingestion/sync flow requires.

## Testing

```bash
php artisan test
```

## License

See repository or package `composer.json` for license terms.

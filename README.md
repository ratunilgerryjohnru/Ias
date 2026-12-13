# Secure Event Registration System

Laravel event registration system for IT311.

## Requirements
- PHP 8.3+
- Composer
- Node.js and npm

## Installation
After pulling the project:

```bash
git pull
composer install
npm install
```

Create the environment file:

**Windows PowerShell**
```powershell
Copy-Item .env.example .env
New-Item -ItemType File -Force database/database.sqlite
php artisan key:generate
php artisan migrate --seed
```

**macOS/Linux**
```bash
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
```

Then build and run:

```bash
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

During development, run `npm run dev` in a second terminal and `php artisan serve` in another.

Guests see the landing page and can open `/register` or `/login`. Home and Events become available after authentication.

## Local test accounts
- Admin: `admin@example.com` / `Admin123!`
- Staff: `staff@example.com` / `Staff123!`
- Member: `member@example.com` / `Member123!`

New Member accounts are created from `/register`. Admin and Staff accounts use the seeded example accounts.

These demo accounts are seeded only in local and test environments. Do not use these credentials in a public deployment.

Admins can open **Manage Users** from the top navigation to assign Member, Staff, or Admin roles. New registrations always receive the Member role. Admins cannot change their own role.

To establish the first admin after deploying, register your own account, then run this command in a shell attached to the deployed application service, replacing the email with your registered address:

```bash
php artisan tinker --execute="App\Models\User::where('email', 'you@example.com')->update(['role' => 'admin']);"
```

After signing in again, the **Manage Users** link will be available. Do not run the local demo seeder in a public environment.

## Event check-in
Staff and Admins can check in an attendee from an event's registrations page by entering the ticket code. Each ticket can only be checked in once, and the check-in time is recorded in the audit log and shown alongside the attendee's registration. Members see their checked-in status on their ticket dashboard.

## Security features
- Salted password hashes using Laravel/Bcrypt
- Three failed attempts lock an account for 15 minutes; the counter resets after expiry
- Admin and Staff role-based access
- Audit trail for logins and event actions
- Intrusion alerts for repeated failed logins, with an unresolved-alert count in the admin navigation
- Laravel encrypted casts protect phone and address fields
- Encrypted SQLite backup and integrity-checked restore in the Admin Security Center, with an isolated restore demo record
- Server-side validation, CSRF protection, and Eloquent parameterized queries

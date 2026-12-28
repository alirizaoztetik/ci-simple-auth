# ci-simple-auth

PHP - CodeIgniter 4 | Simple session control system (limited attempts, limited devices, new device check, active / passive accounts, licenses).

**Requirements:** PHP 8.2+, MySQL/MariaDB, Composer

## Installation

```bash
composer install
cp env .env
```

Create an empty database, write the connection and SMTP details to `.env`, then run:

```bash
php spark migrate
php spark db:seed DemoSeeder
php spark serve
```

The site opens at http://localhost:8080.

| Demo account | Email | Password |
|---|---|---|
| Admin | admin@test.com | 123 |
| User | user@test.com | 123 |

`DemoSeeder` is only for local testing, do not run it on a live site.

## Features

- **Limited attempts:** After 5 wrong passwords the account is locked for 1 minute. The lock is stored in the database.
- **New device check:** The first device is registered automatically. When the user signs in from another IP address, a security code is sent by email. A user can register 2 devices.
- **Active accounts:** Users with a value in `user_token` have not been verified and cannot sign in.
- **License or demo:** Users cannot sign in after their license or demo has expired. Admins do not need a license.

Every feature can be turned off and every limit can be changed in `app/Config/Auth.php` or `.env`.

## Files to review

| File | Description |
|---|---|
| `app/Libraries/Authenticator.php` | All checks of the login system |
| `app/Config/Auth.php` | Settings |
| `app/Controllers/Login.php` | Login, security code, waiting page and logout |
| `app/Filters/AuthFilter.php` | Protects pages that need a login |
| `app/Language` | Messages in English and Turkish |

To protect a page, add the filter to its route:

```php
$routes->get('orders', 'Orders::index', ['filter' => 'auth']);
```

The signed-in user is available as `session('user')`.

## Coming from the CodeIgniter 3 version

The table structure has changed (`user_locked_until` and `user_ip_code_expires` are new, `license_update_at` is now `license_updated_at`), so move your data into the new tables. Old MD5 passwords keep working and are upgraded to a secure hash the first time the user signs in.

## Test

```bash
composer test
```

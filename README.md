# Masterpiece Admin Dashboard (PHP + MySQL)

Responsive admin area for a small marketplace. It includes admin-only sign-in, `user` / `admin` / `super_admin` roles, dashboard statistics and recent requests, user access management, category CRUD, product/service CRUD with multiple image uploads, request status updates, search, filters, and 10-row server-side pagination.

## Requirements and setup

- PHP 8.0+ with PDO MySQL, Fileinfo, and `getimagesize()` enabled
- MySQL 8+ or a compatible MariaDB release
- Apache (XAMPP is fine)

1. Import `database.sql` in MySQL Workbench or phpMyAdmin. It creates `masterpiece_admin`, tables, categories, sample catalog items, and sample requests.
2. Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in your server environment, or edit the defaults in `config.php` for a local XAMPP installation.
3. Put the folder under the web root and open `http://localhost/admin-dashboard-php/setup-admin.php`.
4. Create the first super admin, then sign in at `login.php`.
5. After setup, remove or restrict `setup-admin.php` on a public server. The page refuses to run once any admin exists.

## Access and security notes

- Only active `admin` and `super_admin` accounts can sign in. Users are session-protected; logout clears the session and cookie.
- Forms that change data use CSRF tokens. SQL uses prepared statements, output is escaped, and submitted form values are validated.
- Admins can manage ordinary users; only a super admin can change roles or manage admin accounts. User archive is a soft delete/ban.
- Product images accept JPG, PNG, and WebP, verify actual MIME and image content, limit each file to 5 MB, and use random file names. The uploads directory disables listing and PHP execution.
- The schema is a generic marketplace example for the Masterpiece project assignment. Orders/requests are sample data; there is no public storefront or payment processor.

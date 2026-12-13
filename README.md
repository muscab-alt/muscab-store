# Muscab Fashion Store (PHP 8 + MySQL + Bootstrap 5)

## Install on XAMPP (Windows/macOS/Linux)
1. Install XAMPP with PHP 8+. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. Copy the `muscap_store` folder into `C:\xampp\htdocs\` (macOS: `/Applications/XAMPP/htdocs/`).
3. Open http://localhost/phpmyadmin, click **Import**, choose `muscap_store/database.sql`, click **Go**. This creates the `muscap_store` database, tables, categories, settings, the admin account and 6 starter products.
4. Check `config/config.php`. Defaults match XAMPP (user `root`, empty password). If you put the folder under a different name, change `BASE`.
5. Make sure `uploads/products/` is writable (on Linux/macOS: `chmod -R 775 uploads`).
6. Visit the store: http://localhost/muscap_store/
7. Admin panel: http://localhost/muscap_store/admin/ , login `admin@muscab.com` / `admin123`. **Change this password** in Store Settings.
8. Go to Admin > Manage Products > Edit and upload images for the starter products (or delete them and add your own).

Upload limits: if big images fail, raise `upload_max_filesize` and `post_max_size` in php.ini (defaults of 2M/8M work with this app's 2 MB limit per image).

## Security
password_hash/password_verify, PDO prepared statements, CSRF tokens on every POST form, session-protected admin, session ID regeneration on login, output escaping, image upload checks (real MIME type, size, random filenames) and PHP execution blocked in `uploads/` via `.htaccess`.

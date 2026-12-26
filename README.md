# GMET Office

Laravel 12 with Blade HTML, Bootstrap 5.3.8, Bootstrap Icons, CSS and plain JavaScript. The assets are bundled locally. No Node, React or npm setup is needed.

## See the design first

Extract the complete ZIP. Open **preview/index.html** in your browser and choose **Admin panel**. These HTML pages contain fictional records. Navigation and roster filters work offline. Forms and downloads require the Laravel application.

## Windows quick start

1. Install PHP 8.2 or newer (tested on PHP 8.4) and Composer 2. In PowerShell, check both with `php -v` and `composer --version`. Run `php --ini` to find the active PHP configuration. Enable SQLite, PDO SQLite, ZIP, fileinfo, mbstring, OpenSSL, XML, DOM and the usual Laravel extensions. Composer checks requirements.
2. Extract to a writable folder such as C:\Projects\GMET and open it in VS Code.
3. Run START_WINDOWS.bat from the extracted folder. The first launch downloads PHP dependencies through Composer, creates a local SQLite database and prompts for the first administrator. Password input is hidden. Use at least 12 characters. Keep the window open.
4. Open http://127.0.0.1:8000 and sign in. Visit http://127.0.0.1:8000/admin for the admin panel. Press Ctrl+C to stop. Reopen START_WINDOWS.bat to start again.

## Manual installation

For a new installation run these commands in the GMET folder. Keep the existing .env and application key when upgrading.

```sh
php -r "if (!file_exists('.env')) copy('.env.example', '.env');"
composer install
php artisan key:generate
php -r "if (!file_exists('database/database.sqlite')) touch('database/database.sqlite');"
php artisan migrate
php artisan gmet:admin
php artisan serve
```

For 10 MB uploads using the manual server, set upload_max_filesize=10M and post_max_size=12M or larger in php.ini. Restart PHP. The Windows launcher sets these limits for the local server.

### Optional MySQL

Enable pdo_mysql and create an empty database with a dedicated database account. Before migrating, replace the SQLite connection and uncomment or set these entries in .env. Use your own credentials.

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gmet
DB_USERNAME=gmet_app
DB_PASSWORD=replace_with_your_database_password
```

Run php artisan config:clear, php artisan migrate and php artisan gmet:admin once for the new database. Changing connections does not move existing data.

## Office workflow

- Under Admin panel, add employees by name, email, department and password. Share initial credentials privately. Staff can change passwords in My account. Saving someone else's profile signs them out. Inactive users cannot sign in.
- Select a date and click View, then Mark or Edit beside each name. Only admins can update attendance. The change history preserves earlier marks. CSV exports the full day. Select a person to see monthly attendance and task totals.
- The daily deadline defaults to 5 PM Pakistan time. Admins can change it. Staff can add or edit their own tasks through the deadline minute. Earlier days are read-only.
- Choose any date in a report week. Reports are indexed by Monday. Only the uploader and administrators may download the file. Uploading again keeps both versions.
- Employees can send leave requests, late arrivals and general messages. Admins review and reply in Messages. Update attendance separately after approving leave. Refresh the page to see new submissions.

## Source and testing

- resources/views contains the editable Blade HTML templates. management.blade.php is the admin panel. register.blade.php handles the daily register.
- public/office.css and public/office.js contain custom styling and browser logic. public/vendor holds Bootstrap assets and licenses.
- app/Http/Controllers and app/Http/Middleware contain server logic and role checks. routes/web.php maps URLs. database/migrations defines the schema.
- Run composer test after setup. Tests use an isolated in-memory SQLite database and synthetic user accounts. The preview is a snapshot and does not automatically update when templates change.

## Deployment

The local server is for development. For shared access deploy to a PHP host over HTTPS, serve only the public directory, set APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true and APP_URL to your HTTPS address. Keep .env, the database and storage/app/private outside the web root. Set the server timezone and clock accurately. Back up the database, application key and private reports. Restrict write permissions to storage and bootstrap/cache. Treat uploaded documents as untrusted and scan them before opening. This source release contains no live personnel data or secrets.

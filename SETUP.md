# Setup guide

## What you need
- PHP **8.2 or newer** with `pdo_mysql`, `mbstring` and `fileinfo` (`gd` is optional, for smaller car photos)
- MySQL or MariaDB
- Nothing else: no Composer, no Node

## Windows (XAMPP)
1. Install [XAMPP](https://www.apachefriends.org) with PHP 8.2 or newer into `C:\xampp`.
2. Open the **XAMPP Control Panel** and press **Start** next to **MySQL**. Apache is not needed.
3. Get the code: green **Code** button on GitHub > **Download ZIP** and unpack it, or:
   ```
   git clone https://github.com/hvbiballa/counter-booking.git
   ```
4. Double-click **`setup.bat`**. It asks a few questions (Enter accepts the suggestion), then creates the settings file, the database and your admin account.
   To look around with sample cars and a sample customer, open a terminal in the folder and run `setup.bat --demo` instead.
5. Double-click **`start.bat`** and open http://localhost:8000/staff/login

## Mac and Linux
1. Install PHP and MariaDB, for example:
   - Mac: `brew install php mariadb && brew services start mariadb`
   - Ubuntu/Debian: `sudo apt install php-cli php-mysql php-mbstring php-gd mariadb-server`
2. Create a database user (these systems usually don't let `root` log in without a password). Run `sudo mysql`, then:
   ```sql
   CREATE DATABASE counter_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'counter'@'localhost' IDENTIFIED BY 'choose-a-password';
   GRANT ALL PRIVILEGES ON counter_booking.* TO 'counter'@'localhost';
   ```
3. Get the code and set it up. When asked, use `localhost` as the server and the user and password from step 2.
   ```
   git clone https://github.com/hvbiballa/counter-booking.git
   cd counter-booking
   php tools/setup.php          # or: php tools/setup.php --demo
   php -S localhost:8000 router.php
   ```
4. Open http://localhost:8000/staff/login

## First steps in the app
1. **Cars > Add car**
2. **Settings > Brand and home page** and **Business details**
3. **Pricing**, and **Terms of use**: the text supplied is only an example. Change it to your own rules, including what it says about deposits and refunds.
4. **Settings > Login security**: require 2-step login for admins
5. **Settings > Online booking**, when you want customers to book themselves

## Put it on cPanel hosting
1. *MySQL Databases*: create a database and a user, and give the user **All Privileges** on it.
2. *Select PHP Version*: **8.2 or newer**, with the extensions above.
3. *File Manager*: upload the files to `public_html`. Turn on *Show Hidden Files* so the `.htaccess` files come along; they keep private folders private.
4. *Terminal*, in that folder: `php tools/setup.php`. Use the database from step 1 and your real address, e.g. `https://booking.example.com`.
   No Terminal? Copy `.env.example` to `.env` and fill it in, import `database/schema.sql` in phpMyAdmin, and ask your host to run the command for the admin account.
5. *SSL/TLS Status > Run AutoSSL*, then set `FORCE_HTTPS=true` in `.env`. Keep `APP_DEBUG=false`.
6. *Cron Jobs*, every 15 minutes (reminders, alerts, backups):
   ```
   /usr/local/bin/php /home/YOUR_USER/public_html/cron.php >/dev/null 2>&1
   ```
7. Check that `https://your-address/.env` shows *not found* or *forbidden*.

In a subfolder, e.g. `/booking`: set `APP_BASE_PATH=/booking` in `.env` and add `RewriteBase /booking/` under `RewriteEngine On` in `.htaccess`.

## Keep customer data private
The app stores names, IC/passport numbers and document photos.
- Never commit `.env`, `storage/` or a database export. `.gitignore` leaves them out; don't force them in.
- Better: keep uploads outside the website with `STORAGE_PATH=/home/YOUR_USER/counter-booking-storage` in `.env`.
- Download backups to a private place, not a shared folder.

## Tests
With MySQL running: `php tests/run.php` (on XAMPP: `C:\xampp\php\php.exe tests\run.php`). They create and delete their own databases and never use yours.
If your database user isn't `root` without a password, make `tests/.env.test` with `DB_HOST=`, `DB_USER=` and `DB_PASS=`. That user must be allowed to create databases.

## Problems
| You see | Do this |
|---|---|
| `Database connection failed` | Start MySQL. Check `DB_...` in `.env`. |
| `could not find driver` | Turn on `extension=pdo_mysql` in `php.ini`. |
| Port 8000 is in use | Use another one: `php -S localhost:8080 router.php` |
| *Not found* on every page (Apache) | Turn on `mod_rewrite` and allow `.htaccess` (`AllowOverride All`). |
| The only admin lost their 2-step phone | `php tools/turn-off-2-step.php USERNAME` |

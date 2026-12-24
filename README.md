# Counter Booking

Internal booking system for the car-rental kiosk. Plain PHP 8 + MySQL, mobile-friendly, built for cPanel shared hosting.

**New here? Follow [SETUP.md](SETUP.md)** (about 10 minutes on Windows, Mac or Linux).

## Features
- **Availability**: opens with no input needed.
  - *Right now* (collapsed, with counts): one line per car (free now and for how long, out and when it's back, overdue, waiting for pickup, in maintenance), with maintenance warnings.
  - *Timeline*: cars as rows (5 at a time with "Load more cars", or pick one car), bookings as blocks (Day / 3 days / Week). Tap a free gap to start a booking from that hour, or a block to open the booking. Shows overdue cars and the bookings they put at risk.
  - *Check a specific time*: pickup + duration lists free cars with the price, and highlights the slot on the timeline.
- **Bookings**: create, change (staff until the payment is recorded; admins at any time, with a choice for the price difference on a paid booking), check out (pickup mileage), check in (return mileage, customer rating, comments), cancel, no-show.
  - Double-booking is blocked. There is no buffer time between rentals.
  - Whole hours only. The return time is calculated from the duration.
  - Shows a warning (does not block) when the customer's license expires before the return date.
- **Pricing**: the cheapest combination of tiers that covers the booked hours (e.g. 9h → 10h package RM60, 16h → 24h package RM90, 33h → 24h + 10h RM150). Prices are locked into each booking.
  - **Price groups** (v2.1): every car is in a group (e.g. Economy, SUV) with its own packages, km included, late fee, extra km rates and hourly rate for extra time. When a booking moves to a car of another group, staff choose to keep the price or use the new car's price. Promo codes and busy days count for all cars.
- **Locations** (v2.1, off until you turn it on in *Settings → Locations*): each booking has a pickup and a drop-off place, from your list or an address staff type in. Staff confirm or correct them at hand-over and return. A car stays where it was last dropped off (an admin can correct it on the car's page), and staff are warned when a car has to be moved before its next pickup. Online customers collect the car where it is and choose the drop-off place from the list; a typed address is never shown on the public booking page. All places are free of charge.
- **Promo codes**: percent or fixed. Each code has a validity period (checked against the pickup date), an optional total-use limit and an optional per-customer limit. Cancelled bookings don't count as uses.
- **Payments**: cash, bank transfer or DuitNow with an optional proof upload, all at once or in parts (*Part paid*, with what is left). **Deposits** are kept apart from income; return them or use them for what the customer owes. **Refunds** (admin, with a reason) for the rental or extra charges.
- **Bookings list**: opens on *Active* (cars out now and today's pickups). *All* shows the latest 5 (or more if there are more active bookings) with a *Load all* button. A *Cancelled / no-show* filter.
- **Reports** (admin): money and bookings (with change vs the previous period), averages (booking value, rental length, returning customers, value lost to cancellations), *Busy weekdays* (calendar or per-weekday heatmap of average cars out, own period: all time / this month / last month / 3 months), bookings per day, rental lengths, how far ahead customers book, outcomes, cars, promos, customers and maintenance.
- **Chips (how it went)**: staff tap chips at hand-over (On-time pickup / Late pickup, Document issue) and at return — went well: On-time return, Clean car, Fuel topped up, Car in good condition, Polite / friendly, Great customer; problems: Late return, Dirty car, Low fuel (−1★), Smoking / smell, New damage, Traffic fine (saman), Lost key / item, Difficult customer (−2★). Opposite chips can't both be chosen. The star rating starts at 4★ and moves with the chips (good +1★); staff can still tap the stars. Changing chips later on the booking page moves the rating the same way. Chips show on the customer page and in reports.
- **Customers**: filters with counts (out now, pickup today, owes money, license expiring within 14 days, flagged, new this month), sorting, badges, notes. A customer is *flagged* (warning only) for 2+ no-shows, 2+ late returns (marked by staff), 2+ trips over the km allowance, or an average rating of 2★ or lower. The customer page shows warnings, history, ratings and comments; money spent, discounts and promo codes are admin-only.
- **Cars, staff**, and a **dashboard** showing pickups/returns due, overdue cars and unpaid bookings.

### Added in v1.7 (all free, all **off until you turn them on** in *Settings*)
- **Customer accounts** (`my/`): customers sign up once with their details, IC and license photos and a password, and log in with **phone number + password** (email optional). Then booking is just: pick a time and a car. In their account they see upcoming, current and past bookings (with price, payments and extra charges), cancel before pickup (if unpaid), pay early by QR, **ask for more time** on a current rental, open their rental agreement, edit contact details, change password, and upload a renewed license (this resets the document check).
  - Forgotten password: customers with an email get a link by email; others ask on WhatsApp and staff press *Send password reset link* on the customer page, which opens WhatsApp with a one-time link (valid 48 hours). The same button gives a past counter customer a link to set up their account.
  - Customers who booked before (counter or guest) tap *Booked with us before?* on the sign-up page and enter their phone number + the last 4 characters of their IC/passport. That only sends a request: staff approve it under *Online bookings → Needs action*, which makes a one-time link for the WhatsApp number on file. Nothing is shown or changed before that.
  - Changing a password logs out the account's other devices. Logins are rate-limited.
- **More time (extensions)**: staff see the request on the booking and under *Online bookings → Needs action*, then Approve (checks the car is free; each extra hour costs the hourly rate of the car's price group; unpaid rentals get a new price, paid rentals get an *Extension* extra charge) or Decline with a reason. The customer is emailed if they have an email.
- **Online booking** (`book.php`): logged-in customers skip the details form. **Returning guests** can fill it in automatically with their phone number + the last 4 characters of their IC/passport (3 wrong tries per phone, or 5 per connection, block it for 15 minutes); their documents on file are reused. **Guests** (no account) can still book: the customer picks a time and a free car, fills in their details (email is optional), uploads IC and license photos (skipped for returning customers whose copies are on file), and accepts the terms. **Payment never decides confirmation**: by default they pay when they return the car; paying early by DuitNow QR (with a screenshot) is optional. They get a private status link to follow the booking, pay early, cancel, or message you on WhatsApp.
  - Two modes in *Settings*: **Confirm verified customers instantly** (default) or **Staff approve every booking**.
  - A customer is **verified** once staff have checked their original IC/passport and license: tick the box at hand-over, or press *Mark as verified* on the customer page. New copies of the documents or a changed IC number reset it.
  - Instant confirmation needs: booked **from a customer account**, verified documents, and a license valid until the return. **Guest bookings always wait for staff**, as do new or unverified customers.
  - Returning customers are matched by IC + phone. Same IC with a different phone is never auto-linked: it waits for staff.
  - Flagged, owing or license-expiring customers are allowed; the reasons show on the request for staff. When staff approve a customer whose documents aren't verified, the booking is marked **Check before hand-over** and the document check box must be ticked before the car goes out.
  - Spam protection: a hidden field, max 5 requests per hour per device/IP, max 2 waiting per IC.
- **Online bookings page** for staff: Needs action (to approve, an early QR payment to check, or more time asked) / Confirmed automatically / Handled, with documents, review notes, Approve (pick a free car) and Decline (with reason).
- **Customer emails** (only to customers who gave an email): confirmation, pickup and return reminders, overdue notice, receipt, extra charges due, license expiry reminder.
- **Telegram alerts** to you/staff: new online booking, payment proof uploaded, overdue car, missed pickup, cash difference, daily summary, car documents expiring, optional daily backup file.
- **Ready WhatsApp messages** on each booking (confirmation, reminder, how to pay, receipt, extra charges).
- **Extra charges**:
  - *Extra km* (over the distance allowance): one rate for the first km over, another after that (RM0.60 for 50 km, then RM1, until you change it under *Pricing*). Added automatically at return; if it's missing, staff can add it from the booking page with one tap.
  - *Late return*: a rate for each full hour late (RM9 until you change it under *Pricing*; part hours are not counted). Can be added automatically at return (*Settings → Extra fees*, after the grace time) or by staff.
  - Staff add charges on the booking page by reason: **Saman (Summon)** (time, location and amount), **Late Return** (number of hours; the amount is worked out), or **Other** (reason and amount).
  - Any charge can be waived with a reason, and its payment recorded.
- **Weekday surcharge** (% per weekday of pickup, e.g. Saturday +20%), shown in the price and in the terms.
- **Condition photos** at hand-over and return, with an optional minimum number.
- **Printable rental agreement** for each booking, with the terms version the customer accepted.
- **Car documents and costs**: road tax and insurance expiry dates with warnings 30 days ahead; running costs per car (road tax, insurance, repairs, ...) and profit per car (admin).
- **Daily cash close**: the system shows the cash expected; a difference needs a note.
- **Backups**: a daily database backup (kept for the days you choose), and a copy of the uploaded files whenever they changed (the newest 2 are kept). *Back up now* makes both.
- **2-step login** with an authenticator app (Google Authenticator, Microsoft Authenticator, ...). An admin chooses in *Settings → Login security*: optional, required for admins, or required for everyone.

## Roles
| | Admin | Staff |
|---|---|---|
| Availability, bookings, customers, payments, cars | ✅ | ✅ |
| Pricing, promotions, staff accounts | ✅ | ❌ |
| Record maintenance (oil, tyres, other work) | ✅ | ✅ |
| Fix own maintenance records (within 24 hours) | ✅ | ✅ |
| Maintenance history, costs, editing others' records, deleting | ✅ | ❌ |
| Online bookings (approve, decline), verify a customer's IC and license, extra charges, photos, cash close | ✅ | ✅ |
| Waive a charge | ✅ | ✅ (reason required, logged) |
| Settings, backups, car running costs and profit, cash close history | ✅ | ❌ |
| Turn off someone else's 2-step login (lost phone), choose who must use it | ✅ | ❌ |
| Record payments and deposits, return a deposit | ✅ | ✅ |
| Refund a rental or extra charges | ✅ | ❌ |
| Send a customer a set-up / password reset link, approve or decline more time | ✅ | ✅ |

---

## Install
See **[SETUP.md](SETUP.md)**: on your PC, and on cPanel hosting.

### Turning on the v1.7 features (Settings, admin)
- **Business**: phone, WhatsApp, pickup address, and upload your **DuitNow QR** image plus the account details (bank, number, name).
- **Telegram**: in Telegram, talk to **@BotFather** → `/newbot` → copy the token into Settings. Send any message to the new bot (and add it to your staff group if you want), press **Find chat IDs**, keep the ones you want, save, then **Send test**.
- **Customer emails**: set the sender address to one on your domain (create it in cPanel → *Email Accounts*, e.g. `booking@yourdomain.com`), turn on, then **Send test email**.
- **Online booking**: choose the mode, notice time and limits, turn on, then share `https://yourdomain.com/book` (e.g. in your WhatsApp profile and Instagram bio).
- **Fees, weekday surcharge, photos, backups**: set the numbers; 0 means off.

### 2-step login
- *Settings → Login security* decides who must use it. People who don't have it yet are taken to *My account* the next time they open the app, so nobody is locked out.
- Set-up: scan the QR code with an authenticator app and type the 6-digit code.
- Lost phone: an admin opens **Staff → edit the user → Turn off 2-step login**. If the only admin is locked out, run `php tools/turn-off-2-step.php USERNAME` on the server, or in phpMyAdmin: `UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE username = 'YOUR_NAME';`
- A new password logs that person out on every other device.

## Updating a live site
When an update adds database changes, it ships a `database/migrate-*.sql` file.
Run each one **once** in phpMyAdmin (select the database, then **Import**) before or right after uploading the new files.
- `migrate-v2.0.sql` adds part payments, deposits, refunds, account requests and login control. **Make a backup first, then run it once only**, together with uploading the new files (v2.0 needs it, and older versions don't know the new payment types). v2.0 moved nearly all files: delete the old `.php` files and folders first, but keep `.env` and `storage/`.
- `migrate-v2.1.sql` adds price groups and locations. Backup first, then run it once, together with the new files. All cars start in one group with the prices you have now. The rate for extra time starts at the price per hour of your shortest package: check it under *Pricing*. Terms you edited yourself may still say that prices are the same for every car; the Pricing page tells you.
- A **new** install only needs `schema.sql`; it already includes everything.

## Brand and customer pages (v1.9)
- *Settings → Brand and home page*: business name, logo, one brand colour, home page photo, headline, text, about us. *Business details*: phone, WhatsApp, pickup location, opening hours, map link, email, Instagram, Facebook. Nothing about the business is fixed in the code.
- The shades for buttons, text and backgrounds are worked out from the brand colour so text stays readable (`app/View/brand.php`).
- Customer pages use `assets/site.css`, `assets/site.js` and `views/layout/public_header.php` / `public_footer.php`. Staff pages use `assets/app.css` with the same fonts and brand colour (v1.10); status colours never follow the brand. Set `$wide = true` before the header for a wide page. After adding an icon to a customer page, run `tools/mkicons.py`.
- Km included follow the hours booked (in proportion between tiers; longer rentals get the longest tier's km for each full block plus the hours left over). The shortest tier is the shortest rental.

## Addresses
Every request goes through `router.php` (Apache does this with `.htaccess`; needs **mod_rewrite**, which cPanel has). Only the pages listed in `app/routes.php` can be opened; everything else (internal files, `.env`, uploads folder, tools) gives *Not found*. Old `.php` links (in WhatsApp messages, emails, bookmarks) redirect to the new address.

| Who | Address |
|---|---|
| Visitors | `/` (home page), `/book`, `/booking/<link code>`, `/terms`, `/login`, `/signup`, `/forgot-password` |
| Customers | `/account`, `/account/bookings/<reference>`, `/account/bookings/<reference>/agreement`, `/account/profile` |
| Counter staff | `/staff` (dashboard), `/staff/login`, `/staff/bookings`, `/staff/bookings/12`, `/staff/online`, `/staff/customers`, `/staff/cars`, `/staff/payments`, `/staff/cash` |
| Admin only | `/admin/reports`, `/admin/pricing`, `/admin/promotions`, `/admin/team`, `/admin/settings`, `/admin/terms`, `/admin/activity`, `/admin/cars/new`, … Staff who open one get *Not found*. |

- Customers see a **booking reference** like `K7Q2M9AB` (in their links, pages, emails and WhatsApp messages), never the running booking number, so they can't change a number in the address bar to look at other bookings (they'd get *Not found* anyway). Staff see both on the booking page (`#12 · Ref K7Q2M9AB`) and can search bookings by either.
- In a subfolder (`APP_BASE_PATH=/booking`), add `RewriteBase /booking/` under `RewriteEngine On` in `.htaccess`.
- On your PC the start scripts run `php -S ... router.php`, which does the same as `.htaccess`.

## How the code is organised
A request goes through these layers, each with one job:

```
router.php          every request; looks up the address in app/routes.php
app/
  bootstrap.php     settings, session, security headers, loads the rest
  Controllers/      one class per page: reads the form, checks permission, calls the code below, shows a view
  Services/         the business rules: prices, availability, handover, payments, extensions, reminders, backups
  Repositories/     the SQL for pages, one class per subject (BookingRepository, CarRepository, ...)
  Support/          small tools: database, uploads, forms, settings, 2-step codes, .tar files
  View/             helpers that build pieces of HTML
views/              the HTML of each page, no database access
assets/             CSS, JavaScript, fonts
config/             reads .env
database/           schema.sql and the upgrades (migrate-*.sql)
storage/            uploads and backups (never served directly)
tests/              automatic tests
cron.php            scheduled tasks
```

Where to change something:
- **A rule** (who may, how much, when): `app/Services`. Money always goes through `app/Services/payments.php`, never straight into the `payments` table.
- **How a page looks**: `views/`, same name as the page.
- **A new page**: a line in `app/routes.php`, a controller, a view.

Uploads and backups can be kept outside the website with `STORAGE_PATH=/home/USER/counter-booking-storage` in `.env` (safer).

## Tests
```
C:\xampp\php\php.exe tests\run.php
```
Takes about 15 seconds. Run it after every change and before uploading. The tests make their own empty databases (`counter_booking_v2_test_...`) and delete them; real data is never used. They cover money, price groups, locations, extensions, overdue cars, handover, promo codes, logins, 2-step login, account requests, the database upgrades and backups, through the real pages.

## Notes
- **Customer pages** (booking, status, sign-up, account) are tuned for phones: 3-step booking with a progress bar, errors shown under each field, photos shrunk in the browser before upload (a 12 MB phone photo becomes about 1 MB), password show/hide, and a bottom tab bar when logged in.
  - They load a small icon set (`assets/vendor/bootstrap-icons/bootstrap-icons-public.css`, about 7 KB instead of 215 KB). If you add a new `bi-...` icon to a customer page, rebuild it: `pip install fonttools brotli`, then `python tools/mkicons.py`.
  - They send a strict Content-Security-Policy (no inline scripts, nothing loaded from other sites). Put any new script for these pages in `assets/app.js`.
  - Password reset links are moved out of the address bar right after opening. Customer passwords can't be common ones or contain the phone/IC number.
  - Car photos on the booking page are served as small thumbnails (`file.php?...&w=160`, made once with PHP's GD and cached in `storage/thumbs`).
- `.htaccess` turns on compression and browser caching for CSS, JS and fonts on Apache. After changing `assets/app.css` or `assets/app.js`, bump `APP_VERSION` in `app/bootstrap.php` so browsers fetch the new file.
- Staff accounts, cars and promos are deactivated/retired rather than deleted, because bookings reference them.
- Staff can edit a booking until it is paid; admins can edit it later too. Prices are recalculated when it is edited.
- Handover is refused when the car is in maintenance, still out, or booked by someone else before this booking's return. An overdue car can't be booked online for the next 24 hours.
- Times are handled in Malaysia time (`Asia/Kuala_Lumpur`).
- Security: CSRF tokens on all forms, prepared statements, hashed passwords, uploads checked by file content, and `.htaccess` blocks web access to private folders.
  - The local PHP server ignores `.htaccess`. That's fine on your PC, and Apache on cPanel enforces it.
- Bootstrap, the icons and the fonts are stored in `assets/vendor`, so pages don't depend on a CDN.

## License
[MIT](LICENSE). Bootstrap, the icons, the fonts and the QR code script in `assets/vendor` keep their own licenses.

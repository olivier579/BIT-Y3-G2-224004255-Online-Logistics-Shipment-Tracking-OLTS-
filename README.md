[README.md](https://github.com/user-attachments/files/35672981/README.md)
# OLTS: Online Logistics & Shipment Tracking

A web application where client companies create and track shipments, and staff manage clients,
shipments and status updates. Built with PHP (PDO), MySQL, HTML5, CSS3 and JavaScript for the
Day 1 to Day 10 course project. No PHP, CSS or JavaScript frameworks or libraries are used; all code and styling are
written for this project.

# Contents
1. Requirements
2. Setup steps
3. Database credentials
4. Demo accounts
5. Routes
6. Project structure
7. Security summary
8. Test evidence
9. Known limits

# 1. Requirements
- XAMPP with PHP 8.1 or newer and MySQL / MariaDB
- A modern browser (Chrome, Firefox or Edge)

# 2. Setup steps
1. Copy the `olts` folder to `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Copy `config/config.example.php` to `config/config.php`. The new name must be exactly `config.php`.
4. Open phpMyAdmin (`http://localhost/phpmyadmin`). In the Import tab, import `database/schema.sql`, then `database/seed.sql`.
5. Open `http://localhost/olts/public/`.

If the page shows "Configuration file missing", `config/config.php` is not named correctly.
If it shows "Could not reach the database", check that MySQL is running and both SQL files were imported.

# 3. Database credentials
- Credentials live only in `config/config.php`. This folder is outside the web-visible `public/` folder,
  and the file is listed in `.gitignore`, so it is never committed to GitHub.
- `config/config.example.php` is the committed template. It shows the keys without real secrets.
- Default values for XAMPP:

| Key | Value |
|---|---|
| host | 127.0.0.1 |
| name | olts_db |
| user | root |
| pass | (empty) |

Change `user` and `pass` in `config/config.php` if your MySQL server uses different credentials.
Optional keys in the `app` section: `debug` (set to `false` before submitting), `show_reset_link`
(development only: shows the password reset link on screen because XAMPP cannot send email) and `mail_from`.

# 4. Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin (username `staff_admin`) | staff@olts.test | Staff@12345 |
| Staff (username `field_staff`) | operator@olts.test | Staff@12345 |
| Client | amani@olts.test | Client@12345 |
| Client | kigali@olts.test | Client@12345 |

Public registration only creates clients. Staff and admin accounts are created by an administrator on the
**Accounts** page (or in `seed.sql`). Change these demo passwords before any real use.

Roles: a **client** sees only their own shipments; **staff** manage clients, shipments and status updates;
an **admin** can do everything staff can, manage staff/admin accounts (at most 5 admins) and fully delete
a client or shipment together with its history.

## 5. Routes
All pages go through the front controller `public/index.php`, which only runs pages listed in its
route whitelist. Open them as `http://localhost/olts/public/index.php?page=<page>`.

| Page | Who may use it | Methods | Purpose |
|---|---|---|---|
| `home` | Everyone | GET | Landing page |
| `login` | Visitors | GET, POST | Log in |
| `register` | Visitors | GET, POST | Create a client account |
| `logout` | Logged-in users | POST | Log out |
| `forgot_password` | Visitors | GET, POST | Ask for a password reset link |
| `reset_password` | Visitors with a valid link | GET, POST | Choose a new password |
| `client_dashboard` | Client | GET | Own shipments |
| `staff_dashboard` | Staff | GET | Totals, exceptions, latest shipments |
| `shipment_new` | Client | GET, POST | Create a shipment |
| `shipment_show` | Client (own), Staff | GET | Shipment detail and history |
| `track` | Client (own), Staff | GET | Track by tracking number |
| `staff_clients` | Staff | GET | List and search clients |
| `staff_client_new` | Staff | GET, POST | Create a client |
| `staff_client_show` | Staff | GET | View a client |
| `staff_client_edit` | Staff | GET, POST | Edit a client |
| `staff_client_delete` | Staff | POST | Delete a client (rules apply) |
| `staff_shipments` | Staff | GET | List, search and filter shipments |
| `staff_shipment_new` | Staff | GET, POST | Create a shipment for a client |
| `staff_shipment_edit` | Staff | GET, POST | Edit a shipment |
| `staff_shipment_delete` | Staff | POST | Delete a mistaken shipment |
| `staff_shipment_update` | Staff | POST | Add a status update |
| `account_profile` | Staff, Admin | GET | Own account page (username, email, role) |
| `profile_picture_upload` | Any logged-in user | POST | Upload or replace own profile picture (JPG/PNG/WebP, max 2 MB) |
| `profile_picture_remove` | Any logged-in user | POST | Remove own profile picture |
| `client_profile` | Client | GET, POST | View and edit own details (company, contact, phone, email) |
| `client_password` | Client | POST | Change own password (needs the current password) |
| `proof_save` | Staff | POST | Record or update proof of delivery (received by, note, photo) for a Delivered shipment |
| `proof_download` | Staff, owner client | GET | Download the proof of delivery as a PDF file |
| `proof_photo` | Staff, owner client | GET | Show the delivery photo after a permission check |
| `staff_shipment_export` | Staff | GET | Download the filtered shipment list as a CSV file (max 5000 rows) |
| `admin_users` | Admin | GET | List staff and admin accounts |
| `admin_user_create` | Admin | POST | Create a staff or admin account |
| `admin_user_role` | Admin | POST | Change a staff/admin role (not your own) |
| `admin_user_delete` | Admin | POST | Delete a staff/admin account |
| `admin_client_delete` | Admin | POST | Delete a client with all shipments and history (type the company name to confirm) |
| `admin_shipment_delete` | Admin | POST | Delete any shipment with its history (type the tracking number to confirm) |

JSON endpoint: `GET public/api/search_shipments.php?q=<text>` (login required; clients see only their own
shipments, staff see all; 1 to 50 characters; at most 10 results).

# 6. Project structure
```
olts/
  config/        config.example.php (template), config.php (private, ignored by Git)
  app/
    init.php       startup: autoloader, time zone, errors, session
    core/          Database, Auth, Csrf, Validator, Flash, View, helpers
    models/        User, Client, Shipment, ShipmentUpdate, ShipmentSearch, PasswordReset, TeamAccount, AdminTools, DeliveryProof
    controllers/   Page, Auth, PasswordReset, Dashboard, Shipment, StaffClient, StaffShipment, Admin, Profile, Avatar, Proof
    views/         layout/, pages/, auth/, client/, shipments/, partials/, staff/, admin/
  public/        index.php (front controller), api/, assets/css, assets/js
  database/      schema.sql, seed.sql
  docs/          test plan and demo walkthrough
```
Only the `public/` folder is meant to be served by the web server.

# 7. Security summary
- Passwords use `password_hash()` and `password_verify()`; the session ID is regenerated at login and destroyed at logout.
- Passwords need 8 to 72 characters with a letter, a number and a symbol.
- PDO prepared statements everywhere (emulation off); wildcard characters in searches are escaped.
- All output is escaped with `htmlspecialchars()`; the JavaScript search uses `textContent`.
- A CSRF token is required on every POST form and is checked with `hash_equals()`.
- Role and ownership checks happen on the server; the ownership rule is inside the SQL itself.
- Data is changed with POST only. GET never changes or deletes data.
- Error pages show a safe message; technical details go to the server log.
- Password reset tokens are stored only as a SHA-256 hash, work once, and expire after 30 minutes.

- Three roles (client, staff, admin) are enforced on the server for every page. Admin-only actions need the admin
  role, a CSRF token and, for full deletions, typing the exact company name or tracking number.
- Admins cannot change their own role, and the system never has more than 5 admins.

Deletion rules (staff): a client with shipments or a login cannot be deleted; a shipment can be deleted only if it is
still Pending with its single automatic history row; history entries are never edited or deleted.
An admin may delete any client or shipment, together with its history, after typing the confirmation text.

# 8. Test evidence
The test plan is in `docs/TEST_PLAN.md`: 22 original cases plus 38 cases (T23 to T60) for the admin role, the
client form, the CSV export, the client profile, the profile picture and the proof of delivery. The "Actual result" column of T23 to T60 is filled in by whoever runs them. Screenshots are in
`docs/screenshots/`. The 2–3 minute demo script is in `docs/DEMO_GUIDE.md`.
# 9. Known limits
- Staff and admin accounts are created by an administrator (Accounts page); there is no self-registration for them.
- Real email delivery needs a mail server; without one, the reset link is shown on screen in development mode.
- No limit on failed login attempts, no profile editing, no email verification at registration.
- `shipments.status` is a cached copy of the newest update. The update and cached status are written together in one transaction; this controlled redundancy supports quick status listings and must stay synchronized. For strict 3NF, derive current status from the latest `shipment_updates` row instead.

## Profile pictures (setup note)

Users can upload a profile picture (JPG, PNG or WebP, up to 2 MB). Files are saved in `public/uploads/avatars/`
with a random name; only the file name is stored in `users.profile_picture`. The folder has its own `.htaccess`
that blocks scripts. If your database already exists, run `database/migration_profile_picture.sql` once in
phpMyAdmin; a fresh import of `schema.sql` already includes the column.

## Proof of delivery (setup note)

When a shipment is Delivered, staff can record who received it, a short note and an optional photo
(JPG, PNG or WebP, up to 2 MB). The owner client and staff see it on the shipment page. Photos are saved in
`storage/proofs/`, outside the public folder, with a random name, and are sent by `index.php?page=proof_photo`
only after a permission check. Staff and the owner client can download the proof as a PDF receipt
(`proof_download`, generated by `SimplePdf`/`ProofPdf`, no library needed) or download the photo itself. If your database already exists, run `database/migration_delivery_proof.sql`
once in phpMyAdmin; a fresh import of `schema.sql` already includes the `delivery_proofs` table.

c:\xampp\htdocs\olts\docs\screenshot\admin dashboard.png
c:\xampp\htdocs\olts\docs\screenshot\staff manage delivery.png c:\xampp\htdocs\olts\docs\screenshot\admin manage shipment.png c:\xampp\htdocs\olts\docs\screenshot\admin register new client.png c:\xampp\htdocs\olts\docs\screenshot\admin update and manage shipment.png c:\xampp\htdocs\olts\docs\screenshot\admin view and search client.png c:\xampp\htdocs\olts\docs\screenshot\cleint new shipment.png c:\xampp\htdocs\olts\docs\screenshot\client  newshipment.png c:\xampp\htdocs\olts\docs\screenshot\client dashboard.png c:\xampp\htdocs\olts\docs\screenshot\login and landing page.png c:\xampp\htdocs\olts\docs\screenshot\login page with show password.png c:\xampp\htdocs\olts\docs\screenshot\phpMyAdmin.png c:\xampp\htdocs\olts\docs\screenshot\register refuse with invalid email.png c:\xampp\htdocs\olts\docs\screenshot\staff edit shipment.png

# PETMATCH

PETMATCH is a small PHP web application for registering, listing and managing pets available for adoption. It provides a straightforward interface for users to register and log in, and for authenticated users to create, edit and delete pet records. The project is intended as a compact example of a CRUD web app using plain PHP, basic routing, and a SQLite database.

## Key Features

- **User registration and authentication**: registration and login flows with session-based authentication.
- **Pet management (CRUD)**: create, read, update and delete pet entries using simple forms.
- **Dashboard**: a user dashboard that summarizes pets belonging to the logged-in user.
- **Client-side and server-side validation**: basic JavaScript validations and server-side checks to protect data integrity.

## Technology Stack

- **PHP** (compatible with PHP 7.4+ and newer)
- **SQLite**
- **Plain HTML/CSS/JS** for front-end (no build step required)
- Lightweight, dependency-free — runs on any LAMP/WAMP/MAMP stack or a local PHP built-in server.

## Installation

1. Clone or copy the repository to your web root.
2. Create a MySQL database for the project.
3. Import the database schema: open `database/db.sql` and import it into your DB server.
4. Copy `config.php` and set your database credentials and base URL.
5. Ensure the web server user has write access where required (if you later add file uploads).

Example commands (MySQL):

```bash
mysql -u your_user -p your_database < database/db.sql
```

To run with the PHP built-in server for local development:

```bash
php -S localhost:8000
# then open http://localhost:8000 in your browser
```

## Configuration

- `config.php`: central configuration file for DB connection and application settings. Update DB host, name, username and password here.

## Database

- The initial schema and sample table definitions are in [database/db.sql](database/db.sql).
- There's a small helper in `database/check_schema.php` to validate the expected tables and fields.

## Project Structure

- **`index.php`** — Public landing / pet listing page.
- **`register.php`**, **`login.php`**, **`logout.php`** — Authentication flows.
- **`dashboard.php`** — User dashboard with personal pet list and actions.
- **`create_pet.php`**, **`edit_pet.php`**, **`delete_pet.php`** — Pet management endpoints.
- **`config.php`** — Database and app configuration (update with your credentials).
- **`includes/header.php`** — Shared header and navigation markup included across pages.
- **`css/`** — Stylesheets (`login.css`, `styles.css`).
- **`js/`** — Client-side scripts: `validaciones.js`, `confirmaciones.js`, `raza.js`.
- **`database/`** — DB schema and helpers (`db.sql`, `check_schema.php`).
- **`imgs/`** — Static images used by the app.

## How It Works (high-level)

- Requests land on the appropriate PHP page (e.g., `create_pet.php`) which includes `config.php` and shared UI from `includes/header.php`.
- Authentication is session-based: after successful `login.php` the user ID is stored in `$_SESSION`, and pages check that session to allow protected actions (create/edit/delete).
- Forms are validated both client-side (in `js/`) and server-side before database operations. SQL operations use parameterized queries where possible (review the code to enforce prepared statements if not already used).

## Security Notes

- Always run the application behind HTTPS in production.
- Sanitize and validate all inputs server-side.
- Use prepared statements / parameterized queries to prevent SQL injection.
- Implement proper password hashing (`password_hash()` / `password_verify()` in PHP).
- Consider adding CSRF tokens for form submissions to prevent CSRF attacks.

## Development Notes

- The app is intentionally minimal and uses no frameworks. This makes it easy to read and modify but also means many features (role-based access control, file uploads, image handling, extensive validation) are left intentionally simple.
- If you plan to extend the project, consider introducing an autoloader, a lightweight router, and a template system or micro-framework.

## Tests & Validation

- There are no automated tests included. For local verification:
	- Confirm the DB is imported successfully.
	- Start a local PHP server and walk through registration, login, create/edit/delete pet flows.

## Contribution

- Fork the repository and open a PR with a clear description of changes.
- Keep changes focused and include any migration steps for DB changes.
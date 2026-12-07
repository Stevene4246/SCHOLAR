# EVSU ScholarHub

EVSU ScholarHub is a scholarship portal with a PHP frontend and a FastAPI backend. Students sign in with Google using a verified `@evsu.edu.ph` account, maintain an academic profile, browse scholarships, open optional official opportunity/application links, submit applications with private supporting documents, and track status updates. Administrators manage scholarships and student accounts, add an optional external link to each scholarship, review applications, send manually targeted announcements, and inspect email delivery history.

## Requirements

- XAMPP (Apache and MySQL) or PHP 8.0+ and MySQL/MariaDB
- Python 3.10+
- A Google OAuth web client ID with `http://localhost` and/or your deployment origin authorized
- Optional SMTP account for sending email notifications

Install dependencies from the project directory:

```powershell
py -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
```

## Configure Google Sign-In

Create a Google OAuth client ID for a web application. Add the origin that serves the PHP page (for the XAMPP URL below, `http://localhost`) to its authorized JavaScript origins. Set the client ID in the PowerShell terminal that will run FastAPI:

```powershell
$env:GOOGLE_CLIENT_ID = "your-google-oauth-client-id"
```

Students use the Google sign-in button and must have a verified `@evsu.edu.ph` address. ScholarHub never asks students for their Google password. They can optionally enable Google Authenticator as an additional ScholarHub sign-in step.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. In a PowerShell terminal, go to the project root and configure the first administrator and Google OAuth client:

   ```powershell
   Set-Location C:\xampp\htdocs\student_system
   .\.venv\Scripts\Activate.ps1
   $env:GOOGLE_CLIENT_ID = "your-google-oauth-client-id"
   $env:INITIAL_ADMIN_EMAIL = "admin@evsu.edu.ph"
   $env:INITIAL_ADMIN_PASSWORD = "use-a-unique-strong-password"
   python -m uvicorn main:app --reload --host 127.0.0.1 --port 8000
   ```

   On first startup, ScholarHub creates the separate `evsu_scholarhub` MySQL database if it does not exist, creates the tables and sample scholarships, and provisions the initial admin if no admin account already exists. The default MySQL connection is `root` with no password on `localhost:3306`; set `DATABASE_URL` if your XAMPP MySQL credentials or port differ.

3. Open <http://localhost/student_system/public/> in a browser.

The existing `students.db` SQLite file is not used or modified by the default MySQL configuration. To run tests, use `python -m pytest -q`; the test suite uses a temporary in-memory SQLite database.

## Local development without MySQL

To use SQLite for development, set `DATABASE_URL` in the same terminal before starting the API:

```powershell
$env:DATABASE_URL = "sqlite:///./scholarhub-dev.sqlite3"
$env:GOOGLE_CLIENT_ID = "your-google-oauth-client-id"
python -m uvicorn main:app --reload --host 127.0.0.1 --port 8000
```

Run the PHP built-in server in a second terminal:

```powershell
$env:SCHOLARHUB_API_URL = "http://127.0.0.1:8000"
php -S 127.0.0.1:8080 -t public
```

Then open <http://127.0.0.1:8080/>.

## Admin and email setup

- The initial admin is created only when the database has no admin account and both `INITIAL_ADMIN_EMAIL` and `INITIAL_ADMIN_PASSWORD` are set. No default administrator password is provided. Keep credentials out of source control and chat.
- Configure email in the API process environment. `SMTP_HOST` is required; optional settings are `SMTP_PORT` (default `587`), `SMTP_SECURITY` (`starttls`, `ssl`, or `none`), `SMTP_USER`, `SMTP_PASS`, and `SMTP_FROM`. The sender address uses `SMTP_USER` or `SMTP_FROM`.
- For Gmail, use `smtp.gmail.com`, port `587`, `starttls`, and a Google App Password. Do not use the account's normal password. Generic SMTP providers are supported as well.
- Application review and announcements are saved in ScholarHub and the delivery outcome is logged. Students receive in-app notifications even when SMTP is unavailable.
- Administrators choose announcement recipients manually. Scholarship recommendations do not automatically determine or approve eligibility.

## Documents and privacy

Uploaded application files are restricted to PDF, JPG, and PNG, up to 10 MiB per file and five files per application. Files are stored outside the project/web root (by default under the current user's `.scholarhub\uploads` directory) and downloads require an authenticated student owner or administrator. To choose another private local path, set `UPLOAD_DIR` before starting the API.

## Verification

```powershell
.\.venv\Scripts\Activate.ps1
python -m pytest -q
```

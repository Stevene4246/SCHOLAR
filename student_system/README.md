# EVSU ScholarHub

EVSU ScholarHub is a scholarship portal with a PHP frontend and a FastAPI backend. Students sign in with Google or their ScholarHub password using a verified `@evsu.edu.ph` account, maintain an academic profile, browse scholarships, open optional official opportunity/application links, submit applications with private supporting documents, and track status updates. Administrators manage scholarships and student accounts, add an optional external link to each scholarship, review applications, send manually targeted announcements, and inspect email delivery history.

## Requirements

- XAMPP (Apache and MySQL) or PHP 8.0+ and MySQL/MariaDB
- Python 3.10+
- A Google OAuth web client ID with the local website origin authorized
- Optional SMTP account for sending email notifications

On each device, open PowerShell in the `student_system` project folder and create a fresh virtual environment. Do not copy the `.venv` folder from another computer; installed Python packages are specific to that device:

```powershell
py -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Set the environment values in `.env`, especially `GOOGLE_CLIENT_ID`, `SCHOLARHUB_FRONTEND_URL`, and `INITIAL_ADMIN_PASSWORD`. Keep `.env` private; it is excluded from Git. `google-auth` is installed from `requirements.txt` and is required by the backend. If you transfer the project through Git, transfer your private `.env` separately or create it from `.env.example` on the new device.

## Configure Google Sign-In

Create a Google OAuth client ID for a web application. In Google Cloud Console, add the exact origin serving the PHP page to **Authorized JavaScript origins**. For XAMPP, use `http://localhost` (no path); for the PHP development server below, also add `http://127.0.0.1:8080`. Google will reject sign-in if the client ID is missing or the current origin is not authorized. Google sign-in requires this client ID; password sign-in remains available without it.

Students can sign in with Google or their ScholarHub password and must use a verified `@evsu.edu.ph` address. ScholarHub never asks students for their Google password.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. In PowerShell, go to the project folder. Replace the path below if you extracted the project somewhere else:

   ```powershell
   Set-Location C:\xampp\htdocs\SCHOLAR\student_system
   .\.venv\Scripts\Activate.ps1
   python -m uvicorn main:app --env-file .env --reload --host 127.0.0.1 --port 8000
   ```

   On first startup, ScholarHub creates the separate `evsu_scholarhub` MySQL database if it does not exist, creates the tables and sample scholarships, and provisions the initial admin if no admin account already exists. The example database URL assumes XAMPP MySQL uses `root` with no password on `localhost:3306`; update `DATABASE_URL` in `.env` if your MySQL credentials or port differ.

3. Open <http://localhost/SCHOLAR/student_system/public/> in a browser if you used the example folder path. If your project is in another folder under `htdocs`, open that folder's `/public/` URL and update `SCHOLARHUB_FRONTEND_URL` in `.env` to match.

The existing `students.db` SQLite file is not used or modified by the default MySQL configuration. To run tests, use `python -m pytest -q`; the test suite uses a temporary in-memory SQLite database.

## Local development without MySQL

To use SQLite for development, change `DATABASE_URL` in `.env` to `sqlite:///./scholarhub-dev.sqlite3`, then start the API with the same `--env-file .env` option:

```powershell
Set-Location C:\xampp\htdocs\SCHOLAR\student_system
.\.venv\Scripts\Activate.ps1
python -m uvicorn main:app --env-file .env --reload --host 127.0.0.1 --port 8000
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

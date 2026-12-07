import base64
import hashlib
import hmac
import io
import logging
import os
import secrets
import smtplib
import uuid
from contextlib import asynccontextmanager
from datetime import date, datetime, timedelta
from email.message import EmailMessage
from pathlib import Path

import pyotp
import qrcode
from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, UploadFile, status
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import FileResponse, RedirectResponse
from google.auth.exceptions import GoogleAuthError
from google.auth.transport.requests import Request as GoogleRequest
from google.oauth2 import id_token
from sqlalchemy import case, func, or_, select
from sqlalchemy.exc import SQLAlchemyError
from sqlalchemy.orm import Session, selectinload

import models
import schemas
from database import SessionLocal, get_db, init_db

logger = logging.getLogger(__name__)
GOOGLE_CLIENT_ID = os.getenv("GOOGLE_CLIENT_ID", "").strip()
UPLOAD_DIR = Path(os.getenv("UPLOAD_DIR", str(Path.home() / ".scholarhub" / "uploads"))).expanduser().resolve()
MAX_DOCUMENT_BYTES = 10 * 1024 * 1024
MAX_DOCUMENTS_PER_APPLICATION = 5
MAX_GWA = 5
MIN_GWA = 1
ALLOWED_DOCUMENTS = {
    ".pdf": ("application/pdf", lambda data: data.startswith(b"%PDF-")),
    ".jpg": ("image/jpeg", lambda data: data.startswith(b"\xff\xd8\xff")),
    ".jpeg": ("image/jpeg", lambda data: data.startswith(b"\xff\xd8\xff")),
    ".png": ("image/png", lambda data: data.startswith(b"\x89PNG\r\n\x1a\n")),
}


def hash_password(password: str) -> str:
    salt = secrets.token_hex(16)
    digest = hashlib.pbkdf2_hmac("sha256", password.encode(), salt.encode(), 100_000).hex()
    return f"{salt}${digest}"


def verify_password(password: str, stored_hash: str | None) -> bool:
    if not stored_hash:
        return False
    try:
        salt, expected = stored_hash.split("$", 1)
    except ValueError:
        return False
    digest = hashlib.pbkdf2_hmac("sha256", password.encode(), salt.encode(), 100_000).hex()
    return hmac.compare_digest(digest, expected)


def get_current_user(
    authorization: str | None = Header(default=None),
    db: Session = Depends(get_db),
) -> models.User:
    if not authorization or not authorization.startswith("Bearer "):
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="Authentication required.")
    token = authorization.split(" ", 1)[1].strip()
    user = db.scalar(select(models.User).where(models.User.session_token == token))
    if not user or not user.is_active:
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="Invalid or expired session.")
    return user


def require_client(user: models.User = Depends(get_current_user)) -> models.User:
    if user.role != "client":
        raise HTTPException(status_code=status.HTTP_403_FORBIDDEN, detail="Student access required.")
    return user


def require_admin(user: models.User = Depends(get_current_user)) -> models.User:
    if user.role != "admin":
        raise HTTPException(status_code=status.HTTP_403_FORBIDDEN, detail="Administrator access required.")
    return user


def send_email_notification(to_email: str, subject: str, body: str) -> str:
    smtp_host = os.getenv("SMTP_HOST", "").strip()
    smtp_user = os.getenv("SMTP_USER", "").strip()
    smtp_pass = os.getenv("SMTP_PASS", "")
    if not smtp_host:
        return "Not sent: SMTP_HOST is not configured"

    try:
        smtp_port = int(os.getenv("SMTP_PORT", "587"))
        security = os.getenv("SMTP_SECURITY", "starttls").strip().lower()
        if security not in {"starttls", "ssl", "none"}:
            return "Not sent: SMTP_SECURITY must be starttls, ssl, or none"

        message = EmailMessage()
        message["Subject"] = subject
        message["From"] = smtp_user or os.getenv("SMTP_FROM", "")
        message["To"] = to_email
        message.set_content(body)

        if security == "ssl":
            smtp_class = smtplib.SMTP_SSL
            with smtp_class(smtp_host, smtp_port, timeout=20) as server:
                if smtp_user:
                    server.login(smtp_user, smtp_pass)
                server.send_message(message)
        else:
            with smtplib.SMTP(smtp_host, smtp_port, timeout=20) as server:
                if security == "starttls":
                    server.starttls()
                if smtp_user:
                    server.login(smtp_user, smtp_pass)
                server.send_message(message)
        return "Sent"
    except (OSError, smtplib.SMTPException, TimeoutError, ValueError) as exc:
        logger.error("SMTP delivery failed: %s", exc)
        return f"Failed: {exc}"


def add_notification(
    db: Session,
    student: models.User,
    category: str,
    subject: str,
    message: str,
    application: models.Application | None = None,
    scholarship: models.Scholarship | None = None,
) -> models.Notification:
    notification = models.Notification(
        user_id=student.id,
        application_id=application.id if application else None,
        scholarship_id=scholarship.id if scholarship else None,
        category=category,
        subject=subject,
        message=message,
    )
    db.add(notification)
    db.flush()

    delivery_status = send_email_notification(student.email, subject, message)
    db.add(
        models.NotificationLog(
            notification_id=notification.id,
            application_id=application.id if application else None,
            recipient_email=student.email,
            subject=subject,
            message=message,
            delivery_status=delivery_status,
        )
    )
    return notification


def ensure_private_upload_dir() -> None:
    project_dir = Path(__file__).resolve().parent
    if UPLOAD_DIR == project_dir or project_dir in UPLOAD_DIR.parents:
        raise RuntimeError("UPLOAD_DIR must be outside the project/web root.")
    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)


def seed_initial_data() -> None:
    db = SessionLocal()
    try:
        admin = db.scalar(select(models.User).where(models.User.role == "admin").limit(1))
        if admin is None:
            admin_email = os.getenv("INITIAL_ADMIN_EMAIL", "").strip().lower()
            admin_password = os.getenv("INITIAL_ADMIN_PASSWORD", "")
            if admin_email and admin_password:
                db.add(
                    models.User(
                        full_name=os.getenv("INITIAL_ADMIN_NAME", "Scholarship Administrator").strip(),
                        email=admin_email,
                        password_hash=hash_password(admin_password),
                        role="admin",
                    )
                )
            else:
                logger.warning(
                    "No admin account exists. Set INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD before startup."
                )

        db.commit()
    finally:
        db.close()


@asynccontextmanager
async def lifespan(app: FastAPI):
    init_db()
    ensure_private_upload_dir()
    seed_initial_data()
    yield


app = FastAPI(
    title="EVSU ScholarHub API",
    version="3.0.0",
    lifespan=lifespan,
    docs_url=None,
    redoc_url=None,
    openapi_url=None,
)
app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "http://127.0.0.1:8080",
        "http://localhost:8080",
        "http://127.0.0.1",
        "http://localhost",
    ],
    allow_credentials=False,
    allow_methods=["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"],
    allow_headers=["Authorization", "Content-Type"],
)


def get_student_or_404(db: Session, student_id: int) -> models.Student:
    student = db.get(models.Student, student_id)
    if student is None:
        raise HTTPException(status_code=status.HTTP_404_NOT_FOUND, detail="Student not found")
    return student


@app.post("/students", response_model=schemas.StudentResponse, status_code=status.HTTP_201_CREATED)
def create_student(student: schemas.StudentCreate, db: Session = Depends(get_db)):
    record = models.Student(**student.model_dump())
    db.add(record)
    db.commit()
    db.refresh(record)
    return record


@app.get("/students", response_model=list[schemas.StudentResponse])
def list_students(search: str | None = None, db: Session = Depends(get_db)):
    stmt = select(models.Student).order_by(models.Student.id)
    if search:
        stmt = stmt.where(models.Student.name.contains(search))
    return db.scalars(stmt).all()


@app.get("/students/{student_id}", response_model=schemas.StudentResponse)
def get_student(student_id: int, db: Session = Depends(get_db)):
    return get_student_or_404(db, student_id)


@app.put("/students/{student_id}", response_model=schemas.StudentResponse)
def update_student(student_id: int, data: schemas.StudentUpdate, db: Session = Depends(get_db)):
    record = get_student_or_404(db, student_id)
    for field, value in data.model_dump().items():
        setattr(record, field, value)
    db.commit()
    db.refresh(record)
    return record


@app.patch("/students/{student_id}", response_model=schemas.StudentResponse)
def patch_student(student_id: int, data: schemas.StudentPatch, db: Session = Depends(get_db)):
    record = get_student_or_404(db, student_id)
    for field, value in data.model_dump(exclude_unset=True, exclude_none=True).items():
        setattr(record, field, value)
    db.commit()
    db.refresh(record)
    return record


@app.delete("/students/{student_id}", status_code=status.HTTP_204_NO_CONTENT)
def delete_student(student_id: int, db: Session = Depends(get_db)):
    db.delete(get_student_or_404(db, student_id))
    db.commit()


def profile_is_complete(user: models.User) -> bool:
    return all(
        (
            user.full_name,
            user.student_id_number,
            user.program,
            user.year_level,
            user.section,
            user.gwa,
            user.contact_number,
        )
    )


def serialize_profile(user: models.User) -> schemas.StudentProfileResponse:
    return schemas.StudentProfileResponse(
        full_name=user.full_name,
        email=user.email,
        student_id_number=user.student_id_number,
        program=user.program,
        year_level=user.year_level,
        section=user.section,
        gwa=user.gwa,
        contact_number=user.contact_number,
        is_complete=profile_is_complete(user),
    )


def serialize_scholarship(scholarship: models.Scholarship) -> schemas.ScholarshipResponse:
    if not scholarship.is_active:
        availability = "Archived"
    elif scholarship.deadline < date.today():
        availability = "Expired"
    else:
        availability = "Available"
    return schemas.ScholarshipResponse(
        id=scholarship.id,
        title=scholarship.title,
        provider=scholarship.provider,
        category=scholarship.category,
        grant_amount=scholarship.grant_amount,
        opportunity_url=scholarship.opportunity_url,
        deadline=scholarship.deadline,
        slots=scholarship.slots,
        description=scholarship.description,
        benefits=scholarship.benefits,
        qualifications=scholarship.qualifications,
        requirements=[item.text for item in scholarship.requirements],
        is_recommended=scholarship.is_recommended,
        is_active=scholarship.is_active,
        availability=availability,
    )


def serialize_application(application: models.Application) -> schemas.ApplicationResponse:
    scholarship = application.scholarship
    return schemas.ApplicationResponse(
        id=application.id,
        scholarship_id=application.scholarship_id,
        scholarship_title=scholarship.title if scholarship else "Unavailable scholarship",
        full_name=application.full_name,
        student_id_number=application.student_id_number,
        email=application.email,
        program=application.program,
        year_level=application.year_level,
        section=application.section,
        gwa=application.gwa,
        contact_number=application.contact_number,
        income_bracket=application.income_bracket,
        notes=application.notes,
        status=application.status,
        admin_remarks=application.admin_remarks,
        created_at=application.created_at,
        last_notified_at=application.last_notified_at,
        documents=[
            schemas.ApplicationDocumentResponse(
                id=document.id,
                original_filename=document.original_filename,
                mime_type=document.mime_type,
                size_bytes=document.size_bytes,
                uploaded_at=document.uploaded_at,
            )
            for document in application.documents
        ],
    )


def get_application_or_404(db: Session, application_id: int) -> models.Application:
    application = db.scalar(
        select(models.Application)
        .options(
            selectinload(models.Application.scholarship),
            selectinload(models.Application.documents),
        )
        .where(models.Application.id == application_id)
    )
    if application is None:
        raise HTTPException(status_code=404, detail="Application not found.")
    return application


def scholarship_values(payload: schemas.ScholarshipFields) -> dict:
    values = payload.model_dump(exclude={"requirements", "notify_student_ids"})
    values["title"] = values["title"].strip()
    values["provider"] = values["provider"].strip()
    values["category"] = values["category"].strip() or "Academic"
    values["requirements"] = [
        models.ScholarshipRequirement(text=text, sort_order=index)
        for index, text in enumerate(payload.requirements)
    ]
    return values


def selected_students_or_404(db: Session, student_ids: list[int]) -> list[models.User]:
    unique_ids = list(dict.fromkeys(student_ids))
    students = db.scalars(
        select(models.User).where(
            models.User.id.in_(unique_ids),
            models.User.role == "client",
            models.User.is_active.is_(True),
        )
    ).all()
    if len(students) != len(unique_ids):
        raise HTTPException(status_code=404, detail="One or more selected student accounts are unavailable.")
    return students


def verify_google_credential(credential: str) -> dict:
    client_id = os.getenv("GOOGLE_CLIENT_ID", "").strip()
    if not client_id:
        raise HTTPException(status_code=503, detail="Google Sign-In is not configured on this server.")
    try:
        claims = id_token.verify_oauth2_token(credential, GoogleRequest(), client_id)
    except (ValueError, GoogleAuthError):
        raise HTTPException(status_code=401, detail="Google credential is invalid or expired.") from None

    email = str(claims.get("email", "")).strip().lower()
    if claims.get("email_verified") is not True or not email.endswith("@evsu.edu.ph"):
        raise HTTPException(status_code=403, detail="Use a verified @evsu.edu.ph Google account.")
    if not claims.get("sub") or not claims.get("name"):
        raise HTTPException(status_code=401, detail="Google account is missing required identity information.")
    return claims


def issue_student_session(db: Session, user: models.User) -> dict:
    if user.totp_enabled:
        challenge = secrets.token_urlsafe(32)
        user.pending_2fa_token = challenge
        user.pending_2fa_expires_at = datetime.utcnow() + timedelta(minutes=5)
        db.commit()
        return {"requires_totp": True, "challenge_token": challenge}

    token = secrets.token_urlsafe(32)
    user.session_token = token
    user.pending_2fa_token = None
    user.pending_2fa_expires_at = None
    db.commit()
    return {
        "requires_totp": False,
        "token": token,
        "user": {"id": user.id, "full_name": user.full_name, "email": user.email, "role": user.role},
    }


def complete_student_session(db: Session, user: models.User) -> dict:
    token = secrets.token_urlsafe(32)
    user.session_token = token
    user.pending_2fa_token = None
    user.pending_2fa_expires_at = None
    db.commit()
    return {
        "requires_totp": False,
        "token": token,
        "user": {"id": user.id, "full_name": user.full_name, "email": user.email, "role": user.role},
    }


@app.get("/api/public-config")
def public_config():
    return {
        "google_client_id": os.getenv("GOOGLE_CLIENT_ID", "").strip(),
        "max_upload_bytes": MAX_DOCUMENT_BYTES,
        "max_documents": MAX_DOCUMENTS_PER_APPLICATION,
    }


@app.get("/", include_in_schema=False)
def read_root():
    return RedirectResponse(url="http://localhost/student_system/public/")


@app.post("/api/auth/client/google")
def google_student_login(payload: schemas.GoogleLoginRequest, db: Session = Depends(get_db)):
    claims = verify_google_credential(payload.credential)
    email = str(claims["email"]).strip().lower()
    subject = str(claims["sub"])
    user = db.scalar(
        select(models.User).where(
            or_(models.User.google_sub == subject, models.User.email == email)
        )
    )
    if user and user.role != "client":
        raise HTTPException(status_code=403, detail="This Google account is not a student account.")
    if user and user.google_sub and user.google_sub != subject:
        raise HTTPException(status_code=403, detail="This EVSU email is linked to a different Google account.")
    if user is None:
        user = models.User(
            google_sub=subject,
            full_name=str(claims["name"]).strip()[:120],
            email=email,
            role="client",
        )
        db.add(user)
        db.flush()
    else:
        user.google_sub = subject
    if not user.is_active:
        raise HTTPException(status_code=403, detail="This student account has been disabled. Contact an administrator.")
    user.full_name = str(claims["name"]).strip()[:120]
    return issue_student_session(db, user)


@app.post("/api/auth/client/totp/verify")
def verify_student_totp(
    payload: schemas.TotpVerificationRequest,
    db: Session = Depends(get_db),
):
    user = db.scalar(
        select(models.User).where(
            models.User.pending_2fa_token == payload.challenge_token,
            models.User.pending_2fa_expires_at > datetime.utcnow(),
        )
    )
    if not user or not user.totp_enabled or not user.totp_secret:
        raise HTTPException(status_code=401, detail="Authenticator challenge is invalid or expired.")
    if not pyotp.TOTP(user.totp_secret).verify(payload.code, valid_window=1):
        raise HTTPException(status_code=401, detail="Invalid authenticator code.")
    return complete_student_session(db, user)


@app.post("/api/auth/client/register")
def register_student(payload: schemas.StudentRegister, db: Session = Depends(get_db)):
    email = str(payload.email).strip().lower()
    if not email.endswith("@evsu.edu.ph"):
        raise HTTPException(status_code=403, detail="Use a verified @evsu.edu.ph email address.")
    if db.scalar(select(models.User).where(models.User.email == email)):
        raise HTTPException(status_code=409, detail="An account already exists for this EVSU email.")

    secret = pyotp.random_base32()
    user = models.User(
        full_name=payload.full_name.strip(),
        email=email,
        password_hash=hash_password(payload.password),
        role="client",
        totp_secret=secret,
        totp_enabled=True,
    )
    db.add(user)
    db.commit()
    db.refresh(user)

    uri = pyotp.TOTP(secret).provisioning_uri(name=email, issuer_name="EVSU ScholarHub")
    qr_image = qrcode.make(uri)
    buffer = io.BytesIO()
    qr_image.save(buffer, format="PNG")
    return {
        "email": email,
        "totp_secret": secret,
        "qr_code_base64": "data:image/png;base64," + base64.b64encode(buffer.getvalue()).decode("ascii"),
    }


@app.post("/api/auth/client/login")
def login_student(payload: schemas.StudentLogin, db: Session = Depends(get_db)):
    email = str(payload.email).strip().lower()
    if not email.endswith("@evsu.edu.ph"):
        raise HTTPException(status_code=403, detail="Use a verified @evsu.edu.ph email address.")
    user = db.scalar(
        select(models.User).where(models.User.email == email, models.User.role == "client")
    )
    if not user or not user.is_active or not verify_password(payload.password, user.password_hash):
        raise HTTPException(status_code=401, detail="Invalid student credentials.")
    if not user.totp_enabled or not user.totp_secret:
        raise HTTPException(status_code=403, detail="Google Authenticator is not set up for this account.")
    if not pyotp.TOTP(user.totp_secret).verify(payload.otp_code, valid_window=1):
        raise HTTPException(status_code=401, detail="Invalid authenticator code.")
    return complete_student_session(db, user)


@app.post("/api/auth/admin/login")
def login_admin(payload: schemas.AdminLogin, db: Session = Depends(get_db)):
    email = str(payload.email).strip().lower()
    admin = db.scalar(select(models.User).where(models.User.email == email, models.User.role == "admin"))
    if not admin or not admin.is_active or not verify_password(payload.password, admin.password_hash):
        raise HTTPException(status_code=401, detail="Invalid administrator credentials.")
    token = secrets.token_urlsafe(32)
    admin.session_token = token
    db.commit()
    return {
        "token": token,
        "user": {"id": admin.id, "full_name": admin.full_name, "email": admin.email, "role": "admin"},
    }


@app.post("/api/auth/logout")
def logout(user: models.User = Depends(get_current_user), db: Session = Depends(get_db)):
    user.session_token = None
    user.pending_2fa_token = None
    user.pending_2fa_expires_at = None
    db.commit()
    return {"message": "Signed out."}


@app.get("/api/client/profile", response_model=schemas.StudentProfileResponse)
def get_client_profile(client: models.User = Depends(require_client)):
    return serialize_profile(client)


@app.put("/api/client/profile", response_model=schemas.StudentProfileResponse)
def update_client_profile(
    payload: schemas.StudentProfileUpdate,
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    for field, value in payload.model_dump().items():
        setattr(client, field, value)
    db.commit()
    db.refresh(client)
    return serialize_profile(client)


def totp_setup_response(user: models.User) -> dict:
    secret = pyotp.random_base32()
    user.totp_pending_secret = secret
    uri = pyotp.TOTP(secret).provisioning_uri(name=user.email, issuer_name="EVSU ScholarHub")
    qr_image = qrcode.make(uri)
    buffer = io.BytesIO()
    qr_image.save(buffer, format="PNG")
    return {
        "qr_code_base64": "data:image/png;base64," + base64.b64encode(buffer.getvalue()).decode("ascii"),
        "secret": secret,
    }


@app.post("/api/client/totp/setup")
def setup_optional_totp(
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    result = totp_setup_response(client)
    db.commit()
    return result


@app.post("/api/client/totp/enable")
def enable_optional_totp(
    payload: schemas.TotpCodeRequest,
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    if not client.totp_pending_secret or not pyotp.TOTP(client.totp_pending_secret).verify(payload.code, valid_window=1):
        raise HTTPException(status_code=400, detail="Authenticator code is invalid. Scan the current setup QR and retry.")
    client.totp_secret = client.totp_pending_secret
    client.totp_pending_secret = None
    client.totp_enabled = True
    db.commit()
    return {"message": "Additional authenticator verification is enabled."}


@app.post("/api/client/totp/disable")
def disable_optional_totp(
    payload: schemas.TotpCodeRequest,
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    if not client.totp_enabled or not client.totp_secret or not pyotp.TOTP(client.totp_secret).verify(payload.code, valid_window=1):
        raise HTTPException(status_code=400, detail="Authenticator code is invalid.")
    client.totp_secret = None
    client.totp_pending_secret = None
    client.totp_enabled = False
    db.commit()
    return {"message": "Additional authenticator verification is disabled."}


def serialize_scholarship_list(rows: list[models.Scholarship]) -> list[schemas.ScholarshipResponse]:
    return [serialize_scholarship(row) for row in rows]


@app.get("/api/scholarships", response_model=list[schemas.ScholarshipResponse])
def list_scholarships(
    search: str | None = None,
    recommended_only: bool = False,
    db: Session = Depends(get_db),
):
    stmt = (
        select(models.Scholarship)
        .options(selectinload(models.Scholarship.requirements))
        .where(models.Scholarship.is_active.is_(True), models.Scholarship.deadline >= date.today())
        .order_by(models.Scholarship.is_recommended.desc(), models.Scholarship.deadline.asc())
    )
    if recommended_only:
        stmt = stmt.where(models.Scholarship.is_recommended.is_(True))
    rows = db.scalars(stmt).all()
    if search:
        query = search.strip().casefold()
        rows = [
            row for row in rows
            if query in f"{row.title} {row.provider} {row.category} {row.description} {row.qualifications}".casefold()
        ]
    return serialize_scholarship_list(rows)


def create_scholarship_notifications(
    db: Session,
    scholarship: models.Scholarship,
    student_ids: list[int],
) -> int:
    if not student_ids:
        return 0
    students = selected_students_or_404(db, student_ids)
    subject = f"New scholarship available: {scholarship.title}"
    message = (
        f"A new scholarship opportunity is available: {scholarship.title}.\n\n"
        f"Provider: {scholarship.provider}\n"
        f"Deadline: {scholarship.deadline.isoformat()}\n"
        f"Benefits: {scholarship.benefits or scholarship.grant_amount}\n"
        "Sign in to ScholarHub to review the qualifications and requirements."
    )
    for student in students:
        add_notification(db, student, "scholarship", subject, message, scholarship=scholarship)
    return len(students)


@app.get("/api/admin/scholarships", response_model=list[schemas.ScholarshipResponse])
def admin_list_scholarships(
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    rows = db.scalars(
        select(models.Scholarship)
        .options(selectinload(models.Scholarship.requirements))
        .order_by(models.Scholarship.deadline.desc())
    ).all()
    return serialize_scholarship_list(rows)


@app.post("/api/admin/scholarships", response_model=schemas.ScholarshipResponse, status_code=201)
def create_scholarship(
    payload: schemas.ScholarshipCreate,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    notify_ids = payload.notify_student_ids
    scholarship = models.Scholarship(**scholarship_values(payload))
    db.add(scholarship)
    db.flush()
    create_scholarship_notifications(db, scholarship, notify_ids)
    db.commit()
    db.refresh(scholarship)
    return serialize_scholarship(scholarship)


@app.put("/api/admin/scholarships/{scholarship_id}", response_model=schemas.ScholarshipResponse)
def update_scholarship(
    scholarship_id: int,
    payload: schemas.ScholarshipUpdate,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    scholarship = db.scalar(
        select(models.Scholarship)
        .options(selectinload(models.Scholarship.requirements))
        .where(models.Scholarship.id == scholarship_id)
    )
    if not scholarship:
        raise HTTPException(status_code=404, detail="Scholarship not found.")
    values = payload.model_dump(exclude={"requirements"})
    for field, value in values.items():
        setattr(scholarship, field, value)
    scholarship.requirements = [
        models.ScholarshipRequirement(text=text, sort_order=index)
        for index, text in enumerate(payload.requirements)
    ]
    db.commit()
    db.refresh(scholarship)
    return serialize_scholarship(scholarship)


@app.patch("/api/admin/scholarships/{scholarship_id}/archive")
def archive_scholarship(
    scholarship_id: int,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    scholarship = db.get(models.Scholarship, scholarship_id)
    if not scholarship:
        raise HTTPException(status_code=404, detail="Scholarship not found.")
    scholarship.is_active = False
    db.commit()
    return {"message": "Scholarship archived."}


@app.delete("/api/admin/scholarships/{scholarship_id}", status_code=status.HTTP_204_NO_CONTENT)
def delete_scholarship(
    scholarship_id: int,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    scholarship = db.get(models.Scholarship, scholarship_id)
    if not scholarship:
        raise HTTPException(status_code=404, detail="Scholarship not found.")
    if db.scalar(select(func.count(models.Application.id)).where(models.Application.scholarship_id == scholarship_id)):
        raise HTTPException(status_code=409, detail="Scholarships with applications must be archived, not deleted.")
    db.delete(scholarship)
    db.commit()


def sanitize_original_filename(filename: str) -> str:
    basename = filename.replace("\\", "/").rsplit("/", 1)[-1]
    cleaned = "".join(char for char in basename if char.isprintable() and char not in {'"', "\r", "\n"})
    return cleaned[:255] or "document"


async def read_and_validate_upload(upload: UploadFile) -> tuple[bytes, str, str]:
    original_name = sanitize_original_filename(upload.filename or "document")
    extension = Path(original_name).suffix.lower()
    file_type = ALLOWED_DOCUMENTS.get(extension)
    if not file_type:
        raise HTTPException(status_code=415, detail="Only PDF, JPG, JPEG, and PNG documents are accepted.")
    content = await upload.read(MAX_DOCUMENT_BYTES + 1)
    if not content:
        raise HTTPException(status_code=400, detail=f"{original_name} is empty.")
    if len(content) > MAX_DOCUMENT_BYTES:
        raise HTTPException(status_code=413, detail=f"{original_name} exceeds the 10 MB limit.")
    mime_type, signature_check = file_type
    if not signature_check(content):
        raise HTTPException(status_code=415, detail=f"{original_name} does not match its file type.")
    return content, original_name, mime_type


@app.post("/api/applications", response_model=schemas.ApplicationResponse, status_code=201)
async def submit_application(
    scholarship_id: int = Form(...),
    income_bracket: str = Form(default="Prefer not to say", max_length=80),
    notes: str = Form(default="", max_length=5000),
    documents: list[UploadFile] = File(default=[]),
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    if not profile_is_complete(client):
        raise HTTPException(status_code=400, detail="Complete your student profile before applying.")
    if len(documents) > MAX_DOCUMENTS_PER_APPLICATION:
        raise HTTPException(status_code=413, detail="You may attach up to five documents per application.")

    scholarship = db.get(models.Scholarship, scholarship_id)
    if not scholarship or not scholarship.is_active:
        raise HTTPException(status_code=404, detail="Scholarship is unavailable.")
    if scholarship.deadline < date.today():
        raise HTTPException(status_code=400, detail="The scholarship application deadline has passed.")

    upload_contents = [await read_and_validate_upload(upload) for upload in documents]
    application = models.Application(
        user_id=client.id,
        scholarship_id=scholarship.id,
        full_name=client.full_name,
        student_id_number=client.student_id_number,
        email=client.email,
        program=client.program,
        year_level=client.year_level,
        section=client.section,
        gwa=client.gwa,
        contact_number=client.contact_number,
        income_bracket=income_bracket.strip() or "Prefer not to say",
        notes=notes.strip(),
        status="Pending",
    )
    saved_paths: list[Path] = []
    try:
        db.add(application)
        db.flush()
        for content, original_name, mime_type in upload_contents:
            stored_name = uuid.uuid4().hex
            stored_path = UPLOAD_DIR / stored_name
            with stored_path.open("xb") as file:
                file.write(content)
            saved_paths.append(stored_path)
            db.add(
                models.ApplicationDocument(
                    application_id=application.id,
                    original_filename=original_name,
                    stored_filename=stored_name,
                    mime_type=mime_type,
                    size_bytes=len(content),
                )
            )
        add_notification(
            db,
            client,
            "application",
            f"Application received: {scholarship.title}",
            f"We received your application for {scholarship.title}. Its current status is Pending.",
            application=application,
            scholarship=scholarship,
        )
        db.commit()
    except (OSError, SQLAlchemyError):
        db.rollback()
        for path in saved_paths:
            path.unlink(missing_ok=True)
        logger.exception("Could not save scholarship application or its documents.")
        raise HTTPException(status_code=500, detail="The application could not be saved. Please try again.") from None
    except HTTPException:
        db.rollback()
        for path in saved_paths:
            path.unlink(missing_ok=True)
        raise

    return serialize_application(get_application_or_404(db, application.id))


@app.get("/api/client/applications", response_model=list[schemas.ApplicationResponse])
def my_applications(
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    rows = db.scalars(
        select(models.Application)
        .options(
            selectinload(models.Application.scholarship),
            selectinload(models.Application.documents),
        )
        .where(models.Application.user_id == client.id)
        .order_by(models.Application.created_at.desc())
    ).all()
    return [serialize_application(row) for row in rows]


@app.get("/api/admin/applications", response_model=list[schemas.ApplicationResponse])
def admin_application_logs(
    search: str | None = None,
    status_filter: str | None = None,
    scholarship_id: int | None = None,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    stmt = (
        select(models.Application)
        .options(
            selectinload(models.Application.scholarship),
            selectinload(models.Application.documents),
        )
        .order_by(models.Application.created_at.desc())
    )
    if status_filter and status_filter != "All":
        stmt = stmt.where(models.Application.status == status_filter)
    if scholarship_id:
        stmt = stmt.where(models.Application.scholarship_id == scholarship_id)
    rows = db.scalars(stmt).all()
    if search:
        query = search.strip().casefold()
        rows = [
            row for row in rows
            if query in (
                f"{row.full_name} {row.email} {row.student_id_number} "
                f"{row.program} {row.section} {row.scholarship.title if row.scholarship else ''}"
            ).casefold()
        ]
    return [serialize_application(row) for row in rows]


@app.get("/api/admin/application-stats", response_model=schemas.AdminApplicationStatsResponse)
def admin_application_stats(
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    applications = db.execute(
        select(
            func.count(models.Application.id).label("total"),
            func.sum(case((models.Application.status == "Pending", 1), else_=0)).label("pending"),
            func.sum(case((models.Application.status == "Under Review", 1), else_=0)).label("under_review"),
            func.sum(case((models.Application.status == "Approved", 1), else_=0)).label("approved"),
            func.sum(case((models.Application.status == "Rejected", 1), else_=0)).label("rejected"),
        )
    ).one()
    return {
        "registered_students": db.scalar(
            select(func.count(models.User.id)).where(models.User.role == "client")
        ) or 0,
        "total_applications": applications.total,
        "pending": applications.pending or 0,
        "under_review": applications.under_review or 0,
        "approved": applications.approved or 0,
        "rejected": applications.rejected or 0,
        "available_scholarships": db.scalar(
            select(func.count(models.Scholarship.id)).where(
                models.Scholarship.is_active.is_(True),
                models.Scholarship.deadline >= date.today(),
            )
        ) or 0,
        "expired_scholarships": db.scalar(
            select(func.count(models.Scholarship.id)).where(models.Scholarship.deadline < date.today())
        ) or 0,
    }


@app.post("/api/admin/applications/{application_id}/review")
def admin_review_and_notify(
    application_id: int,
    payload: schemas.ReviewNotificationRequest,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    application = get_application_or_404(db, application_id)
    application.status = payload.status
    application.admin_remarks = payload.message.strip()
    application.last_notified_at = datetime.utcnow()
    scholarship_title = application.scholarship.title if application.scholarship else "EVSU Scholarship"
    subject = payload.subject.strip() if payload.subject else f"[EVSU ScholarHub] {scholarship_title}: {payload.status}"
    message = (
        f"Dear {application.full_name},\n\n"
        f"Your application for {scholarship_title} has been reviewed.\n"
        f"Status: {payload.status}\n\n"
        f"Administrator message:\n{payload.message.strip()}\n\n"
        "EVSU ScholarHub"
    )
    notification = add_notification(
        db,
        application.user,
        "application_status",
        subject,
        message,
        application=application,
        scholarship=application.scholarship,
    )
    db.commit()
    delivery = db.scalar(
        select(models.NotificationLog.delivery_status).where(
            models.NotificationLog.notification_id == notification.id
        )
    )
    return {
        "message": f"Application updated to {payload.status}. Email delivery: {delivery}.",
        "delivery_status": delivery,
    }


@app.get("/api/admin/students", response_model=list[schemas.StudentAdminResponse])
def admin_students(
    search: str | None = None,
    active_only: bool = False,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    stmt = (
        select(models.User, func.count(models.Application.id).label("application_count"))
        .outerjoin(models.Application, models.Application.user_id == models.User.id)
        .where(models.User.role == "client")
        .group_by(models.User.id)
        .order_by(models.User.created_at.desc())
    )
    if active_only:
        stmt = stmt.where(models.User.is_active.is_(True))
    if search:
        query = f"%{search.strip()}%"
        stmt = stmt.where(
            or_(
                models.User.full_name.ilike(query),
                models.User.email.ilike(query),
                models.User.student_id_number.ilike(query),
                models.User.program.ilike(query),
            )
        )
    rows = db.execute(stmt).all()
    return [
        schemas.StudentAdminResponse(
            id=user.id,
            full_name=user.full_name,
            email=user.email,
            student_id_number=user.student_id_number,
            program=user.program,
            year_level=user.year_level,
            section=user.section,
            gwa=user.gwa,
            contact_number=user.contact_number,
            is_active=user.is_active,
            created_at=user.created_at,
            application_count=application_count,
        )
        for user, application_count in rows
    ]


@app.patch("/api/admin/students/{student_id}")
def update_student_account(
    student_id: int,
    payload: schemas.StudentAccountUpdate,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    student = db.scalar(
        select(models.User).where(models.User.id == student_id, models.User.role == "client")
    )
    if not student:
        raise HTTPException(status_code=404, detail="Student account not found.")
    student.is_active = payload.is_active
    if not student.is_active:
        student.session_token = None
    db.commit()
    return {"id": student.id, "is_active": student.is_active}


@app.post("/api/admin/announcements")
def send_announcement(
    payload: schemas.AnnouncementCreate,
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    students = selected_students_or_404(db, payload.student_ids)
    scholarship = db.get(models.Scholarship, payload.scholarship_id) if payload.scholarship_id else None
    if payload.scholarship_id and not scholarship:
        raise HTTPException(status_code=404, detail="Scholarship not found.")
    for student in students:
        add_notification(
            db,
            student,
            "announcement",
            payload.subject.strip(),
            payload.message.strip(),
            scholarship=scholarship,
        )
    db.commit()
    return {"message": "Announcement saved and delivery attempted.", "recipient_count": len(students)}


@app.get("/api/client/notifications", response_model=list[schemas.NotificationResponse])
def client_notifications(
    unread_only: bool = False,
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    stmt = (
        select(models.Notification)
        .where(models.Notification.user_id == client.id)
        .order_by(models.Notification.created_at.desc())
    )
    if unread_only:
        stmt = stmt.where(models.Notification.is_read.is_(False))
    return db.scalars(stmt).all()


@app.patch("/api/client/notifications/{notification_id}/read")
def mark_notification_read(
    notification_id: int,
    client: models.User = Depends(require_client),
    db: Session = Depends(get_db),
):
    notification = db.scalar(
        select(models.Notification).where(
            models.Notification.id == notification_id,
            models.Notification.user_id == client.id,
        )
    )
    if not notification:
        raise HTTPException(status_code=404, detail="Notification not found.")
    notification.is_read = True
    db.commit()
    return {"id": notification.id, "is_read": notification.is_read}


@app.get("/api/admin/notifications", response_model=list[schemas.NotificationLogResponse])
def admin_notification_history(
    admin: models.User = Depends(require_admin),
    db: Session = Depends(get_db),
):
    return db.scalars(
        select(models.NotificationLog).order_by(models.NotificationLog.sent_at.desc())
    ).all()


@app.get("/api/applications/{application_id}/documents/{document_id}")
def download_application_document(
    application_id: int,
    document_id: int,
    user: models.User = Depends(get_current_user),
    db: Session = Depends(get_db),
):
    document = db.scalar(
        select(models.ApplicationDocument)
        .join(models.Application)
        .where(
            models.ApplicationDocument.id == document_id,
            models.ApplicationDocument.application_id == application_id,
        )
    )
    if not document:
        raise HTTPException(status_code=404, detail="Document not found.")
    application = db.get(models.Application, application_id)
    if user.role != "admin" and application.user_id != user.id:
        raise HTTPException(status_code=404, detail="Document not found.")
    path = (UPLOAD_DIR / document.stored_filename).resolve()
    if path.parent != UPLOAD_DIR or not path.is_file():
        raise HTTPException(status_code=404, detail="Document file is unavailable.")
    return FileResponse(
        path,
        media_type=document.mime_type,
        filename=document.original_filename,
        content_disposition_type="attachment",
    )


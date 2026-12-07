from datetime import date, datetime
from decimal import Decimal
from typing import Literal
from urllib.parse import urlsplit

from pydantic import BaseModel, EmailStr, Field, field_validator


class StudentCreate(BaseModel):
    name: str = Field(..., min_length=1, max_length=120)
    course: str = Field(..., min_length=1, max_length=50)
    year_level: int = Field(..., ge=1, le=5)


class StudentUpdate(StudentCreate):
    pass


class StudentPatch(BaseModel):
    name: str | None = Field(default=None, min_length=1, max_length=120)
    course: str | None = Field(default=None, min_length=1, max_length=50)
    year_level: int | None = Field(default=None, ge=1, le=5)


class StudentResponse(StudentCreate):
    id: int


class GoogleLoginRequest(BaseModel):
    credential: str = Field(..., min_length=20)


class StudentRegister(BaseModel):
    full_name: str = Field(..., min_length=2, max_length=120)
    email: EmailStr
    password: str = Field(..., min_length=6, max_length=255)


class StudentLogin(BaseModel):
    email: EmailStr
    password: str = Field(..., min_length=1, max_length=255)
    otp_code: str = Field(..., pattern=r"^\d{6}$")


class AdminLogin(BaseModel):
    email: EmailStr
    password: str


class StudentProfileUpdate(BaseModel):
    full_name: str = Field(..., min_length=2, max_length=120)
    student_id_number: str = Field(..., min_length=3, max_length=50)
    program: str = Field(..., min_length=2, max_length=120)
    year_level: int = Field(..., ge=1, le=5)
    section: str = Field(..., min_length=1, max_length=50)
    gwa: Decimal = Field(..., ge=Decimal("1.00"), le=Decimal("5.00"), max_digits=3, decimal_places=2)
    contact_number: str = Field(..., min_length=7, max_length=30)


class StudentProfileResponse(BaseModel):
    full_name: str
    email: EmailStr
    student_id_number: str | None = None
    program: str | None = None
    year_level: int | None = None
    section: str | None = None
    gwa: Decimal | None = None
    contact_number: str | None = None
    is_complete: bool


class TotpCodeRequest(BaseModel):
    code: str = Field(..., pattern=r"^\d{6}$")


class TotpVerificationRequest(TotpCodeRequest):
    challenge_token: str = Field(..., min_length=20)


class ScholarshipFields(BaseModel):
    title: str = Field(..., min_length=3, max_length=150)
    provider: str = Field(..., min_length=2, max_length=120)
    category: str = Field(default="Academic", max_length=60)
    grant_amount: str = Field(..., min_length=1, max_length=80)
    opportunity_url: str | None = Field(default=None, max_length=2048)
    deadline: date
    slots: int = Field(default=50, ge=1)
    description: str = Field(..., min_length=1)
    benefits: str = ""
    qualifications: str = ""
    requirements: list[str] = Field(..., min_length=1)
    is_recommended: bool = False

    @field_validator("opportunity_url")
    @classmethod
    def validate_opportunity_url(cls, value: str | None) -> str | None:
        if value is None or not value.strip():
            return None
        url = value.strip()
        try:
            parsed = urlsplit(url)
            parsed.port
        except ValueError as exc:
            raise ValueError("Enter a valid HTTP or HTTPS opportunity link.") from exc
        if parsed.scheme not in {"http", "https"} or not parsed.hostname or parsed.username or parsed.password:
            raise ValueError("Enter a valid HTTP or HTTPS opportunity link without embedded credentials.")
        return url

    @field_validator("requirements")
    @classmethod
    def remove_empty_requirements(cls, values: list[str]) -> list[str]:
        clean = [value.strip() for value in values if value.strip()]
        if not clean:
            raise ValueError("At least one scholarship requirement is required.")
        return clean


class ScholarshipCreate(ScholarshipFields):
    notify_student_ids: list[int] = Field(default_factory=list)


class ScholarshipUpdate(ScholarshipFields):
    is_active: bool = True


class ScholarshipResponse(BaseModel):
    id: int
    title: str
    provider: str
    category: str
    grant_amount: str
    opportunity_url: str | None = None
    deadline: date
    slots: int
    description: str
    benefits: str
    qualifications: str
    requirements: list[str]
    is_recommended: bool
    is_active: bool
    availability: Literal["Available", "Archived", "Expired"]


class ApplicationSubmission(BaseModel):
    income_bracket: str = "Prefer not to say"
    notes: str = ""


class ApplicationDocumentResponse(BaseModel):
    id: int
    original_filename: str
    mime_type: str
    size_bytes: int
    uploaded_at: datetime


class ApplicationResponse(BaseModel):
    id: int
    scholarship_id: int
    scholarship_title: str
    full_name: str
    student_id_number: str
    email: EmailStr
    program: str
    year_level: int
    section: str
    gwa: Decimal
    contact_number: str
    income_bracket: str
    notes: str
    status: Literal["Pending", "Under Review", "Approved", "Rejected"]
    admin_remarks: str
    created_at: datetime
    last_notified_at: datetime | None = None
    documents: list[ApplicationDocumentResponse] = Field(default_factory=list)


class AdminApplicationStatsResponse(BaseModel):
    registered_students: int
    total_applications: int
    pending: int
    under_review: int
    approved: int
    rejected: int
    available_scholarships: int
    expired_scholarships: int


class ReviewNotificationRequest(BaseModel):
    status: Literal["Pending", "Under Review", "Approved", "Rejected"]
    subject: str | None = Field(default=None, max_length=200)
    message: str = Field(..., min_length=5)


class StudentAdminResponse(BaseModel):
    id: int
    full_name: str
    email: EmailStr
    student_id_number: str | None = None
    program: str | None = None
    year_level: int | None = None
    section: str | None = None
    gwa: Decimal | None = None
    contact_number: str | None = None
    is_active: bool
    created_at: datetime
    application_count: int


class StudentAccountUpdate(BaseModel):
    is_active: bool


class AnnouncementCreate(BaseModel):
    student_ids: list[int] = Field(..., min_length=1)
    subject: str = Field(..., min_length=3, max_length=200)
    message: str = Field(..., min_length=5)
    scholarship_id: int | None = None


class NotificationResponse(BaseModel):
    id: int
    category: str
    subject: str
    message: str
    scholarship_id: int | None = None
    application_id: int | None = None
    is_read: bool
    created_at: datetime


class NotificationLogResponse(BaseModel):
    id: int
    notification_id: int
    application_id: int | None = None
    recipient_email: EmailStr
    subject: str
    message: str
    delivery_status: str
    sent_at: datetime



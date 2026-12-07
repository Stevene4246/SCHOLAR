from datetime import datetime

from sqlalchemy import (
    Boolean,
    Column,
    Date,
    DateTime,
    ForeignKey,
    Integer,
    Numeric,
    String,
    Text,
)
from sqlalchemy.orm import relationship

from database import Base


class Student(Base):
    __tablename__ = "students"

    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(120), nullable=False)
    course = Column(String(50), nullable=False)
    year_level = Column(Integer, nullable=False)


class User(Base):
    __tablename__ = "users"

    id = Column(Integer, primary_key=True, index=True)
    google_sub = Column(String(255), unique=True, index=True, nullable=True)
    full_name = Column(String(120), nullable=False)
    email = Column(String(150), unique=True, index=True, nullable=False)
    password_hash = Column(String(255), nullable=True)
    role = Column(String(20), default="client", nullable=False)
    is_active = Column(Boolean, default=True, nullable=False)
    student_id_number = Column(String(50), nullable=True)
    program = Column(String(120), nullable=True)
    year_level = Column(Integer, nullable=True)
    section = Column(String(50), nullable=True)
    gwa = Column(Numeric(3, 2), nullable=True)
    contact_number = Column(String(30), nullable=True)
    totp_secret = Column(String(64), nullable=True)
    totp_pending_secret = Column(String(64), nullable=True)
    totp_enabled = Column(Boolean, default=False, nullable=False)
    session_token = Column(String(128), nullable=True, index=True)
    pending_2fa_token = Column(String(128), nullable=True, index=True)
    pending_2fa_expires_at = Column(DateTime, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow, nullable=False)

    applications = relationship("Application", back_populates="user")
    notifications = relationship("Notification", back_populates="user")


class Scholarship(Base):
    __tablename__ = "scholarships"

    id = Column(Integer, primary_key=True, index=True)
    title = Column(String(150), nullable=False)
    provider = Column(String(120), nullable=False)
    category = Column(String(60), default="Academic", nullable=False)
    grant_amount = Column(String(80), nullable=False)
    opportunity_url = Column(String(2048), nullable=True)
    deadline = Column(Date, nullable=False)
    slots = Column(Integer, default=50, nullable=False)
    description = Column(Text, nullable=False)
    benefits = Column(Text, default="", nullable=False)
    qualifications = Column(Text, default="", nullable=False)
    is_recommended = Column(Boolean, default=False, nullable=False)
    is_active = Column(Boolean, default=True, nullable=False)
    created_at = Column(DateTime, default=datetime.utcnow, nullable=False)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow, nullable=False)

    requirements = relationship(
        "ScholarshipRequirement",
        back_populates="scholarship",
        cascade="all, delete-orphan",
        order_by="ScholarshipRequirement.sort_order",
    )
    applications = relationship("Application", back_populates="scholarship")


class ScholarshipRequirement(Base):
    __tablename__ = "scholarship_requirements"

    id = Column(Integer, primary_key=True, index=True)
    scholarship_id = Column(Integer, ForeignKey("scholarships.id"), nullable=False, index=True)
    text = Column(String(500), nullable=False)
    is_required = Column(Boolean, default=True, nullable=False)
    sort_order = Column(Integer, default=0, nullable=False)

    scholarship = relationship("Scholarship", back_populates="requirements")


class Application(Base):
    __tablename__ = "applications"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), nullable=False, index=True)
    scholarship_id = Column(Integer, ForeignKey("scholarships.id"), nullable=False, index=True)
    full_name = Column(String(120), nullable=False)
    student_id_number = Column(String(50), nullable=False)
    email = Column(String(150), nullable=False)
    program = Column(String(120), nullable=False)
    year_level = Column(Integer, nullable=False)
    section = Column(String(50), nullable=False)
    gwa = Column(Numeric(3, 2), nullable=False)
    contact_number = Column(String(30), nullable=False)
    income_bracket = Column(String(80), default="Prefer not to say", nullable=False)
    notes = Column(Text, default="", nullable=False)
    status = Column(String(30), default="Pending", nullable=False)
    admin_remarks = Column(Text, default="", nullable=False)
    created_at = Column(DateTime, default=datetime.utcnow, nullable=False)
    last_notified_at = Column(DateTime, nullable=True)

    user = relationship("User", back_populates="applications")
    scholarship = relationship("Scholarship", back_populates="applications")
    documents = relationship("ApplicationDocument", back_populates="application", cascade="all, delete-orphan")
    notifications = relationship("Notification", back_populates="application")


class ApplicationDocument(Base):
    __tablename__ = "application_documents"

    id = Column(Integer, primary_key=True, index=True)
    application_id = Column(Integer, ForeignKey("applications.id"), nullable=False, index=True)
    original_filename = Column(String(255), nullable=False)
    stored_filename = Column(String(64), unique=True, nullable=False)
    mime_type = Column(String(80), nullable=False)
    size_bytes = Column(Integer, nullable=False)
    uploaded_at = Column(DateTime, default=datetime.utcnow, nullable=False)

    application = relationship("Application", back_populates="documents")


class Notification(Base):
    __tablename__ = "notifications"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), nullable=False, index=True)
    application_id = Column(Integer, ForeignKey("applications.id"), nullable=True, index=True)
    scholarship_id = Column(Integer, ForeignKey("scholarships.id"), nullable=True, index=True)
    category = Column(String(30), nullable=False)
    subject = Column(String(200), nullable=False)
    message = Column(Text, nullable=False)
    is_read = Column(Boolean, default=False, nullable=False)
    created_at = Column(DateTime, default=datetime.utcnow, nullable=False)

    user = relationship("User", back_populates="notifications")
    application = relationship("Application", back_populates="notifications")
    scholarship = relationship("Scholarship")


class NotificationLog(Base):
    __tablename__ = "notification_logs"

    id = Column(Integer, primary_key=True, index=True)
    notification_id = Column(Integer, ForeignKey("notifications.id"), nullable=False, index=True)
    application_id = Column(Integer, ForeignKey("applications.id"), nullable=True, index=True)
    recipient_email = Column(String(150), nullable=False)
    subject = Column(String(200), nullable=False)
    message = Column(Text, nullable=False)
    delivery_status = Column(String(120), nullable=False)
    sent_at = Column(DateTime, default=datetime.utcnow, nullable=False)

    notification = relationship("Notification")

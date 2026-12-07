from datetime import date, timedelta

import main
import models
from tests.conftest import TestingSessionLocal


def test_admin_reviews_application_and_records_email_notification(client, monkeypatch):
    monkeypatch.setenv("GOOGLE_CLIENT_ID", "test-client-id")
    monkeypatch.setattr(
        main.id_token,
        "verify_oauth2_token",
        lambda *args: {
            "email": "applicant@evsu.edu.ph",
            "email_verified": True,
            "sub": "google-applicant",
            "name": "EVSU Applicant",
        },
    )
    student_login = client.post(
        "/api/auth/client/google",
        json={"credential": "test-google-id-token-value"},
    )
    student_headers = {"Authorization": f"Bearer {student_login.json()['token']}"}
    profile = client.put(
        "/api/client/profile",
        headers=student_headers,
        json={
            "full_name": "EVSU Applicant",
            "student_id_number": "EVSU-123",
            "program": "BSIT",
            "year_level": 2,
            "section": "2A",
            "gwa": "1.50",
            "contact_number": "09171234567",
        },
    )
    assert profile.status_code == 200

    db = TestingSessionLocal()
    scholarship = models.Scholarship(
        title="Academic Grant",
        provider="EVSU",
        grant_amount="PHP 10,000",
        deadline=date.today() + timedelta(days=30),
        description="Academic support",
        benefits="Tuition support",
        qualifications="Currently enrolled",
        requirements=[models.ScholarshipRequirement(text="Current enrollment")],
    )
    db.add(scholarship)
    admin = models.User(
        full_name="Test Administrator",
        email="admin@evsu.edu.ph",
        password_hash=main.hash_password("admin-pass"),
        role="admin",
    )
    db.add(admin)
    db.commit()
    scholarship_id = scholarship.id
    db.close()

    application = client.post(
        "/api/applications",
        headers=student_headers,
        data={"scholarship_id": str(scholarship_id), "notes": "Academic honors"},
    )
    assert application.status_code == 201

    admin_login = client.post(
        "/api/auth/admin/login",
        json={"email": "admin@evsu.edu.ph", "password": "admin-pass"},
    )
    admin_headers = {"Authorization": f"Bearer {admin_login.json()['token']}"}
    log = client.get("/api/admin/applications?search=Academic", headers=admin_headers)
    assert log.status_code == 200
    assert log.json()[0]["email"] == "applicant@evsu.edu.ph"
    assert log.json()[0]["program"] == "BSIT"
    assert log.json()[0]["scholarship_title"] == "Academic Grant"

    monkeypatch.setattr(main, "send_email_notification", lambda *args: "Sent")
    review = client.post(
        f"/api/admin/applications/{application.json()['id']}/review",
        headers=admin_headers,
        json={
            "status": "Under Review",
            "subject": "Application update",
            "message": "Your application is being reviewed.",
        },
    )
    assert review.status_code == 200
    assert review.json()["delivery_status"] == "Sent"

    updated = client.get("/api/admin/applications", headers=admin_headers)
    assert updated.json()[0]["status"] == "Under Review"
    notifications = client.get("/api/admin/notifications", headers=admin_headers)
    assert notifications.status_code == 200
    assert notifications.json()[0]["recipient_email"] == "applicant@evsu.edu.ph"

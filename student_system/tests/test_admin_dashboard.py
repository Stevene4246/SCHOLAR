from datetime import date, timedelta

import models
from main import hash_password
from tests.conftest import TestingSessionLocal


def create_admin_and_login(client):
    db = TestingSessionLocal()
    db.add(
        models.User(
            full_name="Test Administrator",
            email="admin@evsu.edu.ph",
            password_hash=hash_password("admin-pass"),
            role="admin",
        )
    )
    db.commit()
    db.close()

    response = client.post(
        "/api/auth/admin/login",
        json={"email": "admin@evsu.edu.ph", "password": "admin-pass"},
    )
    assert response.status_code == 200
    return {"Authorization": f"Bearer {response.json()['token']}"}


def test_admin_application_stats_count_all_statuses(client):
    headers = create_admin_and_login(client)
    db = TestingSessionLocal()
    student = models.User(
        full_name="Test Student",
        email="student@evsu.edu.ph",
        google_sub="test-google-sub",
        role="client",
    )
    scholarship = models.Scholarship(
        title="Test Scholarship",
        provider="EVSU",
        grant_amount="PHP 10,000",
        deadline=date.today() + timedelta(days=30),
        description="A test scholarship",
        benefits="Tuition support",
        qualifications="Currently enrolled",
        requirements=[models.ScholarshipRequirement(text="Current enrollment")],
    )
    expired = models.Scholarship(
        title="Expired Scholarship",
        provider="EVSU",
        grant_amount="PHP 5,000",
        deadline=date.today() - timedelta(days=1),
        description="An expired scholarship",
        benefits="Education support",
        qualifications="Currently enrolled",
        requirements=[models.ScholarshipRequirement(text="Current enrollment")],
    )
    db.add_all([student, scholarship, expired])
    db.flush()
    for index, status in enumerate(["Pending", "Under Review", "Approved", "Rejected"]):
        db.add(
            models.Application(
                user_id=student.id,
                scholarship_id=scholarship.id,
                full_name=student.full_name,
                student_id_number="EVSU-123",
                email=student.email,
                program="BSIT",
                year_level=2,
                section="2A",
                gwa="1.50",
                contact_number="09171234567",
                status=status,
            )
        )
    db.commit()
    db.close()

    response = client.get("/api/admin/application-stats", headers=headers)
    assert response.status_code == 200
    assert response.json() == {
        "registered_students": 1,
        "total_applications": 4,
        "pending": 1,
        "under_review": 1,
        "approved": 1,
        "rejected": 1,
        "available_scholarships": 1,
        "expired_scholarships": 1,
    }


def test_admin_review_rejects_unknown_status(client):
    headers = create_admin_and_login(client)
    response = client.post(
        "/api/admin/applications/1/review",
        headers=headers,
        json={"status": "Selected", "message": "Application reviewed."},
    )
    assert response.status_code == 422


def test_admin_can_publish_http_opportunity_link_for_students(client):
    headers = create_admin_and_login(client)
    scholarship = {
        "title": "External Opportunity",
        "provider": "EVSU",
        "category": "Academic",
        "grant_amount": "PHP 10,000",
        "opportunity_url": "https://example.org/scholarship/apply",
        "deadline": (date.today() + timedelta(days=30)).isoformat(),
        "slots": 10,
        "description": "A scholarship with an external application page.",
        "benefits": "Tuition assistance",
        "qualifications": "Currently enrolled",
        "requirements": ["Certificate of registration"],
    }

    created = client.post("/api/admin/scholarships", headers=headers, json=scholarship)
    assert created.status_code == 201
    assert created.json()["opportunity_url"] == scholarship["opportunity_url"]

    public_list = client.get("/api/scholarships")
    listed = next(item for item in public_list.json() if item["id"] == created.json()["id"])
    assert listed["opportunity_url"] == scholarship["opportunity_url"]

    scholarship["title"] = "Unsafe Opportunity"
    scholarship["opportunity_url"] = "javascript:alert(1)"
    rejected = client.post("/api/admin/scholarships", headers=headers, json=scholarship)
    assert rejected.status_code == 422


def test_admin_application_stats_requires_admin_authentication(client):
    response = client.get("/api/admin/application-stats")
    assert response.status_code == 401

from datetime import date, timedelta

import main
import models
from tests.conftest import TestingSessionLocal


def sign_in_student(client, monkeypatch):
    monkeypatch.setenv("GOOGLE_CLIENT_ID", "test-client-id")
    monkeypatch.setattr(
        main.id_token,
        "verify_oauth2_token",
        lambda *args: {
            "email": "student@evsu.edu.ph",
            "email_verified": True,
            "sub": "google-student-1",
            "name": "EVSU Student",
        },
    )
    response = client.post(
        "/api/auth/client/google",
        json={"credential": "test-google-id-token-value"},
    )
    assert response.status_code == 200
    return {"Authorization": f"Bearer {response.json()['token']}"}


def complete_student_profile(client, headers):
    response = client.put(
        "/api/client/profile",
        headers=headers,
        json={
            "full_name": "EVSU Student",
            "student_id_number": "EVSU-123",
            "program": "BS Information Technology",
            "year_level": 2,
            "section": "2A",
            "gwa": "1.50",
            "contact_number": "09171234567",
        },
    )
    assert response.status_code == 200
    assert response.json()["is_complete"] is True


def test_student_profile_is_required_and_application_email_comes_from_google(client, monkeypatch, tmp_path):
    monkeypatch.setattr(main, "UPLOAD_DIR", tmp_path)
    headers = sign_in_student(client, monkeypatch)
    incomplete = client.post(
        "/api/applications",
        headers=headers,
        data={"scholarship_id": "1"},
    )
    assert incomplete.status_code == 400
    complete_student_profile(client, headers)

    db = TestingSessionLocal()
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
    db.add(scholarship)
    db.commit()
    scholarship_id = scholarship.id
    db.close()

    response = client.post(
        "/api/applications",
        headers=headers,
        data={"scholarship_id": str(scholarship_id), "notes": "Academic honors"},
        files={"documents": ("proof.pdf", b"%PDF-1.4 proof", "application/pdf")},
    )
    assert response.status_code == 201
    assert response.json()["email"] == "student@evsu.edu.ph"
    assert response.json()["program"] == "BS Information Technology"
    assert response.json()["documents"][0]["original_filename"] == "proof.pdf"

    document = response.json()["documents"][0]
    downloaded = client.get(
        f"/api/applications/{response.json()['id']}/documents/{document['id']}",
        headers=headers,
    )
    assert downloaded.status_code == 200
    assert downloaded.content == b"%PDF-1.4 proof"

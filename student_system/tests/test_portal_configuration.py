import main
import models
from tests.conftest import TestingSessionLocal


def test_swagger_and_openapi_are_disabled(client):
    assert client.get("/docs").status_code == 404
    assert client.get("/redoc").status_code == 404
    assert client.get("/openapi.json").status_code == 404


def test_xampp_frontend_origin_can_call_api(client):
    response = client.options(
        "/api/auth/client/google",
        headers={
            "Origin": "http://localhost",
            "Access-Control-Request-Method": "POST",
            "Access-Control-Request-Headers": "authorization,content-type",
        },
    )
    assert response.status_code == 200
    assert response.headers["access-control-allow-origin"] == "http://localhost"


def test_root_redirect_uses_configured_frontend_url(client, monkeypatch):
    monkeypatch.setenv("SCHOLARHUB_FRONTEND_URL", "http://localhost/custom/public/")

    response = client.get("/", follow_redirects=False)

    assert response.status_code == 307
    assert response.headers["location"] == "http://localhost/custom/public/"


def test_google_sign_in_creates_evSU_student_account(client, monkeypatch):
    claims = {
        "email": "student@evsu.edu.ph",
        "email_verified": True,
        "sub": "google-user-1",
        "name": "EVSU Student",
    }
    monkeypatch.setenv("GOOGLE_CLIENT_ID", "test-client-id")
    monkeypatch.setattr(main.id_token, "verify_oauth2_token", lambda *args: claims)

    response = client.post(
        "/api/auth/client/google",
        json={"credential": "test-google-id-token-value"},
    )
    assert response.status_code == 200
    assert response.json()["user"]["email"] == "student@evsu.edu.ph"
    assert response.json()["token"]


def test_google_sign_in_rejects_unverified_or_non_evsu_account(client, monkeypatch):
    monkeypatch.setenv("GOOGLE_CLIENT_ID", "test-client-id")
    monkeypatch.setattr(
        main.id_token,
        "verify_oauth2_token",
        lambda *args: {
            "email": "student@gmail.com",
            "email_verified": True,
            "sub": "google-user-2",
            "name": "Student",
        },
    )

    response = client.post(
        "/api/auth/client/google",
        json={"credential": "test-google-id-token-value"},
    )
    assert response.status_code == 403


def test_student_password_registration_and_login(client):
    registered = client.post(
        "/api/auth/client/register",
        json={
            "full_name": "EVSU Student",
            "email": "student@evsu.edu.ph",
            "password": "student123",
        },
    )
    assert registered.status_code == 200
    assert registered.json()["email"] == "student@evsu.edu.ph"

    logged_in = client.post(
        "/api/auth/client/login",
        json={
            "email": "student@evsu.edu.ph",
            "password": "student123",
        },
    )
    assert logged_in.status_code == 200
    assert logged_in.json()["user"]["role"] == "client"
    assert logged_in.json()["token"]


def test_student_with_existing_authenticator_can_sign_in_without_code(client, monkeypatch):
    db = TestingSessionLocal()
    db.add(
        models.User(
            full_name="EVSU Student",
            email="student@evsu.edu.ph",
            password_hash=main.hash_password("student123"),
            role="client",
            totp_secret="existing-secret",
            totp_enabled=True,
        )
    )
    db.commit()
    db.close()

    logged_in = client.post(
        "/api/auth/client/login",
        json={"email": "student@evsu.edu.ph", "password": "student123"},
    )
    assert logged_in.status_code == 200
    assert logged_in.json()["token"]

    monkeypatch.setenv("GOOGLE_CLIENT_ID", "test-client-id")
    monkeypatch.setattr(
        main.id_token,
        "verify_oauth2_token",
        lambda *args: {
            "email": "student@evsu.edu.ph",
            "email_verified": True,
            "sub": "google-user-existing",
            "name": "EVSU Student",
        },
    )
    google_login = client.post(
        "/api/auth/client/google",
        json={"credential": "test-google-id-token-value"},
    )
    assert google_login.status_code == 200
    assert google_login.json()["token"]

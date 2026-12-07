import main


def test_email_delivery_uses_configurable_starttls_smtp(monkeypatch):
    connections = []

    class FakeSMTP:
        def __init__(self, host, port, timeout):
            connections.append((host, port, timeout))

        def __enter__(self):
            return self

        def __exit__(self, exc_type, exc_value, traceback):
            return False

        def starttls(self):
            pass

        def login(self, username, password):
            assert username == "scholarship@example.org"
            assert password == "smtp-password"

        def send_message(self, message):
            assert message["To"] == "student@evsu.edu.ph"

    monkeypatch.setenv("SMTP_HOST", "mail.example.org")
    monkeypatch.setenv("SMTP_PORT", "587")
    monkeypatch.setenv("SMTP_SECURITY", "starttls")
    monkeypatch.setenv("SMTP_USER", "scholarship@example.org")
    monkeypatch.setenv("SMTP_PASS", "smtp-password")
    monkeypatch.setattr(main.smtplib, "SMTP", FakeSMTP)

    result = main.send_email_notification(
        "student@evsu.edu.ph",
        "Application update",
        "Your application is under review.",
    )

    assert result == "Sent"
    assert connections == [("mail.example.org", 587, 20)]

import pytest
from fastapi.testclient import TestClient
from sqlalchemy import create_engine
from sqlalchemy.orm import sessionmaker
from sqlalchemy.pool import StaticPool

import models
from database import Base, get_db
from main import app

# One shared in-memory SQLite database, used only by the tests
TEST_ENGINE = create_engine(
    "sqlite://",
    connect_args={"check_same_thread": False},
    poolclass=StaticPool,
)
TestingSessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=TEST_ENGINE)


@pytest.fixture(autouse=True)
def reset_database():
    """Runs before every test: rebuild the tables and insert known data."""
    Base.metadata.drop_all(bind=TEST_ENGINE)
    Base.metadata.create_all(bind=TEST_ENGINE)
    db = TestingSessionLocal()
    db.add_all([
        models.Student(name="Juan Dela Cruz", course="BSIT", year_level=3),
        models.Student(name="Maria Santos", course="BSIT", year_level=2),
        models.Student(name="Pedro Reyes", course="BSCS", year_level=1),
    ])
    db.commit()
    db.close()
    yield


@pytest.fixture
def client():
    """A TestClient whose routes use the test database instead of MySQL."""

    def override_get_db():
        db = TestingSessionLocal()
        try:
            yield db
        finally:
            db.close()

    app.dependency_overrides[get_db] = override_get_db
    yield TestClient(app)
    app.dependency_overrides.clear()

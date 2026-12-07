import os
import re

from sqlalchemy import create_engine, inspect, text
from sqlalchemy.engine import make_url
from sqlalchemy.exc import OperationalError
from sqlalchemy.orm import declarative_base, sessionmaker

DATABASE_URL = os.getenv(
    "DATABASE_URL",
    "mysql+pymysql://root:@localhost:3306/evsu_scholarhub",
)

# SQLite needs this extra option; MySQL does not
connect_args = {"check_same_thread": False} if DATABASE_URL.startswith("sqlite") else {}

engine = create_engine(DATABASE_URL, connect_args=connect_args)
SessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=engine)
Base = declarative_base()


def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()


def ensure_database_exists():
    """MySQL/MariaDB only: create the database if it is missing (no phpMyAdmin step needed)."""
    url = make_url(DATABASE_URL)
    if url.get_backend_name() != "mysql" or not url.database:
        return
    if not re.fullmatch(r"[A-Za-z0-9_]+", url.database):
        raise ValueError(f"Database name in DATABASE_URL must use letters, numbers or _ only: {url.database!r}")
    server_engine = create_engine(url._replace(database=None))  # URL.set() ignores None, so use _replace
    try:
        with server_engine.connect() as conn:
            conn.execute(text(f"CREATE DATABASE IF NOT EXISTS `{url.database}` CHARACTER SET utf8mb4"))
            conn.commit()
    finally:
        server_engine.dispose()


def init_db():
    """Called once at startup: make sure the database and the tables exist."""
    try:
        ensure_database_exists()
        Base.metadata.create_all(bind=engine)
        with engine.begin() as connection:
            columns = {column["name"] for column in inspect(connection).get_columns("scholarships")}
            if "opportunity_url" not in columns:
                connection.execute(
                    text("ALTER TABLE scholarships ADD COLUMN opportunity_url VARCHAR(2048)")
                )
    except OperationalError as exc:
        raise RuntimeError(
            "Could not connect to the database. Start the MySQL module in the XAMPP "
            "Control Panel, then check DATABASE_URL in database.py (user, password, port).\n"
            f"Details: {exc.orig}"
        ) from None



# heeyyy diiibbfdsfasdfdffsdfasdfasdfafd
# pakyuuuu

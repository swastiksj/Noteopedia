import os

class Config:
    SECRET_KEY = os.environ.get("SECRET_KEY", "this_should_be_secret")

    # Set MYSQL_DATABASE_URL to the MySQL connection string; SQLite is for local development.
    SQLALCHEMY_DATABASE_URI = (
        os.environ.get("MYSQL_DATABASE_URL")
        or os.environ.get("DATABASE_URL")
        or "sqlite:///notes.db"
    )
    if SQLALCHEMY_DATABASE_URI.startswith("mysql://"):
        SQLALCHEMY_DATABASE_URI = SQLALCHEMY_DATABASE_URI.replace(
            "mysql://", "mysql+pymysql://", 1
        )

    PHP_PDF_SERVICE_URL = os.environ.get("PHP_PDF_SERVICE_URL", "")
    if PHP_PDF_SERVICE_URL and not PHP_PDF_SERVICE_URL.startswith(("http://", "https://")):
        PHP_PDF_SERVICE_URL = f"https://{PHP_PDF_SERVICE_URL}"
    UPLOAD_SIGNING_SECRET = os.environ.get("UPLOAD_SIGNING_SECRET", "")
    MAX_CONTENT_LENGTH = 50 * 1024 * 1024

    SQLALCHEMY_TRACK_MODIFICATIONS = False

    # Google Gemini API Key (from env var, fallback only for local testing)
    GOOGLE_GEMINI_API_KEY = os.environ.get("GOOGLE_GEMINI_API_KEY", "your_fallback_gemini_key")

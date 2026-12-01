from flask import Flask
from flask_sqlalchemy import SQLAlchemy
from flask_login import LoginManager
from dotenv import load_dotenv
from sqlalchemy import inspect, text

load_dotenv()  # Load .env file for local development

from .config import Config  # Updated Config class

db = SQLAlchemy()
login_manager = LoginManager()
login_manager.login_view = 'main.admin_login'

def create_app():
    app = Flask(__name__)
    app.config.from_object(Config)  # Load config

    # Initialize extensions
    db.init_app(app)
    login_manager.init_app(app)

    # Register routes
    from .routes import main
    from .models import Note
    app.register_blueprint(main)

    # Setup database and add PDF storage to databases created by earlier versions.
    with app.app_context():
        db.create_all()
        note_columns = {column["name"] for column in inspect(db.engine).get_columns("note")}
        if "pdf_data" not in note_columns:
            column_type = Note.__table__.c.pdf_data.type.compile(dialect=db.engine.dialect)
            with db.engine.begin() as connection:
                connection.execute(text(f"ALTER TABLE note ADD COLUMN pdf_data {column_type}"))

    return app

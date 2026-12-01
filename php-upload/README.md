# PHP PDF service

The Flask site forwards administrator uploads to this PHP service. PHP stores each
PDF in the shared MySQL `note.pdf_data` column and serves downloads from that
same table.

## Database setup

Create a MySQL database and run `schema.sql` against it. Flask and the PHP service
must use the same database. Set `MYSQL_DATABASE_URL` to the same MySQL connection
URL on both Render services.

## Render setup

Deploy the repository Blueprint in `render.yaml`. It creates a separate Docker
web service for this PHP app and wires its host into Flask as
`PHP_PDF_SERVICE_URL`. The Blueprint generates one strong signing secret in a
shared environment group for both services. Sync the Blueprint after changing
`render.yaml`; keep the generated secret private.

Set `MYSQL_DATABASE_URL` to the same MySQL connection URL on both services.

## Local setup

Set `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`, `MYSQL_USER`, and
`MYSQL_PASSWORD` for the PHP service. Run it with Apache/PHP 8.3 and PDO MySQL
enabled. Set `PHP_PDF_SERVICE_URL` on Flask to the PHP server URL, and use the
same `UPLOAD_SIGNING_SECRET` on both applications.

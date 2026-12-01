#!/bin/sh
# Crea la base `testing` la primera vez que arranca el volumen de Postgres.
# Los tests corren contra PostgreSQL (el mismo motor que producción), nunca
# contra SQLite, y en una base separada de la de desarrollo.
set -eu
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<SQL
CREATE DATABASE testing OWNER "$POSTGRES_USER";
SQL

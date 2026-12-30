-- IT 110 Activity: Cookies, Sessions and PostgreSQL
--
-- Step 1: create the database first (run this line on its own):
--     CREATE DATABASE classwall;
--
-- Step 2: open a Query Tool on the classwall database and run this file.

CREATE TABLE IF NOT EXISTS messages (
    id         INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    author     VARCHAR(50) NOT NULL,
    body       TEXT        NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- The website logs in with its own limited account instead of "postgres".
-- It can only read and add messages. The password is for local use only.
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'classwall_app') THEN
        CREATE ROLE classwall_app LOGIN PASSWORD 'classwall_local';
    END IF;
END
$$;

GRANT SELECT, INSERT ON messages TO classwall_app;

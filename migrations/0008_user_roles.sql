ALTER TABLE users
    MODIFY role VARCHAR(20) NOT NULL DEFAULT 'mahasiswa',
    ADD CONSTRAINT fk_users_role FOREIGN KEY (role) REFERENCES roles(code),
    ADD COLUMN initial_role VARCHAR(20) NULL UNIQUE,
    ADD CONSTRAINT fk_initial_role FOREIGN KEY (initial_role) REFERENCES roles(code),
    ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN last_login_at DATETIME NULL;

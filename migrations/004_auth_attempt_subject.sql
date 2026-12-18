ALTER TABLE auth_attempts
    ADD COLUMN subject VARCHAR(255) NOT NULL DEFAULT '',
    ADD KEY auth_attempts_subject (subject, action, created_at)

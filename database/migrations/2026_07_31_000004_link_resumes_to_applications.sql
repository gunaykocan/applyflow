ALTER TABLE applications
    ADD COLUMN resume_id BIGINT UNSIGNED NULL AFTER user_id,
    ADD CONSTRAINT applications_resume_fk
        FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL,
    ADD INDEX applications_resume_idx (resume_id);

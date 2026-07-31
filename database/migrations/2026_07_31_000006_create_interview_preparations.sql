CREATE TABLE IF NOT EXISTS application_interview_preparations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    interview_type VARCHAR(30) NOT NULL DEFAULT 'hr',
    scheduled_at DATETIME NULL,
    interviewer_name VARCHAR(120) NULL,
    interviewer_role VARCHAR(160) NULL,
    meeting_url VARCHAR(2048) NULL,
    company_research TEXT NULL,
    role_pitch TEXT NULL,
    star_story TEXT NULL,
    technical_focus TEXT NULL,
    questions_to_ask TEXT NULL,
    closing_notes TEXT NULL,
    confidence TINYINT UNSIGNED NOT NULL DEFAULT 3,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT application_interview_preparations_application_fk
        FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT application_interview_preparations_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    UNIQUE INDEX application_interview_preparations_application_unique (application_id),
    INDEX application_interview_preparations_user_schedule_idx (user_id, scheduled_at)
) ENGINE=InnoDB;

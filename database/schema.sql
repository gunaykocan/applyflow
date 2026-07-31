CREATE DATABASE IF NOT EXISTS applyflow
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE applyflow;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resumes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    original_name VARCHAR(190) NOT NULL,
    stored_name CHAR(52) NOT NULL UNIQUE,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT resumes_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX resumes_user_created_idx (user_id, created_at),
    INDEX resumes_user_primary_idx (user_id, is_primary)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    resume_id BIGINT UNSIGNED NULL,
    company_name VARCHAR(160) NOT NULL,
    position VARCHAR(160) NOT NULL,
    job_url VARCHAR(2048) NULL,
    job_description MEDIUMTEXT NULL,
    employment_type VARCHAR(30) NULL,
    work_model VARCHAR(30) NULL,
    location VARCHAR(160) NULL,
    salary_expectation DECIMAL(12, 2) NULL,
    currency CHAR(3) NOT NULL DEFAULT 'TRY',
    status VARCHAR(40) NOT NULL DEFAULT 'saved',
    application_date DATE NULL,
    deadline DATE NULL,
    follow_up_date DATE NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT applications_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT applications_resume_fk
        FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL,
    INDEX applications_user_status_idx (user_id, status),
    INDEX applications_resume_idx (resume_id),
    INDEX applications_follow_up_idx (follow_up_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_requirements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    content VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'prepare',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT application_requirements_application_fk
        FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT application_requirements_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX application_requirements_application_order_idx (application_id, sort_order),
    INDEX application_requirements_user_status_idx (user_id, status)
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS application_activities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    event_type VARCHAR(40) NOT NULL,
    from_status VARCHAR(40) NULL,
    to_status VARCHAR(40) NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT application_activities_application_fk
        FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT application_activities_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX application_activities_user_created_idx (user_id, created_at),
    INDEX application_activities_application_created_idx (application_id, created_at)
) ENGINE=InnoDB;

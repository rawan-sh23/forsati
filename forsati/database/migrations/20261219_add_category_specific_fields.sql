ALTER TABLE categories
    ADD COLUMN type_key VARCHAR(32) NOT NULL DEFAULT 'general';

UPDATE categories
SET type_key = CASE
    WHEN name_en = 'Free Courses' OR name_ar = 'دورات مجانية' THEN 'course'
    WHEN name_en = 'Scholarships' OR name_ar = 'منح دراسية' THEN 'scholarship'
    WHEN name_en = 'Volunteering' OR name_ar = 'تطوع' THEN 'volunteer'
    ELSE 'general'
END;

ALTER TABLE opportunities
    MODIFY COLUMN organization VARCHAR(255) NULL;

ALTER TABLE opportunities
    ADD COLUMN country VARCHAR(120) NULL AFTER location,
    ADD COLUMN university VARCHAR(255) NULL AFTER country,
    ADD COLUMN event_date DATE NULL AFTER deadline,
    ADD COLUMN course_instructor VARCHAR(255) NULL AFTER organization,
    ADD COLUMN course_duration VARCHAR(100) NULL AFTER course_instructor;

CREATE TABLE opportunity_videos (
    id INT NOT NULL AUTO_INCREMENT,
    opportunity_id INT NOT NULL,
    video_url VARCHAR(512) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_opportunity_videos_opportunity_order (opportunity_id, sort_order),
    CONSTRAINT fk_opportunity_videos_opportunity
        FOREIGN KEY (opportunity_id) REFERENCES opportunities (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

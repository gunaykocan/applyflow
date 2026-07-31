INSERT INTO application_activities (
    application_id,
    user_id,
    event_type,
    from_status,
    to_status,
    description,
    created_at
)
SELECT
    applications.id,
    applications.user_id,
    'created',
    NULL,
    applications.status,
    'Mevcut başvuru aktivite geçmişine eklendi.',
    applications.created_at
FROM applications
WHERE NOT EXISTS (
    SELECT 1
    FROM application_activities
    WHERE application_activities.application_id = applications.id
);

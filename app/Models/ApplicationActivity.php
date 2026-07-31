<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ApplicationActivity
{
    public const CREATED = 'created';
    public const UPDATED = 'updated';
    public const STATUS_CHANGED = 'status_changed';
    public const INTERVIEW_PREPARED = 'interview_prepared';

    public function record(
        int $applicationId,
        int $userId,
        string $eventType,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $description = null
    ): int {
        $statement = Database::connection()->prepare(
            'INSERT INTO application_activities (
                application_id, user_id, event_type, from_status, to_status, description
            ) VALUES (
                :application_id, :user_id, :event_type, :from_status, :to_status, :description
            )'
        );
        $statement->execute([
            'application_id' => $applicationId,
            'user_id' => $userId,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'description' => $description,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentForUser(int $userId, int $limit = 10): array
    {
        $statement = Database::connection()->prepare(
            'SELECT
                activity.id,
                activity.application_id,
                activity.event_type,
                activity.from_status,
                activity.to_status,
                activity.description,
                activity.created_at,
                applications.company_name,
                applications.position
            FROM application_activities AS activity
            INNER JOIN applications ON applications.id = activity.application_id
            WHERE activity.user_id = :user_id
            ORDER BY activity.created_at DESC, activity.id DESC
            LIMIT ' . max(1, min($limit, 30))
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function forApplication(int $applicationId, int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM application_activities
            WHERE application_id = :application_id AND user_id = :user_id
            ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([
            'application_id' => $applicationId,
            'user_id' => $userId,
        ]);

        return $statement->fetchAll();
    }
}

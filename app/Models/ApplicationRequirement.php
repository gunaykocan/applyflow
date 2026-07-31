<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;

final class ApplicationRequirement
{
    public const STATUSES = ['ready', 'prepare', 'ask'];

    public const STATUS_LABELS = [
        'ready' => 'Hazırım',
        'prepare' => 'Hazırlanmalıyım',
        'ask' => 'Görüşmede sor',
    ];

    /** @return array<int, array<string, mixed>> */
    public function forApplication(int $applicationId, int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, application_id, content, status, sort_order
            FROM application_requirements
            WHERE application_id = :application_id AND user_id = :user_id
            ORDER BY sort_order ASC, id ASC'
        );
        $statement->execute([
            'application_id' => $applicationId,
            'user_id' => $userId,
        ]);

        return $statement->fetchAll();
    }

    /** @param array<int, array{content: string, status: string, sort_order: int}> $requirements */
    public function syncForApplication(int $applicationId, int $userId, array $requirements): void
    {
        if ((new Application())->findForUser($applicationId, $userId) === null) {
            throw new InvalidArgumentException('Application does not belong to the selected user.');
        }

        $delete = Database::connection()->prepare(
            'DELETE FROM application_requirements
            WHERE application_id = :application_id AND user_id = :user_id'
        );
        $delete->execute([
            'application_id' => $applicationId,
            'user_id' => $userId,
        ]);

        if ($requirements === []) {
            return;
        }

        $insert = Database::connection()->prepare(
            'INSERT INTO application_requirements (
                application_id, user_id, content, status, sort_order
            ) VALUES (
                :application_id, :user_id, :content, :status, :sort_order
            )'
        );

        foreach ($requirements as $requirement) {
            if (! in_array($requirement['status'], self::STATUSES, true)) {
                throw new InvalidArgumentException('Invalid application requirement status.');
            }

            $insert->execute([
                'application_id' => $applicationId,
                'user_id' => $userId,
                'content' => $requirement['content'],
                'status' => $requirement['status'],
                'sort_order' => $requirement['sort_order'],
            ]);
        }
    }
}

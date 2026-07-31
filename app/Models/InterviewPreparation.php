<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;

final class InterviewPreparation
{
    public const TYPES = ['hr', 'technical', 'case', 'final', 'other'];

    public const TYPE_LABELS = [
        'hr' => 'İK görüşmesi',
        'technical' => 'Teknik görüşme',
        'case' => 'Vaka / canlı çalışma',
        'final' => 'Final görüşmesi',
        'other' => 'Diğer',
    ];

    private const PROGRESS_FIELDS = [
        'scheduled_at',
        'company_research',
        'role_pitch',
        'star_story',
        'technical_focus',
        'questions_to_ask',
    ];

    /** @return array<string, mixed>|null */
    public function findForApplication(int $applicationId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM application_interview_preparations
            WHERE application_id = :application_id AND user_id = :user_id
            LIMIT 1'
        );
        $statement->execute([
            'application_id' => $applicationId,
            'user_id' => $userId,
        ]);
        $preparation = $statement->fetch();

        return is_array($preparation) ? $preparation : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function forUserIndexed(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM application_interview_preparations WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $indexed = [];

        foreach ($statement->fetchAll() as $preparation) {
            $indexed[(int) $preparation['application_id']] = $preparation;
        }

        return $indexed;
    }

    /** @param array<string, mixed> $data */
    public function upsertForApplication(int $applicationId, int $userId, array $data): void
    {
        if ((new Application())->findForUser($applicationId, $userId) === null) {
            throw new InvalidArgumentException('Application does not belong to the selected user.');
        }

        if (! in_array($data['interview_type'], self::TYPES, true)) {
            throw new InvalidArgumentException('Invalid interview type.');
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO application_interview_preparations (
                application_id, user_id, interview_type, scheduled_at, interviewer_name,
                interviewer_role, meeting_url, company_research, role_pitch, star_story,
                technical_focus, questions_to_ask, closing_notes, confidence
            ) VALUES (
                :application_id, :user_id, :interview_type, :scheduled_at, :interviewer_name,
                :interviewer_role, :meeting_url, :company_research, :role_pitch, :star_story,
                :technical_focus, :questions_to_ask, :closing_notes, :confidence
            ) ON DUPLICATE KEY UPDATE
                interview_type = VALUES(interview_type),
                scheduled_at = VALUES(scheduled_at),
                interviewer_name = VALUES(interviewer_name),
                interviewer_role = VALUES(interviewer_role),
                meeting_url = VALUES(meeting_url),
                company_research = VALUES(company_research),
                role_pitch = VALUES(role_pitch),
                star_story = VALUES(star_story),
                technical_focus = VALUES(technical_focus),
                questions_to_ask = VALUES(questions_to_ask),
                closing_notes = VALUES(closing_notes),
                confidence = VALUES(confidence)'
        );
        $statement->execute(array_merge([
            'application_id' => $applicationId,
            'user_id' => $userId,
        ], $data));
    }

    /** @return array{completed: int, total: int, percentage: int} */
    public static function progress(?array $preparation): array
    {
        $completed = 0;

        foreach (self::PROGRESS_FIELDS as $field) {
            if (trim((string) ($preparation[$field] ?? '')) !== '') {
                $completed++;
            }
        }

        $total = count(self::PROGRESS_FIELDS);

        return [
            'completed' => $completed,
            'total' => $total,
            'percentage' => (int) round($completed / $total * 100),
        ];
    }
}

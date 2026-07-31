<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;

final class Application
{
    public const STATUSES = [
        'saved',
        'applied',
        'hr_interview',
        'technical_interview',
        'offer',
        'rejected',
        'withdrawn',
    ];

    /** @return array<int, array<string, mixed>> */
    public function searchForUser(int $userId, string $query = '', string $status = ''): array
    {
        $sql = 'SELECT applications.*, resumes.title AS resume_title,
                COALESCE(requirement_summary.requirement_total, 0) AS requirement_total,
                COALESCE(requirement_summary.requirement_ready, 0) AS requirement_ready,
                COALESCE(requirement_summary.requirement_prepare, 0) AS requirement_prepare,
                COALESCE(requirement_summary.requirement_ask, 0) AS requirement_ask
            FROM applications
            LEFT JOIN resumes
                ON resumes.id = applications.resume_id
                AND resumes.user_id = applications.user_id
            LEFT JOIN (
                SELECT application_id, user_id,
                    COUNT(*) AS requirement_total,
                    SUM(status = \'ready\') AS requirement_ready,
                    SUM(status = \'prepare\') AS requirement_prepare,
                    SUM(status = \'ask\') AS requirement_ask
                FROM application_requirements
                GROUP BY application_id, user_id
            ) AS requirement_summary
                ON requirement_summary.application_id = applications.id
                AND requirement_summary.user_id = applications.user_id
            WHERE applications.user_id = :user_id';
        $parameters = ['user_id' => $userId];

        if ($query !== '') {
            $sql .= ' AND (
                applications.company_name LIKE :company_query
                OR applications.position LIKE :position_query
                OR applications.location LIKE :location_query
            )';
            $searchTerm = '%' . $query . '%';
            $parameters['company_query'] = $searchTerm;
            $parameters['position_query'] = $searchTerm;
            $parameters['location_query'] = $searchTerm;
        }

        if ($status !== '') {
            $sql .= ' AND applications.status = :status';
            $parameters['status'] = $status;
        }

        $sql .= " ORDER BY
            CASE applications.status
                WHEN 'offer' THEN 1
                WHEN 'technical_interview' THEN 2
                WHEN 'hr_interview' THEN 3
                WHEN 'applied' THEN 4
                WHEN 'saved' THEN 5
                ELSE 6
            END,
            CASE WHEN applications.follow_up_date IS NULL THEN 1 ELSE 0 END,
            applications.follow_up_date ASC,
            applications.updated_at DESC";

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findForUser(int $applicationId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT applications.*, resumes.title AS resume_title,
                COALESCE(requirement_summary.requirement_total, 0) AS requirement_total,
                COALESCE(requirement_summary.requirement_ready, 0) AS requirement_ready,
                COALESCE(requirement_summary.requirement_prepare, 0) AS requirement_prepare,
                COALESCE(requirement_summary.requirement_ask, 0) AS requirement_ask
            FROM applications
            LEFT JOIN resumes
                ON resumes.id = applications.resume_id
                AND resumes.user_id = applications.user_id
            LEFT JOIN (
                SELECT application_id, user_id,
                    COUNT(*) AS requirement_total,
                    SUM(status = \'ready\') AS requirement_ready,
                    SUM(status = \'prepare\') AS requirement_prepare,
                    SUM(status = \'ask\') AS requirement_ask
                FROM application_requirements
                GROUP BY application_id, user_id
            ) AS requirement_summary
                ON requirement_summary.application_id = applications.id
                AND requirement_summary.user_id = applications.user_id
            WHERE applications.id = :id AND applications.user_id = :user_id
            LIMIT 1'
        );
        $statement->execute([
            'id' => $applicationId,
            'user_id' => $userId,
        ]);
        $application = $statement->fetch();

        return is_array($application) ? $application : null;
    }

    /** @param array<string, mixed> $data */
    public function create(int $userId, array $data): int
    {
        $data['resume_id'] = $this->validatedResumeId($data['resume_id'] ?? null, $userId);
        $data['job_description'] = $data['job_description'] ?? null;
        $statement = Database::connection()->prepare(
            'INSERT INTO applications (
                user_id, resume_id, company_name, position, job_url, job_description, employment_type, work_model,
                location, salary_expectation, currency, status, application_date,
                deadline, follow_up_date, notes
            ) VALUES (
                :user_id, :resume_id, :company_name, :position, :job_url, :job_description, :employment_type, :work_model,
                :location, :salary_expectation, :currency, :status, :application_date,
                :deadline, :follow_up_date, :notes
            )'
        );
        $statement->execute(array_merge(['user_id' => $userId], $data));

        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateForUser(int $applicationId, int $userId, array $data): bool
    {
        $data['resume_id'] = $this->validatedResumeId($data['resume_id'] ?? null, $userId);
        $data['job_description'] = $data['job_description'] ?? null;
        $statement = Database::connection()->prepare(
            'UPDATE applications SET
                resume_id = :resume_id,
                company_name = :company_name,
                position = :position,
                job_url = :job_url,
                job_description = :job_description,
                employment_type = :employment_type,
                work_model = :work_model,
                location = :location,
                salary_expectation = :salary_expectation,
                currency = :currency,
                status = :status,
                application_date = :application_date,
                deadline = :deadline,
                follow_up_date = :follow_up_date,
                notes = :notes
            WHERE id = :id AND user_id = :user_id'
        );

        return $statement->execute(array_merge($data, [
            'id' => $applicationId,
            'user_id' => $userId,
        ]));
    }

    public function updateStatusForUser(int $applicationId, int $userId, string $status): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE applications SET status = :status WHERE id = :id AND user_id = :user_id'
        );
        return $statement->execute([
            'status' => $status,
            'id' => $applicationId,
            'user_id' => $userId,
        ]);
    }

    public function deleteForUser(int $applicationId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM applications WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'id' => $applicationId,
            'user_id' => $userId,
        ]);

        return $statement->rowCount() > 0;
    }

    /** @return array{total: int, active: int, interviews: int, offers: int, overdue: int} */
    public function summaryForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status NOT IN ('rejected', 'withdrawn')), 0) AS active,
                COALESCE(SUM(status IN ('hr_interview', 'technical_interview')), 0) AS interviews,
                COALESCE(SUM(status = 'offer'), 0) AS offers,
                COALESCE(SUM(
                    follow_up_date < CURRENT_DATE()
                    AND status NOT IN ('rejected', 'withdrawn')
                ), 0) AS overdue
            FROM applications
            WHERE user_id = :user_id"
        );
        $statement->execute(['user_id' => $userId]);
        $summary = $statement->fetch() ?: [];

        return [
            'total' => (int) ($summary['total'] ?? 0),
            'active' => (int) ($summary['active'] ?? 0),
            'interviews' => (int) ($summary['interviews'] ?? 0),
            'offers' => (int) ($summary['offers'] ?? 0),
            'overdue' => (int) ($summary['overdue'] ?? 0),
        ];
    }

    /** @return array<string, int> */
    public function countsByStatusForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT status, COUNT(*) AS total FROM applications WHERE user_id = :user_id GROUP BY status'
        );
        $statement->execute(['user_id' => $userId]);
        $counts = array_fill_keys(self::STATUSES, 0);

        foreach ($statement->fetchAll() as $row) {
            $status = (string) ($row['status'] ?? '');

            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['total'];
            }
        }

        return $counts;
    }

    /** @return array{total: int, interview: int, offers: int, active: int, planned: int, requirements: int, ready: int, interview_rate: int, offer_rate: int, planning_rate: int, readiness_rate: int} */
    public function analyticsForUser(int $userId): array
    {
        $applicationStatement = Database::connection()->prepare(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status IN ('hr_interview', 'technical_interview', 'offer')), 0) AS interview_total,
                COALESCE(SUM(status = 'offer'), 0) AS offer_total,
                COALESCE(SUM(status NOT IN ('rejected', 'withdrawn')), 0) AS active_total,
                COALESCE(SUM(
                    status NOT IN ('rejected', 'withdrawn')
                    AND follow_up_date IS NOT NULL
                ), 0) AS planned_total
            FROM applications
            WHERE user_id = :user_id"
        );
        $applicationStatement->execute(['user_id' => $userId]);
        $applicationData = $applicationStatement->fetch() ?: [];

        $requirementStatement = Database::connection()->prepare(
            "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'ready'), 0) AS ready_total
            FROM application_requirements
            WHERE user_id = :user_id"
        );
        $requirementStatement->execute(['user_id' => $userId]);
        $requirementData = $requirementStatement->fetch() ?: [];

        $total = (int) ($applicationData['total'] ?? 0);
        $interview = (int) ($applicationData['interview_total'] ?? 0);
        $offers = (int) ($applicationData['offer_total'] ?? 0);
        $active = (int) ($applicationData['active_total'] ?? 0);
        $planned = (int) ($applicationData['planned_total'] ?? 0);
        $requirements = (int) ($requirementData['total'] ?? 0);
        $ready = (int) ($requirementData['ready_total'] ?? 0);

        return [
            'total' => $total,
            'interview' => $interview,
            'offers' => $offers,
            'active' => $active,
            'planned' => $planned,
            'requirements' => $requirements,
            'ready' => $ready,
            'interview_rate' => $total > 0 ? (int) round($interview / $total * 100) : 0,
            'offer_rate' => $total > 0 ? (int) round($offers / $total * 100) : 0,
            'planning_rate' => $active > 0 ? (int) round($planned / $active * 100) : 0,
            'readiness_rate' => $requirements > 0 ? (int) round($ready / $requirements * 100) : 0,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function upcomingForUser(int $userId, int $limit = 3): array
    {
        $statement = Database::connection()->prepare(
            "SELECT id, company_name, position, status, follow_up_date
            FROM applications
            WHERE user_id = :user_id
                AND follow_up_date IS NOT NULL
                AND status NOT IN ('rejected', 'withdrawn')
            ORDER BY follow_up_date ASC
            LIMIT " . max(1, min($limit, 10))
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    private function validatedResumeId(mixed $resumeId, int $userId): ?int
    {
        if ($resumeId === null || $resumeId === '') {
            return null;
        }

        $normalizedId = is_int($resumeId) ? $resumeId : (ctype_digit((string) $resumeId) ? (int) $resumeId : 0);

        if ($normalizedId < 1 || (new Resume())->findForUser($normalizedId, $userId) === null) {
            throw new InvalidArgumentException('Resume does not belong to the selected user.');
        }

        return $normalizedId;
    }
}

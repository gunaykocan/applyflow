<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class Resume
{
    /** @return array<int, array<string, mixed>> */
    public function allForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT resumes.*,
                (SELECT COUNT(*) FROM applications
                    WHERE applications.resume_id = resumes.id
                    AND applications.user_id = resumes.user_id) AS usage_count
            FROM resumes
            WHERE resumes.user_id = :user_id
            ORDER BY resumes.is_primary DESC, resumes.created_at DESC, resumes.id DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findForUser(int $resumeId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM resumes WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $statement->execute([
            'id' => $resumeId,
            'user_id' => $userId,
        ]);
        $resume = $statement->fetch();

        return is_array($resume) ? $resume : null;
    }

    public function create(
        int $userId,
        string $title,
        string $originalName,
        string $storedName,
        string $mimeType,
        int $fileSize
    ): int {
        $statement = Database::connection()->prepare(
            'INSERT INTO resumes (
                user_id, title, original_name, stored_name, mime_type, file_size, is_primary
            ) VALUES (
                :user_id, :title, :original_name, :stored_name, :mime_type, :file_size,
                (SELECT IF(COUNT(*) = 0, 1, 0) FROM resumes AS existing WHERE existing.user_id = :primary_user_id)
            )'
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => $title,
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'primary_user_id' => $userId,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function setPrimaryForUser(int $resumeId, int $userId): bool
    {
        if ($this->findForUser($resumeId, $userId) === null) {
            return false;
        }

        $connection = Database::connection();
        $ownsTransaction = ! $connection->inTransaction();

        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $reset = $connection->prepare('UPDATE resumes SET is_primary = 0 WHERE user_id = :user_id');
            $reset->execute(['user_id' => $userId]);

            $select = $connection->prepare(
                'UPDATE resumes SET is_primary = 1 WHERE id = :id AND user_id = :user_id'
            );
            $select->execute([
                'id' => $resumeId,
                'user_id' => $userId,
            ]);

            if ($ownsTransaction) {
                $connection->commit();
            }

            return true;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    public function deleteForUser(int $resumeId, int $userId): bool
    {
        $resume = $this->findForUser($resumeId, $userId);

        if ($resume === null) {
            return false;
        }

        $connection = Database::connection();
        $ownsTransaction = ! $connection->inTransaction();

        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $delete = $connection->prepare('DELETE FROM resumes WHERE id = :id AND user_id = :user_id');
            $delete->execute([
                'id' => $resumeId,
                'user_id' => $userId,
            ]);

            if ((int) $resume['is_primary'] === 1) {
                $replacement = $connection->prepare(
                    'SELECT id FROM resumes WHERE user_id = :user_id ORDER BY created_at DESC, id DESC LIMIT 1'
                );
                $replacement->execute(['user_id' => $userId]);
                $replacementId = $replacement->fetchColumn();

                if ($replacementId !== false) {
                    $promote = $connection->prepare(
                        'UPDATE resumes SET is_primary = 1 WHERE id = :id AND user_id = :user_id'
                    );
                    $promote->execute([
                        'id' => (int) $replacementId,
                        'user_id' => $userId,
                    ]);
                }
            }

            if ($ownsTransaction) {
                $connection->commit();
            }

            return $delete->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }
}

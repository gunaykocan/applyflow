<?php

declare(strict_types=1);

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

function applyflowTableExists(PDO $connection, string $table): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = :table
        LIMIT 1'
    );
    $statement->execute(['table' => $table]);

    return $statement->fetchColumn() !== false;
}

function applyflowColumnExists(PDO $connection, string $table, string $column): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column
        LIMIT 1'
    );
    $statement->execute([
        'table' => $table,
        'column' => $column,
    ]);

    return $statement->fetchColumn() !== false;
}

function applyflowMigrationIsReflected(PDO $connection, string $migration): bool
{
    return match ($migration) {
        '2026_07_30_000001_create_application_activities.sql' =>
            applyflowTableExists($connection, 'application_activities'),
        '2026_07_30_000003_create_resumes.sql' =>
            applyflowTableExists($connection, 'resumes'),
        '2026_07_31_000004_link_resumes_to_applications.sql' =>
            applyflowColumnExists($connection, 'applications', 'resume_id'),
        '2026_07_31_000005_add_job_memory.sql' =>
            applyflowColumnExists($connection, 'applications', 'job_description')
            && applyflowTableExists($connection, 'application_requirements'),
        '2026_07_31_000006_create_interview_preparations.sql' =>
            applyflowTableExists($connection, 'application_interview_preparations'),
        default => false,
    };
}

try {
    $connection = Database::connection();
    $connection->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    $migrationFiles = glob(__DIR__ . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . '*.sql') ?: [];
    sort($migrationFiles, SORT_STRING);
    $applied = 0;
    $baselined = 0;

    foreach ($migrationFiles as $migrationFile) {
        $migration = basename($migrationFile);
        $check = $connection->prepare('SELECT 1 FROM schema_migrations WHERE migration = :migration LIMIT 1');
        $check->execute(['migration' => $migration]);

        if ($check->fetchColumn() !== false) {
            fwrite(STDOUT, '[skip] ' . $migration . PHP_EOL);
            continue;
        }

        if (applyflowMigrationIsReflected($connection, $migration)) {
            $record = $connection->prepare('INSERT INTO schema_migrations (migration) VALUES (:migration)');
            $record->execute(['migration' => $migration]);
            $baselined++;
            fwrite(STDOUT, '[baseline] ' . $migration . PHP_EOL);
            continue;
        }

        $sql = file_get_contents($migrationFile);

        if (! is_string($sql) || trim($sql) === '') {
            throw new RuntimeException('Migration is empty: ' . $migration);
        }

        $connection->exec($sql);
        $record = $connection->prepare('INSERT INTO schema_migrations (migration) VALUES (:migration)');
        $record->execute(['migration' => $migration]);
        $applied++;

        fwrite(STDOUT, '[applied] ' . $migration . PHP_EOL);
    }

    fwrite(STDOUT, sprintf(
        'Migration complete. %d new migration(s), %d baselined.%s',
        $applied,
        $baselined,
        PHP_EOL
    ));
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

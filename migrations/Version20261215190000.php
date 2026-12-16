<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates personal workspaces and a task series for each workspace.
 */
final class Version20261215190000 extends AbstractMigration
{
    /**
     * Describes the workspace and series schema.
     */
    public function getDescription(): string
    {
        return 'Create personal workspaces and task series';
    }

    /**
     * Creates the tables and provisions workspaces for existing users.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE workspace (
                uuid UUID PRIMARY KEY,
                owner_user_id INTEGER NOT NULL UNIQUE REFERENCES app_user (id) ON DELETE CASCADE
            )',
        );
        $this->addSql(
            "CREATE TABLE task_series (
                workspace_uuid UUID PRIMARY KEY REFERENCES workspace (uuid) ON DELETE CASCADE,
                prefix TEXT NOT NULL CHECK (btrim(prefix) <> ''),
                digit_count INTEGER NOT NULL CHECK (digit_count > 0),
                next_number INTEGER NOT NULL DEFAULT 1 CHECK (next_number > 0)
            )",
        );

        if (!$schema->hasTable('app_user')) {
            return;
        }

        $prefix = $_SERVER['TASK_KEY_PREFIX'] ?? $_ENV['TASK_KEY_PREFIX'] ?? 'ZEN';
        $digitCount = filter_var(
            $_SERVER['TASK_KEY_DIGITS'] ?? $_ENV['TASK_KEY_DIGITS'] ?? 5,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );
        $this->abortIf(
            !is_string($prefix) || trim($prefix) === '' || $digitCount === false,
            'Task keys require a prefix and a positive digit count.',
        );

        foreach ($this->connection->iterateColumn('SELECT id FROM app_user') as $ownerUserId) {
            $uuid = Uuid::generate();
            $this->addSql('INSERT INTO workspace (uuid, owner_user_id) VALUES (?, ?)', [$uuid, $ownerUserId]);
            $this->addSql(
                'INSERT INTO task_series (workspace_uuid, prefix, digit_count) VALUES (?, ?, ?)',
                [$uuid, $prefix, $digitCount],
            );
        }
    }

    /**
     * Removes workspaces and their task series.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE task_series');
        $this->addSql('DROP TABLE workspace');
    }
}

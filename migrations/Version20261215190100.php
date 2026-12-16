<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates workspace-owned tasks with stable UUIDs and local task keys.
 */
final class Version20261215190100 extends AbstractMigration
{
    /**
     * Describes the task schema introduced by this migration.
     */
    public function getDescription(): string
    {
        return 'Create tasks';
    }

    /**
     * Creates the tasks and enforces unique numbers and keys within each workspace.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE task (
                uuid UUID PRIMARY KEY,
                workspace_uuid UUID NOT NULL REFERENCES workspace (uuid) ON DELETE CASCADE,
                task_number INTEGER NOT NULL CHECK (task_number > 0),
                task_key TEXT NOT NULL,
                title TEXT NOT NULL CHECK (btrim(title) <> ''),
                description TEXT NOT NULL DEFAULT '',
                done BOOLEAN NOT NULL DEFAULT FALSE,
                UNIQUE (workspace_uuid, task_number),
                UNIQUE (workspace_uuid, task_key)
            )
            SQL);
    }

    /**
     * Removes the tasks table.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE task');
    }
}

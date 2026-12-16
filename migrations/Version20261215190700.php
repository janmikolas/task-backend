<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds task versions and a history of saved changes.
 */
final class Version20261215190700 extends AbstractMigration
{
    /**
     * Describes the task revision schema.
     */
    public function getDescription(): string
    {
        return 'Add task versions and task history';
    }

    /**
     * Assigns existing tasks an initial version and creates the history table.
     */
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE jm_task ADD COLUMN version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0)');
        $this->addSql(<<<'SQL'
            CREATE TABLE jm_task_history (
                task_uuid UUID NOT NULL REFERENCES jm_task (uuid) ON DELETE CASCADE,
                version INTEGER NOT NULL CHECK (version > 0),
                author TEXT NOT NULL,
                changed_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT statement_timestamp(),
                changes JSONB NOT NULL CHECK (jsonb_typeof(changes) = 'array'),
                PRIMARY KEY (task_uuid, version)
            )
            SQL);
    }

    /**
     * Drops the task revision schema.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE jm_task_history');
        $this->addSql('ALTER TABLE jm_task DROP COLUMN version');
    }
}

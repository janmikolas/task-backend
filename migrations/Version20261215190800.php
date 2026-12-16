<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Stores when a task was deleted and indexes active tasks for workspace views.
 */
final class Version20261215190800 extends AbstractMigration
{
    /**
     * Describes the task soft-delete schema.
     */
    public function getDescription(): string
    {
        return 'Add soft deletion for tasks';
    }

    /**
     * Initializes existing tasks as active and indexes active tasks by workspace and series.
     */
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE jm_task ADD COLUMN deleted_at TIMESTAMP WITH TIME ZONE DEFAULT NULL');
        $this->addSql(<<<'SQL'
            CREATE INDEX jm_task_active_workspace_series_idx
                ON jm_task (workspace_uuid, task_series_uuid) WHERE deleted_at IS NULL
            SQL);
    }

    /**
     * Allows a rollback while all tasks are still active.
     */
    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DO $$
            BEGIN
                LOCK TABLE jm_task IN ACCESS EXCLUSIVE MODE;
                IF EXISTS (SELECT 1 FROM jm_task WHERE deleted_at IS NOT NULL) THEN
                    RAISE EXCEPTION 'Rolling back would make deleted tasks visible again.';
                END IF;
            END;
            $$
            SQL);
        $this->addSql('DROP INDEX jm_task_active_workspace_series_idx');
        $this->addSql('ALTER TABLE jm_task DROP COLUMN deleted_at');
    }
}

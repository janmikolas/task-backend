<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds independent task numbering series to each workspace.
 */
final class Version20261215190400 extends AbstractMigration
{
    /**
     * Describes the task series migration.
     */
    public function getDescription(): string
    {
        return 'Allow multiple task series per workspace';
    }

    /**
     * Links existing tasks to their workspace's original series and preserves its counter.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE jm_task_series ADD COLUMN uuid UUID, ADD COLUMN is_default BOOLEAN NOT NULL DEFAULT TRUE'
        );
        $this->addSql(<<<'SQL'
            UPDATE jm_task_series
            SET uuid = workspace_uuid,
                prefix = CASE WHEN prefix = 'ZEN' THEN 'ZEN-' ELSE prefix END,
                digit_count = 1
            SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE jm_task_series
                DROP CONSTRAINT task_series_pkey,
                ADD PRIMARY KEY (uuid),
                ADD CONSTRAINT jm_task_series_workspace_uuid_key UNIQUE (workspace_uuid, uuid),
                ALTER COLUMN is_default SET DEFAULT FALSE
            SQL);
        $this->addSql(
            'CREATE UNIQUE INDEX jm_task_series_default_idx ON jm_task_series (workspace_uuid) WHERE is_default'
        );
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX jm_task_series_prefix_idx
                ON jm_task_series (workspace_uuid, lower(rtrim(prefix, '0123456789')))
            SQL);

        $this->addSql('ALTER TABLE jm_task ADD COLUMN task_series_uuid UUID');
        $this->addSql('UPDATE jm_task SET task_series_uuid = workspace_uuid');
        $this->addSql(<<<'SQL'
            ALTER TABLE jm_task
                ALTER COLUMN task_series_uuid SET NOT NULL,
                DROP CONSTRAINT task_workspace_uuid_task_number_key,
                ADD CONSTRAINT jm_task_series_number_key UNIQUE (task_series_uuid, task_number),
                ADD CONSTRAINT jm_task_workspace_series_fkey FOREIGN KEY (workspace_uuid, task_series_uuid)
                    REFERENCES jm_task_series (workspace_uuid, uuid)
            SQL);
    }

    /**
     * Restores the original schema when every workspace has only its default series.
     */
    public function down(Schema $schema): void
    {
        $this->abortIf(
            $this->connection->fetchOne('SELECT 1 FROM jm_task_series WHERE NOT is_default LIMIT 1') !== false,
            'The previous schema cannot retain additional task series.',
        );

        $this->addSql(<<<'SQL'
            ALTER TABLE jm_task
                DROP COLUMN task_series_uuid,
                ADD CONSTRAINT task_workspace_uuid_task_number_key UNIQUE (workspace_uuid, task_number)
            SQL);
        $this->addSql('DROP INDEX jm_task_series_prefix_idx');
        $this->addSql(<<<'SQL'
            ALTER TABLE jm_task_series
                DROP COLUMN uuid,
                DROP COLUMN is_default,
                ADD CONSTRAINT task_series_pkey PRIMARY KEY (workspace_uuid)
            SQL);
    }
}

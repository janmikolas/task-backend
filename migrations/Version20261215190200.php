<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Prefixes the application tables and adds workspace membership.
 */
final class Version20261215190200 extends AbstractMigration
{
    /**
     * Describes the changes made to workspace storage.
     */
    public function getDescription(): string
    {
        return 'Prefix tables and add workspace membership';
    }

    /**
     * Renames application tables in place and enrolls existing owners.
     */
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user RENAME TO jm_user');
        $this->addSql('ALTER INDEX UNIQ_88BDF3E9F85E0677 RENAME TO UNIQ_1054811EF85E0677');
        $this->addSql('ALTER TABLE workspace RENAME TO jm_workspace');
        $this->addSql('ALTER TABLE task_series RENAME TO jm_task_series');
        $this->addSql('ALTER TABLE task RENAME TO jm_task');
        $this->addSql(<<<'SQL'
            CREATE TABLE jm_workspace_user (
                workspace_uuid UUID NOT NULL REFERENCES jm_workspace (uuid) ON DELETE CASCADE,
                user_id INTEGER NOT NULL REFERENCES jm_user (id) ON DELETE CASCADE,
                PRIMARY KEY (workspace_uuid, user_id)
            )
            SQL);
        $this->addSql('CREATE INDEX jm_workspace_user_user_id_idx ON jm_workspace_user (user_id)');
        $this->addSql(
            'INSERT INTO jm_workspace_user (workspace_uuid, user_id) SELECT uuid, owner_user_id FROM jm_workspace'
        );
    }

    /**
     * Restores the previous application table names.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE jm_workspace_user');
        $this->addSql('ALTER TABLE jm_task RENAME TO task');
        $this->addSql('ALTER TABLE jm_task_series RENAME TO task_series');
        $this->addSql('ALTER TABLE jm_workspace RENAME TO workspace');
        $this->addSql('ALTER INDEX UNIQ_1054811EF85E0677 RENAME TO UNIQ_88BDF3E9F85E0677');
        $this->addSql('ALTER TABLE jm_user RENAME TO app_user');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Stores the permissions granted by workspace membership.
 */
final class Version20261215190300 extends AbstractMigration
{
    /**
     * Describes the membership role migration.
     */
    public function getDescription(): string
    {
        return 'Add viewer and editor roles to workspace membership';
    }

    /**
     * Gives existing members the viewer role to preserve their read access.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE jm_workspace_user
            ADD COLUMN role VARCHAR(6) NOT NULL DEFAULT 'viewer'
                CHECK (role IN ('viewer', 'editor'))
            SQL);
    }

    /**
     * Restores the membership schema without assigned roles.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE jm_workspace_user DROP COLUMN role');
    }
}

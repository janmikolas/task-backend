<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds a display name to task series.
 */
final class Version20261215190500 extends AbstractMigration
{
    /**
     * Describes the task series name migration.
     */
    public function getDescription(): string
    {
        return 'Add editable task series names';
    }

    /**
     * Initializes each display name with the series' existing label.
     */
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE jm_task_series ADD COLUMN name TEXT');
        $this->addSql('UPDATE jm_task_series SET name = prefix');
        $this->addSql(<<<'SQL'
            ALTER TABLE jm_task_series
                ALTER COLUMN name SET NOT NULL,
                ADD CONSTRAINT jm_task_series_name_not_empty CHECK (btrim(name) <> '')
            SQL);
    }

    /**
     * Removes series display names.
     */
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE jm_task_series DROP COLUMN name');
    }
}

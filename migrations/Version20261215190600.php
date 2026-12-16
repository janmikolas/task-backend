<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Updates the original display names of default task series.
 */
final class Version20261215190600 extends AbstractMigration
{
    /**
     * Describes the task series display name update.
     */
    public function getDescription(): string
    {
        return 'Remove trailing hyphens from original default task series names';
    }

    /**
     * Updates default series that still use their prefix as their name.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE jm_task_series
            SET name = btrim(rtrim(btrim(prefix), '-'))
            WHERE is_default AND name = prefix AND right(btrim(prefix), 1) = '-'
                AND btrim(rtrim(btrim(prefix), '-')) <> ''
            SQL);
    }

    /**
     * The previous schema supports the updated display names.
     */
    public function down(Schema $schema): void
    {
    }
}

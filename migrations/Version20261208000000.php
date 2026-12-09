<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add expense.series_id to group expenses created by a day copy';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE expense ADD series_id VARCHAR(36) DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_EXPENSE_SERIES ON expense (series_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_EXPENSE_SERIES ON expense');
        $this->addSql('ALTER TABLE expense DROP series_id');
    }
}

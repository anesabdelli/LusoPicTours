<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250417142900 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER professional_type SET NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER activity_location SET NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER covered_area SET NOT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE SCHEMA public
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER professional_type DROP NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER activity_location DROP NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE professional_profile ALTER covered_area DROP NOT NULL
        SQL);
    }
}

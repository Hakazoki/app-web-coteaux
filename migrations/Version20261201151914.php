<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201151914 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "order" ADD time_slot_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE "order" DROP time_slot');
        $this->addSql('ALTER TABLE "order" ADD CONSTRAINT FK_F5299398D62B0FA FOREIGN KEY (time_slot_id) REFERENCES time_slot (id)');
        $this->addSql('CREATE INDEX IDX_F5299398D62B0FA ON "order" (time_slot_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "order" DROP CONSTRAINT FK_F5299398D62B0FA');
        $this->addSql('DROP INDEX IDX_F5299398D62B0FA');
        $this->addSql('ALTER TABLE "order" ADD time_slot TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE "order" DROP time_slot_id');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129200053 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prénom et nom des utilisateurs, correction du nom de colonne first_name des producteurs';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE producter RENAME COLUMN "first�_name" TO first_name');
        $this->addSql("ALTER TABLE users ADD first_name VARCHAR(50) DEFAULT '' NOT NULL");
        $this->addSql("ALTER TABLE users ADD last_name VARCHAR(50) DEFAULT '' NOT NULL");
        $this->addSql('ALTER TABLE users ALTER first_name DROP DEFAULT');
        $this->addSql('ALTER TABLE users ALTER last_name DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE producter RENAME COLUMN first_name TO "first�_name"');
        $this->addSql('ALTER TABLE users DROP first_name');
        $this->addSql('ALTER TABLE users DROP last_name');
    }
}

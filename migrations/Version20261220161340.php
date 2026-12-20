<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220161340 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'REN-101: invitations à usage unique et expiration';
    }

    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE invitation (id INT AUTO_INCREMENT NOT NULL, accepted_at DATETIME DEFAULT NULL, email VARCHAR(180) NOT NULL, role VARCHAR(30) NOT NULL, token_hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, agency_id INT NOT NULL, UNIQUE INDEX UNIQ_F11D61A2B3BC57DA (token_hash), INDEX IDX_F11D61A2CDEADB2A (agency_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE invitation ADD CONSTRAINT FK_F11D61A2CDEADB2A FOREIGN KEY (agency_id) REFERENCES agency (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE invitation DROP FOREIGN KEY FK_F11D61A2CDEADB2A');
        $this->addSql('DROP TABLE invitation');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220161634 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'REN-104 REN-108: décisions des anomalies et historique des transitions';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workflow_history (id INT AUTO_INCREMENT NOT NULL, subject_type VARCHAR(80) NOT NULL, subject_id INT NOT NULL, from_state VARCHAR(40) NOT NULL, to_state VARCHAR(40) NOT NULL, transition VARCHAR(40) NOT NULL, occurred_at DATETIME NOT NULL, agency_id INT NOT NULL, actor_id INT NOT NULL, INDEX IDX_25F6E6FBCDEADB2A (agency_id), INDEX IDX_25F6E6FB10DAF24A (actor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE workflow_history ADD CONSTRAINT FK_25F6E6FBCDEADB2A FOREIGN KEY (agency_id) REFERENCES agency (id)');
        $this->addSql('ALTER TABLE workflow_history ADD CONSTRAINT FK_25F6E6FB10DAF24A FOREIGN KEY (actor_id) REFERENCES app_user (id)');
        $this->addSql("ALTER TABLE anomaly ADD validation_status VARCHAR(255) DEFAULT 'pending' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE workflow_history DROP FOREIGN KEY FK_25F6E6FBCDEADB2A');
        $this->addSql('ALTER TABLE workflow_history DROP FOREIGN KEY FK_25F6E6FB10DAF24A');
        $this->addSql('DROP TABLE workflow_history');
        $this->addSql('ALTER TABLE anomaly DROP validation_status');
    }
}

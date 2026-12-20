<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220163641 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'REN-109 REN-113: outbox transactionnelle des traitements et notifications';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE outbox_job (id INT AUTO_INCREMENT NOT NULL, dispatched_at DATETIME DEFAULT NULL, delivered_at DATETIME DEFAULT NULL, kind VARCHAR(60) NOT NULL, payload JSON NOT NULL, due_at DATETIME NOT NULL, INDEX idx_outbox_dispatch (dispatched_at, due_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE outbox_job');
    }
}

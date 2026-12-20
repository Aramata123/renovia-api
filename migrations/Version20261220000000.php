<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Initial schema for an empty database; migration and rollback tested on MySQL 26.10.0.1. */
final class Version20261220000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'REN-99: agences, artisans, dossiers, analyses, demandes, devis et interventions';
    }

    public function isTransactional(): bool
    {
        return false; // MySQL DDL implicitly commits.
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof MySQL84Platform, 'Migration réservée à MySQL 8.4 ou ultérieur.');
        $this->addSql('CREATE TABLE agency (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE agency_artisan (id INT AUTO_INCREMENT NOT NULL, approved TINYINT NOT NULL, added_at DATETIME NOT NULL, agency_id INT NOT NULL, artisan_id INT NOT NULL, UNIQUE INDEX uniq_agency_artisan (agency_id, artisan_id), INDEX IDX_4A609382CDEADB2A (agency_id), INDEX IDX_4A6093825ED3C7B7 (artisan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE analysis (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, model_version VARCHAR(100) DEFAULT NULL, summary LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, housing_case_id INT NOT NULL, INDEX IDX_33C73076EDB73D (housing_case_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE anomaly (id INT AUTO_INCREMENT NOT NULL, description LONGTEXT NOT NULL, analysis_id INT NOT NULL, INDEX IDX_F9F975637941003F (analysis_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE artisan (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, trade VARCHAR(100) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, website VARCHAR(512) DEFAULT NULL, hourly_rate NUMERIC(10, 2) DEFAULT NULL, available TINYINT DEFAULT NULL, user_id INT NOT NULL, created_by_agency_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_3C600AD3A76ED395 (user_id), INDEX IDX_3C600AD397EFDE47 (created_by_agency_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE source_document (id INT AUTO_INCREMENT NOT NULL, kind VARCHAR(255) NOT NULL, original_name VARCHAR(255) NOT NULL, storage_key VARCHAR(512) NOT NULL, mime_type VARCHAR(127) NOT NULL, size_bytes INT NOT NULL, uploaded_at DATETIME NOT NULL, housing_case_id INT NOT NULL, uploaded_by_id INT NOT NULL, UNIQUE INDEX UNIQ_9B49BCA4111795A5 (storage_key), INDEX IDX_9B49BCA476EDB73D (housing_case_id), INDEX IDX_9B49BCA4A2B28FE8 (uploaded_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE housing (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(100) NOT NULL, address VARCHAR(512) DEFAULT NULL, type VARCHAR(100) DEFAULT NULL, surface_m2 NUMERIC(10, 2) DEFAULT NULL, agency_id INT NOT NULL, UNIQUE INDEX uniq_housing_agency_reference (agency_id, reference), INDEX IDX_FB8142C3CDEADB2A (agency_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE housing_case (id INT AUTO_INCREMENT NOT NULL, closed_at DATETIME DEFAULT NULL, active_housing_id INT GENERATED ALWAYS AS (CASE WHEN closed_at IS NULL THEN housing_id ELSE NULL END) STORED, title VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, comment LONGTEXT DEFAULT NULL, housing_id INT NOT NULL, created_by_id INT NOT NULL, UNIQUE INDEX uniq_active_case_per_housing (active_housing_id), INDEX IDX_AD3AA263AD5873E3 (housing_id), INDEX IDX_AD3AA263B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE intervention (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, quote_id INT NOT NULL, UNIQUE INDEX UNIQ_D11814ABDB805178 (quote_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE intervention_zone (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(255) NOT NULL, city VARCHAR(150) NOT NULL, postal_code VARCHAR(20) NOT NULL, region VARCHAR(150) NOT NULL, artisan_id INT NOT NULL, INDEX IDX_AF54D8C55ED3C7B7 (artisan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE photo (id INT AUTO_INCREMENT NOT NULL, document_id INT NOT NULL, UNIQUE INDEX UNIQ_14B78418C33F7837 (document_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE repair_quote (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(255) NOT NULL, currency VARCHAR(3) NOT NULL, created_at DATETIME NOT NULL, recipient_id INT NOT NULL, INDEX IDX_CBAE0F58E92F8F78 (recipient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quote_line (id INT AUTO_INCREMENT NOT NULL, description VARCHAR(255) NOT NULL, quantity NUMERIC(10, 2) NOT NULL, unit_price_excl_tax NUMERIC(12, 2) NOT NULL, vat_rate NUMERIC(5, 2) NOT NULL, quote_id INT NOT NULL, INDEX IDX_43F3EB7CDB805178 (quote_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE repair_request (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, created_at DATETIME NOT NULL, accepted_artisan_id INT DEFAULT NULL, housing_case_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_A52CDA0C9344C4C9 (accepted_artisan_id), INDEX IDX_A52CDA0C76EDB73D (housing_case_id), INDEX IDX_A52CDA0CB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE repair_request_anomaly (repair_request_id INT NOT NULL, anomaly_id INT NOT NULL, INDEX IDX_1D0408F126547D87 (repair_request_id), INDEX IDX_1D0408F1BAF977BB (anomaly_id), PRIMARY KEY (repair_request_id, anomaly_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE request_recipient (id INT AUTO_INCREMENT NOT NULL, accepted_request_id INT GENERATED ALWAYS AS (CASE WHEN status = \'accepted\' THEN request_id ELSE NULL END) STORED, status VARCHAR(255) NOT NULL, request_id INT NOT NULL, artisan_id INT NOT NULL, UNIQUE INDEX uniq_request_artisan (request_id, artisan_id), UNIQUE INDEX uniq_accepted_recipient_per_request (accepted_request_id), INDEX IDX_23F50AEE427EB8A5 (request_id), INDEX IDX_23F50AEE5ED3C7B7 (artisan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password_hash VARCHAR(255) NOT NULL, roles JSON NOT NULL, agency_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), INDEX IDX_88BDF3E9CDEADB2A (agency_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE agency_artisan ADD CONSTRAINT FK_4A609382CDEADB2A FOREIGN KEY (agency_id) REFERENCES agency (id)');
        $this->addSql('ALTER TABLE agency_artisan ADD CONSTRAINT FK_4A6093825ED3C7B7 FOREIGN KEY (artisan_id) REFERENCES artisan (id)');
        $this->addSql('ALTER TABLE analysis ADD CONSTRAINT FK_33C73076EDB73D FOREIGN KEY (housing_case_id) REFERENCES housing_case (id)');
        $this->addSql('ALTER TABLE anomaly ADD CONSTRAINT FK_F9F975637941003F FOREIGN KEY (analysis_id) REFERENCES analysis (id)');
        $this->addSql('ALTER TABLE artisan ADD CONSTRAINT FK_3C600AD3A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE artisan ADD CONSTRAINT FK_3C600AD397EFDE47 FOREIGN KEY (created_by_agency_id) REFERENCES agency (id)');
        $this->addSql('ALTER TABLE source_document ADD CONSTRAINT FK_9B49BCA476EDB73D FOREIGN KEY (housing_case_id) REFERENCES housing_case (id)');
        $this->addSql('ALTER TABLE source_document ADD CONSTRAINT FK_9B49BCA4A2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE housing ADD CONSTRAINT FK_FB8142C3CDEADB2A FOREIGN KEY (agency_id) REFERENCES agency (id)');
        $this->addSql('ALTER TABLE housing_case ADD CONSTRAINT FK_AD3AA263AD5873E3 FOREIGN KEY (housing_id) REFERENCES housing (id)');
        $this->addSql('ALTER TABLE housing_case ADD CONSTRAINT FK_AD3AA263B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE intervention ADD CONSTRAINT FK_D11814ABDB805178 FOREIGN KEY (quote_id) REFERENCES repair_quote (id)');
        $this->addSql('ALTER TABLE intervention_zone ADD CONSTRAINT FK_AF54D8C55ED3C7B7 FOREIGN KEY (artisan_id) REFERENCES artisan (id)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418C33F7837 FOREIGN KEY (document_id) REFERENCES source_document (id)');
        $this->addSql('ALTER TABLE repair_quote ADD CONSTRAINT FK_CBAE0F58E92F8F78 FOREIGN KEY (recipient_id) REFERENCES request_recipient (id)');
        $this->addSql('ALTER TABLE quote_line ADD CONSTRAINT FK_43F3EB7CDB805178 FOREIGN KEY (quote_id) REFERENCES repair_quote (id)');
        $this->addSql('ALTER TABLE repair_request ADD CONSTRAINT FK_A52CDA0C9344C4C9 FOREIGN KEY (accepted_artisan_id) REFERENCES artisan (id)');
        $this->addSql('ALTER TABLE repair_request ADD CONSTRAINT FK_A52CDA0C76EDB73D FOREIGN KEY (housing_case_id) REFERENCES housing_case (id)');
        $this->addSql('ALTER TABLE repair_request ADD CONSTRAINT FK_A52CDA0CB03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE repair_request_anomaly ADD CONSTRAINT FK_1D0408F126547D87 FOREIGN KEY (repair_request_id) REFERENCES repair_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE repair_request_anomaly ADD CONSTRAINT FK_1D0408F1BAF977BB FOREIGN KEY (anomaly_id) REFERENCES anomaly (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE request_recipient ADD CONSTRAINT FK_23F50AEE427EB8A5 FOREIGN KEY (request_id) REFERENCES repair_request (id)');
        $this->addSql('ALTER TABLE request_recipient ADD CONSTRAINT FK_23F50AEE5ED3C7B7 FOREIGN KEY (artisan_id) REFERENCES artisan (id)');
        $this->addSql('ALTER TABLE app_user ADD CONSTRAINT FK_88BDF3E9CDEADB2A FOREIGN KEY (agency_id) REFERENCES agency (id)');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof MySQL84Platform, 'Migration réservée à MySQL 8.4 ou ultérieur.');
        $this->addSql('ALTER TABLE agency_artisan DROP FOREIGN KEY FK_4A609382CDEADB2A');
        $this->addSql('ALTER TABLE agency_artisan DROP FOREIGN KEY FK_4A6093825ED3C7B7');
        $this->addSql('ALTER TABLE analysis DROP FOREIGN KEY FK_33C73076EDB73D');
        $this->addSql('ALTER TABLE anomaly DROP FOREIGN KEY FK_F9F975637941003F');
        $this->addSql('ALTER TABLE artisan DROP FOREIGN KEY FK_3C600AD3A76ED395');
        $this->addSql('ALTER TABLE artisan DROP FOREIGN KEY FK_3C600AD397EFDE47');
        $this->addSql('ALTER TABLE source_document DROP FOREIGN KEY FK_9B49BCA476EDB73D');
        $this->addSql('ALTER TABLE source_document DROP FOREIGN KEY FK_9B49BCA4A2B28FE8');
        $this->addSql('ALTER TABLE housing DROP FOREIGN KEY FK_FB8142C3CDEADB2A');
        $this->addSql('ALTER TABLE housing_case DROP FOREIGN KEY FK_AD3AA263AD5873E3');
        $this->addSql('ALTER TABLE housing_case DROP FOREIGN KEY FK_AD3AA263B03A8386');
        $this->addSql('ALTER TABLE intervention DROP FOREIGN KEY FK_D11814ABDB805178');
        $this->addSql('ALTER TABLE intervention_zone DROP FOREIGN KEY FK_AF54D8C55ED3C7B7');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418C33F7837');
        $this->addSql('ALTER TABLE repair_quote DROP FOREIGN KEY FK_CBAE0F58E92F8F78');
        $this->addSql('ALTER TABLE quote_line DROP FOREIGN KEY FK_43F3EB7CDB805178');
        $this->addSql('ALTER TABLE repair_request DROP FOREIGN KEY FK_A52CDA0C9344C4C9');
        $this->addSql('ALTER TABLE repair_request DROP FOREIGN KEY FK_A52CDA0C76EDB73D');
        $this->addSql('ALTER TABLE repair_request DROP FOREIGN KEY FK_A52CDA0CB03A8386');
        $this->addSql('ALTER TABLE repair_request_anomaly DROP FOREIGN KEY FK_1D0408F126547D87');
        $this->addSql('ALTER TABLE repair_request_anomaly DROP FOREIGN KEY FK_1D0408F1BAF977BB');
        $this->addSql('ALTER TABLE request_recipient DROP FOREIGN KEY FK_23F50AEE427EB8A5');
        $this->addSql('ALTER TABLE request_recipient DROP FOREIGN KEY FK_23F50AEE5ED3C7B7');
        $this->addSql('ALTER TABLE app_user DROP FOREIGN KEY FK_88BDF3E9CDEADB2A');
        $this->addSql('DROP TABLE agency');
        $this->addSql('DROP TABLE agency_artisan');
        $this->addSql('DROP TABLE analysis');
        $this->addSql('DROP TABLE anomaly');
        $this->addSql('DROP TABLE artisan');
        $this->addSql('DROP TABLE source_document');
        $this->addSql('DROP TABLE housing');
        $this->addSql('DROP TABLE housing_case');
        $this->addSql('DROP TABLE intervention');
        $this->addSql('DROP TABLE intervention_zone');
        $this->addSql('DROP TABLE photo');
        $this->addSql('DROP TABLE repair_quote');
        $this->addSql('DROP TABLE quote_line');
        $this->addSql('DROP TABLE repair_request');
        $this->addSql('DROP TABLE repair_request_anomaly');
        $this->addSql('DROP TABLE request_recipient');
        $this->addSql('DROP TABLE app_user');
    }
}

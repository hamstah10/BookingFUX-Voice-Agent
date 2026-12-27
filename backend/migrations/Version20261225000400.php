<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000400 extends AbstractMigration
{
    public function getDescription(): string { return 'Add tenant-scoped workshop services'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE workshop_services (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, name VARCHAR(120) NOT NULL, duration_minutes INT NOT NULL, price_cents INT DEFAULT NULL, currency VARCHAR(3) NOT NULL, active TINYINT(1) NOT NULL, INDEX IDX_SERVICE_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_SERVICE_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE workshop_services'); }
}

<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000700 extends AbstractMigration
{
    public function getDescription(): string { return 'Add structured service requests'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE service_requests (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, customer_id CHAR(36) DEFAULT NULL, vehicle_id CHAR(36) DEFAULT NULL, description VARCHAR(2000) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_REQUEST_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_REQUEST_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE service_requests'); }
}

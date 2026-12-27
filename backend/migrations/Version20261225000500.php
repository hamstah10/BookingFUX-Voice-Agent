<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000500 extends AbstractMigration
{
    public function getDescription(): string { return 'Add tenant-scoped callback requests'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE callback_requests (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, customer_id CHAR(36) NOT NULL, reason VARCHAR(1000) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_CALLBACK_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_CALLBACK_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id), CONSTRAINT FK_CALLBACK_CUSTOMER FOREIGN KEY (customer_id) REFERENCES customers (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE callback_requests'); }
}

<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000600 extends AbstractMigration
{
    public function getDescription(): string { return 'Add notification outbox for confirmation delivery'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE notification_outbox (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, channel VARCHAR(20) NOT NULL, recipient VARCHAR(180) NOT NULL, payload LONGTEXT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_OUTBOX_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_OUTBOX_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE notification_outbox'); }
}

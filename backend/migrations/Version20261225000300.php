<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000300 extends AbstractMigration
{
    public function getDescription(): string { return 'Add tenant-scoped idempotent telephony webhook events'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE webhook_events (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, event_key VARCHAR(180) NOT NULL, provider VARCHAR(60) NOT NULL, received_at DATETIME NOT NULL, UNIQUE INDEX uniq_webhook_tenant_key (tenant_id, event_key), PRIMARY KEY(id), CONSTRAINT FK_WEBHOOK_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE webhook_events'); }
}

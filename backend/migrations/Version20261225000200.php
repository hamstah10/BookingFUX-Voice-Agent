<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000200 extends AbstractMigration
{
    public function getDescription(): string { return 'Add tenant-scoped call summaries'; }
    public function up(Schema $schema): void { $this->addSql("CREATE TABLE call_summaries (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, call_id CHAR(36) NOT NULL, outcome VARCHAR(40) NOT NULL, summary LONGTEXT NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_SUMMARY_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_SUMMARY_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id), CONSTRAINT FK_SUMMARY_CALL FOREIGN KEY (call_id) REFERENCES call_sessions (id)) ENGINE = InnoDB"); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE call_summaries'); }
}

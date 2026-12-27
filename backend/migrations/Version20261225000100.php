<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000100 extends AbstractMigration
{
    public function getDescription(): string { return 'BookingFUX tenant-scoped foundation entities'; }
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE tenants (id CHAR(36) NOT NULL, name VARCHAR(160) NOT NULL, timezone VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id)) ENGINE = InnoDB");
        $this->addSql("CREATE TABLE customers (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, email VARCHAR(180) DEFAULT NULL, INDEX IDX_CUSTOMER_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_CUSTOMER_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB");
        $this->addSql("CREATE TABLE vehicles (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, customer_id CHAR(36) NOT NULL, registration VARCHAR(20) NOT NULL, make VARCHAR(80) NOT NULL, model VARCHAR(100) NOT NULL, year INT DEFAULT NULL, INDEX IDX_VEHICLE_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_VEHICLE_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id), CONSTRAINT FK_VEHICLE_CUSTOMER FOREIGN KEY (customer_id) REFERENCES customers (id)) ENGINE = InnoDB");
        $this->addSql("CREATE TABLE appointments (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, customer_id CHAR(36) NOT NULL, vehicle_id CHAR(36) DEFAULT NULL, service VARCHAR(120) NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, INDEX IDX_APPOINTMENT_TENANT_TIME (tenant_id, starts_at, ends_at), PRIMARY KEY(id), CONSTRAINT FK_APPOINTMENT_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id), CONSTRAINT FK_APPOINTMENT_CUSTOMER FOREIGN KEY (customer_id) REFERENCES customers (id), CONSTRAINT FK_APPOINTMENT_VEHICLE FOREIGN KEY (vehicle_id) REFERENCES vehicles (id)) ENGINE = InnoDB");
        $this->addSql("CREATE TABLE call_sessions (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, provider VARCHAR(30) NOT NULL, status VARCHAR(20) NOT NULL, caller_phone VARCHAR(40) DEFAULT NULL, started_at DATETIME NOT NULL, INDEX IDX_CALL_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_CALL_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id)) ENGINE = InnoDB");
        $this->addSql("CREATE TABLE call_summaries (id CHAR(36) NOT NULL, tenant_id CHAR(36) NOT NULL, call_id CHAR(36) NOT NULL, outcome VARCHAR(40) NOT NULL, summary LONGTEXT NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_SUMMARY_TENANT (tenant_id), PRIMARY KEY(id), CONSTRAINT FK_SUMMARY_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id), CONSTRAINT FK_SUMMARY_CALL FOREIGN KEY (call_id) REFERENCES call_sessions (id)) ENGINE = InnoDB");
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE call_summaries'); $this->addSql('DROP TABLE call_sessions'); $this->addSql('DROP TABLE appointments'); $this->addSql('DROP TABLE vehicles'); $this->addSql('DROP TABLE customers'); $this->addSql('DROP TABLE tenants'); }
}

<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000800 extends AbstractMigration
{
    public function getDescription(): string { return 'Seed clearly marked BookingFUX test tenant data'; }
    public function up(Schema $schema): void
    {
        $this->addSql("INSERT IGNORE INTO tenants (id,name,timezone,created_at) VALUES ('demo-tenant','Werkstatt Nord (Demo)','Europe/Berlin',NOW())");
        $this->addSql("INSERT IGNORE INTO customers (id,tenant_id,name,phone,email) VALUES ('demo-customer-anna','demo-tenant','Anna Keller','+49 171 284 93 10','anna.keller@example.test'),('demo-customer-michael','demo-tenant','Michael Stein','+49 172 555 01 22','michael.stein@example.test')");
        $this->addSql("INSERT IGNORE INTO vehicles (id,tenant_id,customer_id,registration,make,model,year) VALUES ('demo-vehicle-golf','demo-tenant','demo-customer-anna','HH-AK 2021','Volkswagen','Golf VIII',2021),('demo-vehicle-bmw','demo-tenant','demo-customer-michael','HH-MS 530','BMW','530d',2020)");
        $this->addSql("INSERT IGNORE INTO workshop_services (id,tenant_id,name,duration_minutes,price_cents,currency,active) VALUES ('demo-service-inspection','demo-tenant','Inspektion',90,14900,'EUR',1),('demo-service-tires','demo-tenant','Reifenwechsel',45,5900,'EUR',1),('demo-service-diagnosis','demo-tenant','Diagnose',60,NULL,'EUR',1)");
        $this->addSql("INSERT IGNORE INTO appointments (id,tenant_id,customer_id,vehicle_id,service,starts_at,ends_at,status) VALUES ('demo-appointment-1','demo-tenant','demo-customer-anna','demo-vehicle-golf','Bremsen prüfen',TIMESTAMP(CURRENT_DATE,'10:00:00'),TIMESTAMP(CURRENT_DATE,'10:45:00'),'confirmed'),('demo-appointment-2','demo-tenant','demo-customer-michael','demo-vehicle-bmw','Reifenwechsel',TIMESTAMP(CURRENT_DATE,'13:30:00'),TIMESTAMP(CURRENT_DATE,'14:15:00'),'reserved')");
    }
    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM appointments WHERE id IN ('demo-appointment-1','demo-appointment-2')");
        $this->addSql("DELETE FROM workshop_services WHERE id IN ('demo-service-inspection','demo-service-tires','demo-service-diagnosis')");
        $this->addSql("DELETE FROM vehicles WHERE id IN ('demo-vehicle-golf','demo-vehicle-bmw')");
        $this->addSql("DELETE FROM customers WHERE id IN ('demo-customer-anna','demo-customer-michael')");
        $this->addSql("DELETE FROM tenants WHERE id='demo-tenant'");
    }
}

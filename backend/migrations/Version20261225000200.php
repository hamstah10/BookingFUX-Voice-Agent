<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261225000200 extends AbstractMigration
{
    public function getDescription(): string { return 'Reserved migration; call summaries are part of the foundation schema'; }
    public function up(Schema $schema): void {}
    public function down(Schema $schema): void {}
}

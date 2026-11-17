<?php
declare(strict_types=1);
namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use GalacticShrine\Ender\DoctrineMigrations\SchemaMigration;

final class Version202611160001 extends SchemaMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ender_demo_notes (id CHAR(64) NOT NULL PRIMARY KEY, title VARCHAR(160) NOT NULL)');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE ender_demo_notes'); }
}

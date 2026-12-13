<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201103953 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'No-op: duplicate of the car_image foreign key already created by Version20261201103637';
    }

    public function up(Schema $schema): void
    {
        // FK_1A968188C3C6F69F is already created by Version20261201103637: nothing to do.
        // Kept (empty) because databases created before this fix have it recorded as executed.
    }

    public function down(Schema $schema): void
    {
        // Nothing: Version20261201103637::down() drops the FK.
    }
}

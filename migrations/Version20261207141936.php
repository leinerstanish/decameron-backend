<?php declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207141936 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Populate initial hotel management catalogs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("
        INSERT INTO cities (name, department) VALUES
        ('Bogotá', 'Bogotá D.C.'),
        ('Cartagena', 'Bolívar'),
        ('Santa Marta', 'Magdalena'),
        ('Barranquilla', 'Atlántico'),
        ('Medellín', 'Antioquia'),
        ('Cali', 'Valle del Cauca'),
        ('San Andrés', 'San Andrés y Providencia'),
        ('Bucaramanga', 'Santander'),
        ('Pereira', 'Risaralda'),
        ('Armenia', 'Quindío')
        ON CONFLICT (name, department) DO NOTHING
    ");

        $this->addSql("
        INSERT INTO room_types (name) VALUES
        ('Estándar'),
        ('Junior'),
        ('Suite')
        ON CONFLICT (name) DO NOTHING
    ");

        $this->addSql("
        INSERT INTO accommodations (name) VALUES
        ('Sencilla'),
        ('Doble'),
        ('Triple'),
        ('Cuádruple')
        ON CONFLICT (name) DO NOTHING
    ");

        $this->addSql("
        INSERT INTO room_options (room_type_id, accommodation_id)
        SELECT rt.id, a.id
        FROM (
            VALUES
                ('Estándar', 'Sencilla'),
                ('Estándar', 'Doble'),
                ('Junior', 'Triple'),
                ('Junior', 'Cuádruple'),
                ('Suite', 'Sencilla'),
                ('Suite', 'Doble'),
                ('Suite', 'Triple')
        ) AS options(room_type, accommodation)
        JOIN room_types rt ON rt.name = options.room_type
        JOIN accommodations a ON a.name = options.accommodation
        ON CONFLICT (room_type_id, accommodation_id) DO NOTHING
    ");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Catalogs may be referenced by existing hotels.'
        );
    }
}

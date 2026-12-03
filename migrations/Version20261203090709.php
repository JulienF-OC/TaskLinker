<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Aligne les noms des index et de la clé étrangère du statut sur le mapping Doctrine.
 * Ne modifie pas les données des tâches ni des statuts.
 */
final class Version20261203090709 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aligne les index de statut et la clé étrangère tache.statut_id avec le mapping Doctrine.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_statut_nom ON statut');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E564F0BF6C6E55B5 ON statut (nom)');
        $this->addSql('ALTER TABLE tache DROP FOREIGN KEY `FK_TACHE_STATUT`');
        $this->addSql('DROP INDEX idx_tache_statut ON tache');
        $this->addSql('CREATE INDEX IDX_93872075F6203804 ON tache (statut_id)');
        $this->addSql('ALTER TABLE tache ADD CONSTRAINT `FK_TACHE_STATUT` FOREIGN KEY (statut_id) REFERENCES statut (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_E564F0BF6C6E55B5 ON statut');
        $this->addSql('CREATE UNIQUE INDEX uniq_statut_nom ON statut (nom)');
        $this->addSql('ALTER TABLE tache DROP FOREIGN KEY `FK_TACHE_STATUT`');
        $this->addSql('DROP INDEX IDX_93872075F6203804 ON tache');
        $this->addSql('CREATE INDEX idx_tache_statut ON tache (statut_id)');
        $this->addSql('ALTER TABLE tache ADD CONSTRAINT `FK_TACHE_STATUT` FOREIGN KEY (statut_id) REFERENCES statut (id)');
    }
}

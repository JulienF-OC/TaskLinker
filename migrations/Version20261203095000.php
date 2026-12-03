<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203095000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Reprendre la migration des statuts après une erreur de collation, sans perdre les tâches.';
    }

    public function isTransactional(): bool
    {
        // MySQL effectue implicitement des COMMIT pour les changements de structure.
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform,
            'Cette migration est prévue pour MySQL / MariaDB.'
        );

        // Vérifier les valeurs AVANT tout changement de structure.
        if (!$this->columnExists('tache', 'statut') && !$this->columnExists('tache', 'statut_id')) {
            throw new \RuntimeException('Ni statut ni statut_id ne se trouve dans tache. Arrêt sans modification.');
        }

        if ($this->columnExists('tache', 'statut')) {
            $invalides = $this->connection->fetchFirstColumn(
                "SELECT DISTINCT statut FROM tache WHERE statut IS NULL OR BINARY statut NOT IN (BINARY 'To Do', BINARY 'Doing', BINARY 'Done')"
            );
            if ($invalides !== []) {
                throw new \RuntimeException('Statuts non pris en charge : '.implode(', ', array_map(
                    static fn ($statut) => $statut === null ? '(NULL)' : (string) $statut,
                    $invalides
                )).'. Aucune tâche n’a été modifiée.');
            }
        }

        // La première tentative a pu créer la table avant de s'arrêter.
        if (!$this->tableExists('statut')) {
            $this->connection->executeStatement(
                'CREATE TABLE statut (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_STATUT_NOM (nom), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB'
            );
        }

        foreach (['To Do', 'Doing', 'Done'] as $nom) {
            $existe = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM statut WHERE BINARY nom = BINARY ?',
                [$nom]
            );
            if ($existe === 0) {
                $this->connection->insert('statut', ['nom' => $nom]);
            }
        }

        if (!$this->columnExists('tache', 'statut_id')) {
            $this->connection->executeStatement('ALTER TABLE tache ADD statut_id INT DEFAULT NULL');
        }

        // BINARY évite le conflit utf8mb4_general_ci / utf8mb4_unicode_ci.
        if ($this->columnExists('tache', 'statut')) {
            $this->connection->executeStatement(
                'UPDATE tache t INNER JOIN statut s ON BINARY t.statut = BINARY s.nom SET t.statut_id = s.id WHERE t.statut_id IS NULL'
            );
        }

        $sansStatut = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM tache WHERE statut_id IS NULL OR statut_id NOT IN (SELECT id FROM statut)'
        );
        if ($sansStatut > 0) {
            throw new \RuntimeException(
                $sansStatut.' tâche(s) ne sont pas associées à un statut valide. L’ancien champ est conservé.'
            );
        }

        // Une fois toutes les associations vérifiées, finaliser la contrainte.
        $this->connection->executeStatement('ALTER TABLE tache MODIFY statut_id INT NOT NULL');
        if (!$this->indexExists('tache', 'IDX_TACHE_STATUT')) {
            $this->connection->executeStatement('CREATE INDEX IDX_TACHE_STATUT ON tache (statut_id)');
        }
        if (!$this->foreignKeyExists('tache', 'FK_TACHE_STATUT')) {
            $this->connection->executeStatement(
                'ALTER TABLE tache ADD CONSTRAINT FK_TACHE_STATUT FOREIGN KEY (statut_id) REFERENCES statut (id)'
            );
        }
        if ($this->columnExists('tache', 'statut')) {
            $this->connection->executeStatement('ALTER TABLE tache DROP COLUMN statut');
        }
    }

    public function down(Schema $schema): void
    {
        // Marche arrière non automatisée : à effectuer depuis une sauvegarde validée.
        throw new \RuntimeException('Restaurez une sauvegarde de la base pour annuler cette migration de données.');
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        ) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        ) > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$table, $index]
        ) > 0;
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$table, $constraint, 'FOREIGN KEY']
        ) > 0;
    }
}

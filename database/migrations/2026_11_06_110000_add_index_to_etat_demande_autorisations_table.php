<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Index de filtrage par statut du workflow des demandes d'autorisation.
 *
 * Le filtre « statut » de l'espace demandeur interroge la table d'état via une
 * sous-requête EXISTS (whereHas('etatDemande')), sur `demande_id` : sans index,
 * MySQL balaie toute la table à chaque page.
 *
 * Le SQL est volontairement écrit en brut (et non via le Schema builder) afin de
 * pouvoir être copié tel quel et exécuté manuellement en production :
 *
 *   ALTER TABLE `etat_demande_autorisations`
 *     ADD INDEX `etat_demande_autorisations_demande_id_index` (`demande_id`);
 *
 * Rollback :
 *
 *   ALTER TABLE `etat_demande_autorisations`
 *     DROP INDEX `etat_demande_autorisations_demande_id_index`;
 *
 * Le SQL est spécifique à MySQL : sur un autre driver (SQLite des tests, par
 * exemple) la migration ne fait rien plutôt que d'échouer.
 */
return new class extends Migration
{
    /** Table concernée. */
    private const TABLE = 'etat_demande_autorisations';

    /** Nom de l'index créé. */
    private const INDEX = 'etat_demande_autorisations_demande_id_index';

    /**
     * Crée l'index s'il n'existe pas déjà.
     *
     * @return void
     */
    public function up()
    {
        if (!$this->supportsRawIndexStatements() || $this->indexExists()) {
            return;
        }

        DB::statement('ALTER TABLE `' . self::TABLE . '` ADD INDEX `' . self::INDEX . '` (`demande_id`)');
    }

    /**
     * Supprime l'index créé par cette migration.
     *
     * @return void
     */
    public function down()
    {
        if (!$this->supportsRawIndexStatements() || !$this->indexExists()) {
            return;
        }

        DB::statement('ALTER TABLE `' . self::TABLE . '` DROP INDEX `' . self::INDEX . '`');
    }

    /**
     * Indique si la connexion courante accepte les ordres ALTER TABLE ... INDEX.
     *
     * @return bool
     */
    private function supportsRawIndexStatements(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    /**
     * Indique si l'index existe déjà sur la table (MySQL uniquement).
     *
     * @return bool
     */
    private function indexExists(): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate
               FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name = ?
                AND index_name = ?',
            [self::TABLE, self::INDEX]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};

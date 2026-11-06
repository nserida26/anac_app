<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Index de pagination des espaces demandeur (demandes d'autorisation et factures).
 *
 * Le SQL est volontairement écrit en brut (et non via le Schema builder) afin de
 * pouvoir être copié tel quel et exécuté manuellement en production :
 *
 *   ALTER TABLE `demande_autorisations`
 *     ADD INDEX `demande_autorisations_user_id_created_at_index` (`user_id`, `created_at`);
 *
 *   ALTER TABLE `paiement_autorisations`
 *     ADD INDEX `paiement_autorisations_user_id_created_at_index` (`user_id`, `created_at`);
 *
 *   ALTER TABLE `paiement_autorisations`
 *     ADD INDEX `paiement_autorisations_demande_autorisation_id_index` (`demande_autorisation_id`);
 *
 * Rollback :
 *
 *   ALTER TABLE `paiement_autorisations`
 *     DROP INDEX `paiement_autorisations_demande_autorisation_id_index`;
 *
 *   ALTER TABLE `paiement_autorisations`
 *     DROP INDEX `paiement_autorisations_user_id_created_at_index`;
 *
 *   ALTER TABLE `demande_autorisations`
 *     DROP INDEX `demande_autorisations_user_id_created_at_index`;
 *
 * Les index composites (user_id, created_at) couvrent à la fois le filtre du
 * demandeur et le tri `created_at DESC` utilisé par la pagination.
 *
 * Le SQL est spécifique à MySQL : sur un autre driver (SQLite des tests, par
 * exemple) la migration ne fait rien plutôt que d'échouer.
 */
return new class extends Migration
{
    /**
     * Index à créer, au format [table, nom de l'index, colonnes].
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private const INDEXES = [
        ['demande_autorisations', 'demande_autorisations_user_id_created_at_index', '`user_id`, `created_at`'],
        ['paiement_autorisations', 'paiement_autorisations_user_id_created_at_index', '`user_id`, `created_at`'],
        ['paiement_autorisations', 'paiement_autorisations_demande_autorisation_id_index', '`demande_autorisation_id`'],
    ];

    /**
     * Crée les index manquants.
     *
     * @return void
     */
    public function up()
    {
        if (!$this->supportsRawIndexStatements()) {
            return;
        }

        foreach (self::INDEXES as [$table, $index, $columns]) {
            if ($this->indexExists($table, $index)) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$index}` ({$columns})");
        }
    }

    /**
     * Supprime les index créés par cette migration.
     *
     * @return void
     */
    public function down()
    {
        if (!$this->supportsRawIndexStatements()) {
            return;
        }

        foreach (self::INDEXES as [$table, $index, $columns]) {
            if (!$this->indexExists($table, $index)) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
        }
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
     * Indique si un index existe déjà sur la table (MySQL uniquement).
     *
     * @param  string $table
     * @param  string $index
     * @return bool
     */
    private function indexExists(string $table, string $index): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate
               FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name = ?
                AND index_name = ?',
            [$table, $index]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};

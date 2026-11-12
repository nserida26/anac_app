<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prépare la base MySQL utilisée par les tests (phpunit.xml : DB_DATABASE=sgdla_test).
 *
 * Les migrations du projet ne tournent ni sur SQLite (instructions MySQL brutes)
 * ni d'un seul tenant (« php artisan migrate » échoue sur une ancienne migration) :
 * on recopie donc la STRUCTURE de la base locale, plus quelques référentiels.
 * Aucune donnée personnelle n'est copiée.
 */
class PreparerBaseTest extends Command
{
    protected $signature = 'base-test:preparer
                            {--base=sgdla_test : Nom de la base de test}
                            {--force : Recréer la base si elle existe déjà}';

    protected $description = 'Crée la base de test à partir de la structure de la base locale (sans données personnelles).';

    /** Tables de référence copiées avec leur contenu (le reste est vide). */
    private const REFERENTIELS = [
        'migrations', 'roles', 'permissions', 'role_has_permissions',
        'categorie_licences', 'type_demandes', 'type_licences', 'type_formations', 'qualifications',
        'type_licence_qualification', 'centre_medicals', 'autorites', 'type_avions',
    ];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Interdit en production.');
            return self::FAILURE;
        }

        $source = DB::connection()->getDatabaseName();
        $cible = (string) $this->option('base');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $cible) || $cible === $source) {
            $this->error("Nom de base de test invalide : « $cible » (source : $source).");
            return self::FAILURE;
        }

        $existe = (bool) DB::selectOne('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$cible]);
        if ($existe && !$this->option('force')) {
            $this->error("La base « $cible » existe déjà : relancez avec --force pour la recréer.");
            return self::FAILURE;
        }
        if ($existe) {
            DB::statement("DROP DATABASE `$cible`");
        }
        DB::statement("CREATE DATABASE `$cible` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Connexion dédiée : les clés étrangères des CREATE TABLE se résolvent dans la base de test.
        config(['database.connections.base_test' => array_merge(config('database.connections.' . config('database.default')), ['database' => $cible])]);
        $test = DB::connection('base_test');
        $test->statement('SET FOREIGN_KEY_CHECKS = 0');

        $tables = collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($ligne) => array_values((array) $ligne)[0]);

        foreach ($tables as $table) {
            $creation = DB::selectOne("SHOW CREATE TABLE `$table`")->{'Create Table'};
            $test->statement($creation);
        }

        // La copie passe par la connexion principale : contrôles de clés étrangères suspendus le temps de la copie.
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        $copies = 0;
        try {
            foreach (self::REFERENTIELS as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("INSERT INTO `$cible`.`$table` SELECT * FROM `$source`.`$table`");
                    $copies++;
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            $test->statement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->info("Base « $cible » prête : {$tables->count()} tables (structure), $copies référentiels copiés.");

        return self::SUCCESS;
    }
}

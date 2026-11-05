<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rend l'état civil facultatif sur les demandeurs.
     *
     * Les comptes « autorisation » ne saisissent ni date ni lieu de naissance :
     * ces colonnes doivent donc accepter NULL. Le projet utilise Laravel 8 sans
     * doctrine/dbal, ce qui interdit `->change()` ; la modification est faite en
     * SQL brut (MySQL).
     *
     * @return void
     */
    public function up()
    {
        DB::statement('ALTER TABLE `demandeurs` MODIFY `date_naissance` DATE NULL');
        DB::statement('ALTER TABLE `demandeurs` MODIFY `lieu_naissance` VARCHAR(255) NULL');
    }

    /**
     * Rétablit les colonnes en NOT NULL.
     *
     * MySQL refuse le retour à NOT NULL tant que des valeurs NULL subsistent :
     * elles sont remplacées par des valeurs neutres, ce qui ne permet pas de
     * distinguer ensuite les profils réellement renseignés.
     *
     * @return void
     */
    public function down()
    {
        DB::table('demandeurs')
            ->whereNull('date_naissance')
            ->update(['date_naissance' => '1970-01-01']);

        DB::table('demandeurs')
            ->whereNull('lieu_naissance')
            ->update(['lieu_naissance' => '']);

        DB::statement('ALTER TABLE `demandeurs` MODIFY `date_naissance` DATE NOT NULL');
        DB::statement('ALTER TABLE `demandeurs` MODIFY `lieu_naissance` VARCHAR(255) NOT NULL');
    }
};

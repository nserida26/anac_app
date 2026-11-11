<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 2 : la désignation d'examinateur devient l'autorisation d'Examinateur ANAC,
 * enregistrée par l'ANAC avec son numéro et son document (date_debut = délivrance,
 * date_fin = expiration). Les autorisations non retirées donnent le rôle « examinateur_anac ».
 */
return new class extends Migration
{
    private const ROLE = 'examinateur_anac';

    public function up()
    {
        Schema::table('designations_examinateur', function (Blueprint $table) {
            // Nullables pour la base : obligatoires à la saisie (contrôleur).
            $table->string('numero', 100)->nullable()->unique()->after('demandeur_id');
            $table->string('document')->nullable()->after('numero');
        });

        $roleId = DB::table('roles')->where('name', self::ROLE)->where('guard_name', 'web')->value('id');
        if ($roleId) {
            DB::table('designations_examinateur')
                ->join('demandeurs', 'demandeurs.id', '=', 'designations_examinateur.demandeur_id')
                ->whereNull('designations_examinateur.retiree_le')
                ->whereNotNull('demandeurs.user_id')
                ->distinct()
                ->pluck('demandeurs.user_id')
                ->each(fn ($userId) => DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $userId,
                ]));
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        $roleId = DB::table('roles')->where('name', self::ROLE)->where('guard_name', 'web')->value('id');
        if ($roleId) {
            DB::table('model_has_roles')->where('role_id', $roleId)->delete();
        }

        Schema::table('designations_examinateur', function (Blueprint $table) {
            $table->dropUnique(['numero']);
            $table->dropColumn(['numero', 'document']);
        });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

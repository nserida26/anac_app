<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Rôles du cahier « Corrections et évolutions du SGDLA » (lot 1). */
    private const ROLES = ['instructeur', 'examinateur_anac', 'examinateur_centre'];

    /**
     * - Rôles Instructeur, Examinateur ANAC, Examinateur des centres de formation.
     * - Un instructeur agréé a les fonctionnalités d'un centre de formation (personne
     *   physique) : il dispose d'un « espace » centre_formations de type « instructeur ».
     * - Reprise de l'existant : les titulaires dont la case « instructeur » est cochée
     *   reçoivent le rôle et leur espace (la case est conservée, plus lue).
     */
    public function up()
    {
        foreach (self::ROLES as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        Schema::table('centre_formations', function (Blueprint $table) {
            $table->enum('type', ['centre', 'instructeur'])->default('centre')->after('libelle');
        });

        $instructeur = Role::findByName('instructeur', 'web');
        $demandeurs = DB::table('demandeurs')->where('is_instructeur', 1)->whereNotNull('user_id')->get(['id', 'np', 'user_id']);
        foreach ($demandeurs as $demandeur) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $instructeur->id, 'model_type' => 'App\\Models\\User', 'model_id' => $demandeur->user_id,
            ]);
            if (!DB::table('centre_formations')->where('user_id', $demandeur->user_id)->exists()) {
                DB::table('centre_formations')->insert([
                    'libelle' => $demandeur->np, 'type' => 'instructeur', 'user_id' => $demandeur->user_id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        // Espaces instructeur sans formation rattachée : supprimés ; les autres sont conservés en « centre ».
        $espaces = DB::table('centre_formations')->where('type', 'instructeur')->pluck('id');
        $utilises = DB::table('formations')->whereIn('centre_formation_id', $espaces)->pluck('centre_formation_id')->unique();
        DB::table('centre_formations')->whereIn('id', $espaces->diff($utilises))->delete();

        Schema::table('centre_formations', function (Blueprint $table) {
            $table->dropColumn('type');
        });

        foreach (self::ROLES as $nom) {
            $role = Role::where('name', $nom)->where('guard_name', 'web')->first();
            if ($role) {
                DB::table('model_has_roles')->where('role_id', $role->id)->delete();
                $role->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

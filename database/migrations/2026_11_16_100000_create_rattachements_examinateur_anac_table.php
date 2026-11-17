<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Point 3 du cahier : un centre de formation « déclare » (rattache) un Examinateur ANAC.
 * Le lien vise la personne (demandeur), pas une autorisation : il redevient actif tout seul
 * avec une nouvelle autorisation. Un retrait est historisé (retire_le), jamais supprimé.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('rattachements_examinateur_anac', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('centre_formation_id');
            $table->unsignedBigInteger('demandeur_id');
            $table->unsignedBigInteger('rattache_par')->nullable();
            $table->timestamp('retire_le')->nullable();
            $table->unsignedBigInteger('retire_par')->nullable();
            $table->timestamps();

            // Noms explicites : les noms générés dépasseraient 64 caractères.
            $table->unique(['centre_formation_id', 'demandeur_id'], 'uq_rattachement_exam_anac');
            $table->foreign('centre_formation_id', 'fk_rattach_exam_anac_centre')->references('id')->on('centre_formations')->cascadeOnDelete();
            $table->foreign('demandeur_id', 'fk_rattach_exam_anac_demandeur')->references('id')->on('demandeurs')->cascadeOnDelete();
            $table->foreign('rattache_par', 'fk_rattach_exam_anac_par')->references('id')->on('users')->nullOnDelete();
            $table->foreign('retire_par', 'fk_rattach_exam_anac_retire_par')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rattachements_examinateur_anac');
    }
};

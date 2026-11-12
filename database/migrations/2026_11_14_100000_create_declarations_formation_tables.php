<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 5 : déclaration de formation par un centre (ou un instructeur), transmise au PEL.
 * Participants : titulaires (demandeur_id) ou ressortissants mauritaniens non titulaires
 * (nom, prénom, date de naissance, NNI). Le PEL valide ou rejette chaque participant ;
 * la validation d'un titulaire crée sa Formation.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('declarations_formation', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('centre_formation_id')->constrained('centre_formations')->cascadeOnDelete();
            $table->foreignId('type_formation_id')->constrained('type_formations');
            // type_licences.id est un INT signé (table ancienne).
            $table->integer('type_licence_id')->nullable();
            $table->foreign('type_licence_id', 'fk_declaration_type_licence')->references('id')->on('type_licences')->nullOnDelete();
            $table->string('intitule')->nullable();
            $table->date('date_formation');
            $table->string('lieu')->nullable();
            // Personnel du centre (tables MyISAM : pas de clé étrangère possible)
            $table->unsignedBigInteger('instructeur_id')->nullable();
            $table->unsignedBigInteger('examinateur_id')->nullable();
            $table->unsignedBigInteger('dispositif_formation_id')->nullable();
            $table->string('document');                 // disque privé
            $table->string('rapport')->nullable();      // rapport d'examen, disque privé
            $table->string('statut', 20)->default('soumise')->index();   // soumise | traitee
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('participants_declaration', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('declaration_formation_id')->constrained('declarations_formation')->cascadeOnDelete();
            $table->foreignId('demandeur_id')->nullable()->constrained('demandeurs')->nullOnDelete();
            // Ressortissant non titulaire
            $table->string('nom')->nullable();
            $table->string('prenom')->nullable();
            $table->date('date_naissance')->nullable();
            $table->string('nni', 20)->nullable()->index();
            $table->string('attestation')->nullable();  // disque privé, facultative
            $table->string('statut', 20)->default('en_attente');           // en_attente | validee | rejetee
            $table->text('motif_rejet')->nullable();
            $table->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('traite_le')->nullable();
            $table->foreignId('formation_id')->nullable()->constrained('formations')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('participants_declaration');
        Schema::dropIfExists('declarations_formation');
    }
};

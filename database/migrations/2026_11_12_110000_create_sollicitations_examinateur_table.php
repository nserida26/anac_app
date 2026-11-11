<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 2 : un centre de formation (ou un instructeur) sollicite un Examinateur ANAC
 * pour examiner un stagiaire. Cycle : en_attente → acceptee | refusee | annulee ;
 * acceptee → realisee (rapport déposé, formation créée).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('sollicitations_examinateur', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('centre_formation_id')->constrained('centre_formations')->cascadeOnDelete();
            $table->foreignId('designation_examinateur_id')->constrained('designations_examinateur')->cascadeOnDelete();
            $table->foreignId('demandeur_id')->constrained('demandeurs')->cascadeOnDelete();
            // type_licences.id est un INT signé (table ancienne).
            $table->integer('type_licence_id');
            $table->foreign('type_licence_id', 'fk_sollicitation_type_licence')->references('id')->on('type_licences');
            $table->foreignId('type_formation_id')->nullable()->constrained('type_formations')->nullOnDelete();
            $table->date('date_examen');
            $table->string('lieu')->nullable();
            $table->text('message')->nullable();
            $table->string('statut', 20)->default('en_attente')->index();
            $table->text('motif_refus')->nullable();
            $table->timestamp('repondu_le')->nullable();
            $table->foreignId('formation_id')->nullable()->constrained('formations')->nullOnDelete();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sollicitations_examinateur');
    }
};

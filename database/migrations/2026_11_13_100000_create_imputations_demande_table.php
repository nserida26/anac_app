<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 3 : historique des imputations d'une demande (qui, quoi, à qui, quand).
 * Une seule imputation active par demande ; une réimputation désactive la précédente
 * sans l'effacer. demandes.evaluateur_id reste l'évaluateur courant (id du compte).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('imputations_demande', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_auteur', 10);          // pel | sma
            $table->string('type', 20);                 // evaluateur | sma | pel (traitée par le PEL)
            $table->foreignId('destinataire_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('commentaire')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['demande_id', 'active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('imputations_demande');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiches_paie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes');
            $table->date('mois'); // toujours le 1er du mois
            $table->decimal('salaire_base', 10, 2); // copié de l'historique au moment de la création
            $table->string('statut')->default('brouillon'); // brouillon, validee, payee
            $table->date('date_reglement')->nullable();
            $table->string('reference_reglement')->nullable();
            $table->timestamps();

            // NF04 : une seule fiche par employé et par mois
            $table->unique(['employe_id', 'mois']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiches_paie');
    }
};

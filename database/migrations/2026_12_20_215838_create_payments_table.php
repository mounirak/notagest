
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Numero unique du reçu
            $table->string('reference')->unique();

            // Participation concernée
            $table->foreignId('participation_id')
                ->constrained('participations')
                ->restrictOnDelete();

            // Montant payé
            $table->decimal('montant', 15, 2);

            // Date du paiement
            $table->date('date_paiement');

            // Espèces, chèque ou virement
            $table->string('mode_paiement');

            // Etat du paiement
            $table->string('statut')->default('valide');

            // Informations d'annulation
            $table->text('motif_annulation')->nullable();

            $table->foreignId('annule_par')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('annule_le')->nullable();

            // Auteur de l'enregistrement
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['participation_id', 'statut']);
            $table->index('date_paiement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

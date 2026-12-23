<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // primes et retenues d'une fiche de paie
        Schema::create('lignes_paie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiche_paie_id')->constrained('fiches_paie')->cascadeOnDelete();
            $table->string('type'); // prime, retenue
            $table->string('motif');
            $table->decimal('montant', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_paie');
    }
};

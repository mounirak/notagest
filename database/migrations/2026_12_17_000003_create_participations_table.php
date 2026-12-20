<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('dossier_id')->constrained()->restrictOnDelete();
            $table->string('qualite');
            $table->decimal('montant_du', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['client_id', 'dossier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participations');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // chaque changement de salaire = une nouvelle ligne (on garde les anciennes)
        Schema::create('historique_salaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes');
            $table->decimal('salaire_base', 10, 2);
            $table->date('date_effet');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_salaires');
    }
};

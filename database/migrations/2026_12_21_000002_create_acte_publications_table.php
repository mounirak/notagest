<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acte_publications', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('acte_id')->constrained()->restrictOnDelete();
            $table->foreignId('participation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['acte_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acte_publications');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('inventory_code')->unique();   // INV-001
            $table->string('category');                    // Bureau, Imprimante, Chaise
            $table->string('designation');                 // Imprimante HP LaserJet
            $table->string('location')->nullable();        // Salle 1, Accueil
            $table->string('assignment')->nullable();      // Me Karim Benali
            $table->foreignId('assigned_to_id')->nullable()->after('assignment')->constrained('users')->nullOnDelete();
            $table->date('acquisition_date')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->enum('state', ['disponible', 'en_panne', 'en_reparation', 'reforme'])->default('disponible');
            $table->foreignId('replaced_by_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};

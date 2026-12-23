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

            $table->string('inventory_code')->unique();
            $table->string('category');
            $table->string('designation');

            $table->string('location')->nullable();
            $table->string('assignment')->nullable();

            $table->foreignId('assigned_to_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('acquisition_date')->nullable();
            $table->decimal('cost', 10, 2)->nullable();

            $table->enum('state', [
                'disponible',
                'en_panne',
                'en_reparation',
                'reforme'
            ])->default('disponible');

            $table->foreignId('replaced_by_id')
                ->nullable()
                ->constrained('assets')
                ->nullOnDelete();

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

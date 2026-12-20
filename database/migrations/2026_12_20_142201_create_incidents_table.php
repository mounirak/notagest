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
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // INC-2026-007
            $table->foreignId('asset_id')->constrained();
            $table->text('description');
            $table->date('incident_date');
            $table->string('photo_path')->nullable();       // stocké hors public (NF01)
            $table->enum('status', ['ouvert', 'clos'])->default('ouvert');
            $table->foreignId('reported_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};

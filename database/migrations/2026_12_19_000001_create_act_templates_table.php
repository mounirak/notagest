<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('act_templates', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->string('title', 120);
            $table->string('locale', 2);
            $table->text('body');
            $table->timestamps();
            $table->unique(['title', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('act_templates');
    }
};

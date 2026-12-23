<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acte_signature_images', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('acte_id')->primary()->constrained()->restrictOnDelete();
            $table->mediumText('jpeg_base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acte_signature_images');
    }
};

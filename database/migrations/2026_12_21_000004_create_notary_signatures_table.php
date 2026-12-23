<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notary_signatures', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->uuid('version');
            $table->mediumText('jpeg_base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notary_signatures');
    }
};

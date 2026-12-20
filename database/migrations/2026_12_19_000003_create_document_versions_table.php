<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients', 'user_id')) {
            throw new RuntimeException('F09 requires the client account link clients.user_id.');
        }

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('status', 24);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->unique(['document_request_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};

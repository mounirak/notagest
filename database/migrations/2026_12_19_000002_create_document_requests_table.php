<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumns('dossiers', ['id', 'reference'])
            || ! Schema::hasColumns('clients', ['id', 'nom'])
            || ! Schema::hasColumns('participations', ['id', 'dossier_id', 'client_id', 'qualite'])) {
            throw new RuntimeException('Apply the dossier, client and participation migrations before F04.');
        }

        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 120);
            $table->text('instructions')->nullable();
            $table->date('due_on')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requests');
    }
};

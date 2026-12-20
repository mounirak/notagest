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
        if (Schema::hasColumn('assets', 'assigned_to_id')) {
            return;
        }

        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('assigned_to_id')->nullable()->after('assignment')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The assets creation migration already defines this column. Preserve it and its assignments.
    }
};

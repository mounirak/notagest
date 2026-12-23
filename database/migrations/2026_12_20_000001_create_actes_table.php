<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $templateEngine = $connection->table('information_schema.TABLES')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', $connection->getTablePrefix().'act_templates')
                ->value('ENGINE');

            if ($templateEngine !== null && strcasecmp($templateEngine, 'InnoDB') !== 0) {
                $table = $connection->getSchemaGrammar()->wrapTable('act_templates');
                $connection->statement("ALTER TABLE {$table} ENGINE=InnoDB");
            }
        }

        Schema::create('actes', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('dossier_id')->constrained()->restrictOnDelete();
            $table->foreignId('act_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 120);
            $table->string('locale', 2);
            $table->text('body');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('validated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('signed_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actes');
    }
};

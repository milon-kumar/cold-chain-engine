<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * command: php artisan migrate --path=database/migrations/2026_11_30_060014_create_alert_rules_table.php
     */
    public function up(): void
    {
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sensor_id')->constrained()->cascadeOnDelete();
            $table->enum('condition', ['>', '<']);
            $table->decimal('threshold', 8, 2);
            $table->unsignedInteger('duration_minutes');
            $table->enum('current_state', ['OK', 'ALERTING', 'RESOLVED'])->default('OK');
            $table->timestamp('breach_started_at')->nullable();
            $table->timestamp('last_processed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'sensor_id']);
        });
    }

    /**
     * Reverse the migrations.
     * command: php artisan migrate:rollback --path=database/migrations/2026_11_30_060014_create_alert_rules_table.php
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_rules');
    }
};

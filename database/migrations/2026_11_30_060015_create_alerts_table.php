<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * command: php artisan migrate --path=database/migrations/2026_11_30_060015_create_alerts_table.php
     */
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alert_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sensor_id')->constrained()->cascadeOnDelete();
            $table->decimal('triggered_value', 8, 2);
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'started_at']);
            $table->index(['tenant_id', 'sensor_id']);
        });
    }

    /**
     * Reverse the migrations.
     * command: php artisan migrate:rollback --path=database/migrations/2026_11_30_060015_create_alerts_table.php
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * command: php artisan migrate --path=database/migrations/2026_11_30_060012_create_sensors_table.php
     */
    public function up(): void
    {
        Schema::create('sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('sensor_uid');                
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('unit', 10)->default('C');
            $table->unsignedInteger('offline_after_minutes')->default(10);
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_offline')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'sensor_uid']);  
            $table->index(['is_offline', 'last_seen_at']);
        });
    }

    /**
     * Reverse the migrations.
     * command: php artisan migrate:rollback --path=database/migrations/2026_11_30_060012_create_sensors_table.php
     */
    public function down(): void
    {
        Schema::dropIfExists('sensors');
    }
};

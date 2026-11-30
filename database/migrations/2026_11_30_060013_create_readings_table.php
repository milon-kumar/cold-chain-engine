<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * command: php artisan migrate --path=database/migrations/2026_11_30_060013_create_readings_table.php
     */
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sensor_id')->constrained()->cascadeOnDelete();
            $table->decimal('value', 8, 2);
            $table->timestamp('recorded_at');             
            $table->timestamp('created_at')->useCurrent(); 

            $table->unique(['sensor_id', 'recorded_at']);
            $table->index(['tenant_id', 'sensor_id', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     * command: php artisan migrate:rollback --path=database/migrations/2026_11_30_060013_create_readings_table.php
     */
    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};

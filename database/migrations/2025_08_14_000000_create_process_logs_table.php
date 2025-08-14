<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('process_logs', function (Blueprint $table) {
            $table->id();
            $table->string('process_type');
            $table->string('process_id')->index();
            $table->string('level')->default('info');
            $table->string('step')->nullable();
            $table->text('message');
            $table->json('context')->nullable();

            // extras recomendados
            $table->boolean('outcome')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->string('actor_type', 50)->nullable();
            $table->string('actor_id', 100)->nullable();
            $table->uuid('correlation_id')->nullable();

            $table->timestamps();

            // índices útiles
            $table->index(['process_type', 'process_id', 'created_at'], 'pl_type_id_created_idx');
            $table->index('level', 'pl_level_idx');
            $table->index('step', 'pl_step_idx');
            $table->index('correlation_id', 'pl_corr_idx');
            $table->index(['actor_type', 'actor_id'], 'pl_actor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_logs');
    }
};

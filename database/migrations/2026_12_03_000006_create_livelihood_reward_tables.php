<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livelihood_reward_criteria', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->json('criteria_json');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('livelihood_reward_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('period_label', 80)->index();
            $table->foreignId('criteria_id')->nullable()->constrained('livelihood_reward_criteria')->nullOnDelete();
            $table->json('criteria_snapshot_json');
            $table->unsignedInteger('total_evaluated')->default(0);
            $table->unsignedInteger('total_qualified')->default(0);
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('run_at')->index();
            $table->timestamps();
        });

        Schema::create('livelihood_reward_candidates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('livelihood_reward_run_id')->constrained('livelihood_reward_runs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_eligible')->default(false)->index();
            $table->decimal('score', 8, 2)->default(0);
            $table->json('criteria_evaluation_json');
            $table->string('review_status', 30)->default('identified')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();

            $table->unique(['livelihood_reward_run_id', 'user_id'], 'livelihood_run_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livelihood_reward_candidates');
        Schema::dropIfExists('livelihood_reward_runs');
        Schema::dropIfExists('livelihood_reward_criteria');
    }
};

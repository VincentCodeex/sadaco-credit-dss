<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shap_feedbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_risk_assessment_id')->constrained('loan_risk_assessments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('clarity_rating');
            $table->unsignedTinyInteger('usefulness_rating');
            $table->text('comments')->nullable();
            $table->timestamps();

            $table->unique(['loan_risk_assessment_id', 'user_id'], 'shap_feedback_assessment_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shap_feedbacks');
    }
};

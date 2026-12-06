<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('interest_rate', 8, 4)->default(0);
            $table->string('interest_type', 30)->default('diminishing');
            $table->decimal('processing_fee_rate', 8, 4)->default(0);
            $table->decimal('insurance_rate', 8, 4)->default(0);
            $table->decimal('retention_rate', 8, 4)->default(0);
            $table->json('other_deductions_json')->nullable();
            $table->decimal('late_penalty_rate', 8, 4)->default(0);
            $table->unsignedSmallInteger('penalty_grace_days')->default(0);
            $table->decimal('min_amount', 12, 2)->default(1000);
            $table->decimal('max_amount', 12, 2)->default(100000);
            $table->unsignedSmallInteger('min_term_months')->default(3);
            $table->unsignedSmallInteger('max_term_months')->default(12);
            $table->decimal('cbu_multiplier', 8, 2)->default(3);
            $table->json('cycle_rules_json')->nullable();
            $table->json('risk_limit_multipliers_json')->nullable();
            $table->decimal('requires_collateral_above', 12, 2)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('application_no', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('loan_product_id')->constrained('loan_products')->restrictOnDelete();
            $table->decimal('requested_amount', 12, 2);
            $table->unsignedSmallInteger('term_months');
            $table->text('loan_purpose');
            $table->boolean('has_outside_loans')->default(false);
            $table->boolean('collateral_declared')->default(false);
            $table->text('collateral_description')->nullable();
            $table->decimal('collateral_estimated_value', 12, 2)->nullable();
            $table->decimal('verified_income', 12, 2)->nullable();
            $table->decimal('verified_liabilities', 12, 2)->nullable();
            $table->string('status', 40)->default('submitted')->index();
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->text('decision_remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('loan_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('document_type', 60);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('verification_status', 30)->default('pending');
            $table->text('remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('outside_loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->string('institution_name', 150);
            $table->string('loan_type', 80)->nullable();
            $table->decimal('original_amount', 12, 2)->default(0);
            $table->decimal('remaining_balance', 12, 2);
            $table->decimal('monthly_amortization', 12, 2);
            $table->date('maturity_date')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });

        Schema::create('loan_commitments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->date('signed_date')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->text('remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ml_model_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('model_version', 60)->unique();
            $table->string('dataset_source', 40)->default('synthetic_dev')->index();
            $table->unsignedInteger('training_samples')->default(0);
            $table->unsignedInteger('test_samples')->default(0);
            $table->boolean('smote_applied')->default(true);
            $table->json('xgboost_metrics_json');
            $table->json('logistic_regression_metrics_json');
            $table->json('global_shap_json');
            $table->json('feature_schema_json');
            $table->string('artifact_path')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('trained_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('trained_at')->index();
            $table->timestamps();
        });

        Schema::create('loan_risk_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->foreignId('ml_model_run_id')->nullable()->constrained('ml_model_runs')->nullOnDelete();
            $table->json('input_features_json');
            $table->decimal('default_probability', 8, 6);
            $table->string('risk_level', 20)->index();
            $table->decimal('recommended_loan_limit', 12, 2);
            $table->json('limit_rule_breakdown_json')->nullable();
            $table->decimal('shap_base_value', 10, 6)->default(0);
            $table->json('shap_values_json');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->index();
            $table->timestamps();
        });

        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->string('loan_no', 50)->unique();
            $table->foreignId('loan_application_id')->unique()->constrained('loan_applications')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('loan_product_id')->constrained('loan_products')->restrictOnDelete();
            $table->decimal('principal_amount', 12, 2);
            $table->decimal('interest_rate', 8, 4);
            $table->unsignedSmallInteger('term_months');
            $table->decimal('total_interest', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_proceeds', 12, 2)->default(0);
            $table->decimal('total_payable', 12, 2)->default(0);
            $table->decimal('outstanding_balance', 12, 2)->default(0);
            $table->unsignedInteger('loan_cycle_number')->default(1);
            $table->string('status', 40)->default('pending_disbursement')->index();
            $table->timestamp('disbursed_at')->nullable()->index();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('maturity_date')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('loan_deductions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('deduction_type', 60);
            $table->string('label', 120);
            $table->decimal('rate_applied', 8, 4)->default(0);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('loan_repayment_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_no');
            $table->date('due_date')->index();
            $table->decimal('principal_due', 12, 2);
            $table->decimal('interest_due', 12, 2);
            $table->decimal('total_due', 12, 2);
            $table->decimal('penalty_due', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 30)->default('upcoming')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['loan_id', 'installment_no']);
        });

        Schema::create('loan_repayments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('loan_repayment_schedules')->nullOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('principal_paid', 12, 2)->default(0);
            $table->decimal('interest_paid', 12, 2)->default(0);
            $table->decimal('penalty_paid', 12, 2)->default(0);
            $table->string('or_number', 60)->nullable()->index();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_penalties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('loan_repayment_schedules')->cascadeOnDelete();
            $table->unsignedInteger('days_overdue')->default(0);
            $table->decimal('penalty_amount', 12, 2);
            $table->string('status', 30)->default('unpaid')->index();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('applied_at');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('demand_letters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('letter_level', 10)->index();
            $table->string('reference_no', 60)->unique();
            $table->decimal('overdue_amount', 12, 2);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->index();
            $table->string('pdf_path')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demand_letters');
        Schema::dropIfExists('loan_penalties');
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('loan_repayment_schedules');
        Schema::dropIfExists('loan_deductions');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('loan_risk_assessments');
        Schema::dropIfExists('ml_model_runs');
        Schema::dropIfExists('loan_commitments');
        Schema::dropIfExists('outside_loans');
        Schema::dropIfExists('loan_documents');
        Schema::dropIfExists('loan_applications');
        Schema::dropIfExists('loan_products');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_products', function (Blueprint $table): void {
            $table->decimal('savings_deduction_rate', 8, 4)->default(1.0000);
            $table->boolean('prepaid_interest')->default(false);
            $table->boolean('requires_facility_usage')->default(false);
            $table->unsignedTinyInteger('max_restructurings')->default(1);
            $table->json('policy_rules_json')->nullable();
        });

        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->foreignId('encoded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('maker_name', 150)->nullable();
            $table->string('spouse_name', 150)->nullable();
            $table->string('co_maker_name', 150)->nullable();
            $table->foreignId('co_maker_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('land_area_ha', 8, 2)->nullable();
            $table->string('land_tenure', 40)->nullable();
            $table->unsignedInteger('loan_cycle_number')->default(1);
            $table->decimal('deterministic_ceiling', 12, 2)->nullable();
            $table->decimal('model_recommended_amount', 12, 2)->nullable();
            $table->text('override_justification')->nullable();
            $table->boolean('routed_to_board')->default(false)->index();
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
        });

        Schema::create('loan_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->cascadeOnDelete();
            $table->unsignedTinyInteger('step_order');
            $table->string('role_flag', 50)->index();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 30)->default('pending')->index();
            $table->decimal('recommended_amount', 12, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->text('override_justification')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['loan_application_id', 'step_order']);
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->timestamp('deductions_acknowledged_at')->nullable();
            $table->string('borrower_acknowledgment_ref', 80)->nullable();
            $table->unsignedTinyInteger('restructuring_count')->default(0);
            $table->boolean('rehabilitation_required')->default(false);
            $table->timestamp('legal_action_started_at')->nullable();
        });

        Schema::create('restructurings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->unsignedTinyInteger('restructuring_no')->default(1);
            $table->decimal('previous_balance', 12, 2);
            $table->decimal('accrued_interest', 12, 2)->default(0);
            $table->decimal('accrued_penalty', 12, 2)->default(0);
            $table->decimal('new_principal', 12, 2);
            $table->unsignedSmallInteger('new_term_months');
            $table->decimal('new_interest_rate', 8, 4);
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 30)->default('approved')->index();
            $table->timestamps();
        });

        Schema::table('loan_repayment_schedules', function (Blueprint $table): void {
            $table->foreignId('restructuring_id')->nullable()->constrained('restructurings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loan_repayment_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('restructuring_id');
        });

        Schema::dropIfExists('restructurings');

        Schema::table('loans', function (Blueprint $table): void {
            $table->dropColumn([
                'deductions_acknowledged_at',
                'borrower_acknowledgment_ref',
                'restructuring_count',
                'rehabilitation_required',
                'legal_action_started_at',
            ]);
        });

        Schema::dropIfExists('loan_approvals');

        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('encoded_by');
            $table->dropConstrainedForeignId('co_maker_user_id');
            $table->dropConstrainedForeignId('board_resolution_id');
            $table->dropColumn([
                'maker_name',
                'spouse_name',
                'co_maker_name',
                'land_area_ha',
                'land_tenure',
                'loan_cycle_number',
                'deterministic_ceiling',
                'model_recommended_amount',
                'override_justification',
                'routed_to_board',
            ]);
        });

        Schema::table('loan_products', function (Blueprint $table): void {
            $table->dropColumn([
                'savings_deduction_rate',
                'prepaid_interest',
                'requires_facility_usage',
                'max_restructurings',
                'policy_rules_json',
            ]);
        });
    }
};

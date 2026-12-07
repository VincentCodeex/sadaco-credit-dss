<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_data_sheets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('civil_status', 30)->nullable();
            $table->string('present_address', 255);
            $table->string('barangay', 100)->nullable();
            $table->string('city_municipality', 100)->nullable();
            $table->string('province', 100)->index();
            $table->string('birth_place', 150)->nullable();
            $table->date('birth_date');
            $table->string('citizenship', 60)->default('Filipino');
            $table->boolean('has_capacity_to_contract')->default(true);
            $table->string('contact_no', 40)->nullable();
            $table->string('educational_attainment', 100)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->text('rsbsa_no')->nullable(); // Encrypted (RA 10173)
            $table->text('tin')->nullable(); // Encrypted (RA 10173)
            $table->string('gov_id_type', 60)->nullable();
            $table->text('gov_id_number')->nullable(); // Encrypted (RA 10173)
            $table->date('pmes_date')->nullable();
            $table->decimal('land_area_ha', 8, 2)->default(0);
            $table->string('land_tenure', 40)->nullable();
            $table->decimal('monthly_salary', 12, 2)->default(0);
            $table->decimal('annual_salary', 12, 2)->default(0);
            $table->string('other_income_source', 150)->nullable();
            $table->decimal('monthly_income', 12, 2)->default(0);
            $table->string('nearest_relative_name', 150)->nullable();
            $table->string('nearest_relative_relationship', 80)->nullable();
            $table->string('id_photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('dependents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('personal_data_sheet_id')->constrained('personal_data_sheets')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->unsignedTinyInteger('age');
            $table->string('relationship', 80);
            $table->timestamps();
        });

        Schema::create('pmes_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->date('session_date')->index();
            $table->string('venue', 150);
            $table->string('facilitator', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_terminations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('termination_type', 30)->index();
            $table->string('status', 40)->default('notice_filed')->index();
            $table->date('notice_date');
            $table->date('effective_date')->nullable();
            $table->date('hearing_date')->nullable();
            $table->text('cause')->nullable();
            $table->text('written_decision_summary')->nullable();
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->date('appeal_deadline')->nullable();
            $table->timestamp('appealed_at')->nullable();
            $table->string('next_of_kin_name', 150)->nullable();
            $table->decimal('gross_share_and_interests', 12, 2)->default(0);
            $table->decimal('offset_loan_balance', 12, 2)->default(0);
            $table->decimal('refundable_amount', 12, 2)->default(0);
            $table->boolean('solvency_check_passed')->nullable();
            $table->string('refund_or_no', 60)->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('membership_applications', function (Blueprint $table): void {
            $table->string('membership_fee_or_no', 60)->nullable();
            $table->timestamp('membership_fee_refunded_at')->nullable();
            $table->string('membership_fee_refund_or_no', 60)->nullable();
            $table->unsignedInteger('initial_shares_subscribed')->default(0);
            $table->unsignedInteger('initial_shares_paid')->default(0);
            $table->foreignId('gm_recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('gm_recommended_at')->nullable();
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->foreignId('secretary_attested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('board_chair_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('decision_due_at')->nullable();
            $table->timestamp('appealed_at')->nullable();
            $table->date('appeal_due_at')->nullable();
            $table->string('appeal_decision', 30)->nullable();
            $table->timestamp('appeal_decided_at')->nullable();
        });

        Schema::table('member_profiles', function (Blueprint $table): void {
            $table->boolean('is_legacy_cap_exempt')->default(false);
            $table->timestamp('continuing_education_completed_at')->nullable();
            $table->boolean('patronage_compliant')->default(true);
            $table->boolean('is_class_a')->default(false);
            $table->boolean('voting_suspended_by_board')->default(false);
            $table->foreignId('voting_reinstated_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->string('credit_standing', 30)->default('good')->index();
            $table->timestamp('rehabilitated_at')->nullable();
            $table->timestamp('membership_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('voting_reinstated_resolution_id');
            $table->dropColumn([
                'is_legacy_cap_exempt',
                'continuing_education_completed_at',
                'patronage_compliant',
                'is_class_a',
                'voting_suspended_by_board',
                'credit_standing',
                'rehabilitated_at',
                'membership_approved_at',
            ]);
        });

        Schema::table('membership_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('gm_recommended_by');
            $table->dropConstrainedForeignId('board_resolution_id');
            $table->dropConstrainedForeignId('secretary_attested_by');
            $table->dropConstrainedForeignId('board_chair_approved_by');
            $table->dropColumn([
                'membership_fee_or_no',
                'membership_fee_refunded_at',
                'membership_fee_refund_or_no',
                'initial_shares_subscribed',
                'initial_shares_paid',
                'gm_recommended_at',
                'decision_due_at',
                'appealed_at',
                'appeal_due_at',
                'appeal_decision',
                'appeal_decided_at',
            ]);
        });

        Schema::dropIfExists('membership_terminations');
        Schema::dropIfExists('pmes_sessions');
        Schema::dropIfExists('dependents');
        Schema::dropIfExists('personal_data_sheets');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('member_code', 50)->unique();
            $table->date('birth_date')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('civil_status', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('barangay', 100)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('land_tenure', 60)->nullable();
            $table->decimal('farm_size_ha', 8, 2)->default(0);
            $table->decimal('monthly_income', 12, 2)->default(0);
            $table->decimal('other_income', 12, 2)->default(0);
            $table->unsignedSmallInteger('household_size')->default(1);
            $table->decimal('share_capital_balance', 12, 2)->default(0);
            $table->decimal('cbu_balance', 12, 2)->default(0);
            $table->decimal('savings_balance', 12, 2)->default(0);
            $table->unsignedInteger('current_loan_cycle')->default(0);
            $table->decimal('current_loan_limit', 12, 2)->default(0);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('application_no', 50)->unique();
            $table->string('status', 40)->default('submitted')->index();
            $table->date('birth_date')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('civil_status', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('barangay', 100)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('land_tenure', 60)->nullable();
            $table->decimal('farm_size_ha', 8, 2)->default(0);
            $table->decimal('monthly_income', 12, 2)->default(0);
            $table->text('missing_requirements_notes')->nullable();
            $table->decimal('membership_fee_paid', 12, 2)->default(0);
            $table->decimal('initial_share_capital_paid', 12, 2)->default(0);
            $table->string('or_number', 60)->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('membership_application_id')->constrained('membership_applications')->cascadeOnDelete();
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

        Schema::create('pmes_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->dateTime('scheduled_at')->index();
            $table->string('venue', 150);
            $table->string('facilitator', 120)->nullable();
            $table->unsignedInteger('max_slots')->default(30);
            $table->string('status', 30)->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pmes_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pmes_schedule_id')->constrained('pmes_schedules')->cascadeOnDelete();
            $table->foreignId('membership_application_id')->constrained('membership_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('attendance_status', 30)->default('scheduled')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['pmes_schedule_id', 'membership_application_id'], 'pmes_schedule_application_unique');
        });

        Schema::create('annual_share_pledges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('pledge_year')->index();
            $table->decimal('pledged_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'pledge_year']);
        });

        Schema::create('share_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('annual_share_pledge_id')->unique()->constrained('annual_share_pledges')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('certificate_number', 60)->unique();
            $table->unsignedInteger('shares_count');
            $table->decimal('par_value', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->timestamps();
        });

        Schema::create('passbook_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('account_type', 30)->index();
            $table->string('transaction_type', 40)->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('reference_no', 60)->nullable()->index();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transacted_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passbook_transactions');
        Schema::dropIfExists('share_certificates');
        Schema::dropIfExists('annual_share_pledges');
        Schema::dropIfExists('pmes_attendances');
        Schema::dropIfExists('pmes_schedules');
        Schema::dropIfExists('membership_documents');
        Schema::dropIfExists('membership_applications');
        Schema::dropIfExists('member_profiles');
    }
};

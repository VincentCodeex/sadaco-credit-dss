<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subscription_no', 60)->unique();
            $table->string('share_class', 20)->default('common')->index();
            $table->unsignedInteger('shares_subscribed');
            $table->decimal('par_value', 12, 2)->default(500.00);
            $table->decimal('total_subscribed_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('payment_mode', 30)->default('annual');
            $table->unsignedSmallInteger('pledge_year')->index();
            $table->boolean('is_initial_subscription')->default(false);
            $table->date('buildup_due_date')->nullable()->index();
            $table->string('board_resolution_ref', 80)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('share_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('share_subscription_id')->constrained('share_subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('entry_type', 20)->default('payment')->index();
            $table->foreignId('reverses_id')->nullable()->constrained('share_payments')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('or_number', 60)->nullable()->index();
            $table->date('payment_date')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('share_certificates', function (Blueprint $table): void {
            $table->foreignId('annual_share_pledge_id')->nullable()->change();
            $table->foreignId('share_subscription_id')->nullable()->constrained('share_subscriptions')->nullOnDelete();
            $table->string('share_class', 20)->default('common');
            $table->foreignId('chairperson_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('secretary_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->string('lost_affidavit_path')->nullable();
            $table->unsignedBigInteger('replaces_certificate_id')->nullable();
        });

        Schema::create('share_transfer_book', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('share_certificate_id')->constrained('share_certificates')->restrictOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('to_cooperative')->default(false);
            $table->unsignedInteger('shares_transferred');
            $table->decimal('transfer_amount', 12, 2);
            $table->decimal('transfer_fee', 12, 2)->default(0);
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->foreignId('new_certificate_id')->nullable()->constrained('share_certificates')->nullOnDelete();
            $table->string('status', 30)->default('completed')->index();
            $table->timestamp('transferred_at')->nullable()->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cbu_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->string('entry_type', 40)->index();
            $table->foreignId('reverses_id')->nullable()->constrained('cbu_ledger')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('running_balance', 12, 2);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('or_number', 60)->nullable()->index();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('savings_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('entry_type', 40)->index();
            $table->foreignId('reverses_id')->nullable()->constrained('savings_ledger')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('running_balance', 12, 2);
            $table->string('or_number', 60)->nullable()->index();
            $table->foreignId('credit_committee_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('revolving_capital_certificates', function (Blueprint $table): void {
            $table->id();
            $table->string('serial_no', 60)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('source_type', 40);
            $table->decimal('amount', 12, 2);
            $table->decimal('interest_rate', 6, 4)->default(0);
            $table->date('issued_date');
            $table->date('retirement_date')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revolving_capital_certificates');
        Schema::dropIfExists('savings_ledger');
        Schema::dropIfExists('cbu_ledger');
        Schema::dropIfExists('share_transfer_book');

        Schema::table('share_certificates', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('share_subscription_id');
            $table->dropConstrainedForeignId('chairperson_id');
            $table->dropConstrainedForeignId('secretary_id');
            $table->dropColumn(['share_class', 'status', 'lost_affidavit_path', 'replaces_certificate_id']);
        });

        Schema::dropIfExists('share_payments');
        Schema::dropIfExists('share_subscriptions');
    }
};

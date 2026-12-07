<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 60)->index();
            $table->string('key', 120)->index();
            $table->string('label', 180);
            $table->json('value_json');
            $table->date('effective_date')->index();
            $table->string('board_resolution_no', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['key', 'effective_date']);
        });

        Schema::create('board_resolutions', function (Blueprint $table): void {
            $table->id();
            $table->string('resolution_no', 80)->unique();
            $table->unsignedSmallInteger('series_year')->index();
            $table->date('meeting_date')->index();
            $table->string('resolution_type', 50)->index();
            $table->string('subject', 200);
            $table->text('summary')->nullable();
            $table->string('status', 30)->default('adopted')->index();
            $table->foreignId('attested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_flag', 50)->index();
            $table->date('term_start');
            $table->date('term_end')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('appointed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('board_resolution_id')->nullable()->constrained('board_resolutions')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'role_flag', 'is_active']);
        });

        Schema::create('governance_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 40)->index();
            $table->string('title', 180);
            $table->date('event_date')->index();
            $table->timestamp('notice_sent_at')->nullable();
            $table->unsignedInteger('eligible_voters_count')->default(0);
            $table->unsignedInteger('attendees_count')->default(0);
            $table->decimal('quorum_percentage_required', 5, 2)->default(25.00);
            $table->boolean('quorum_met')->default(false);
            $table->string('minutes_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('chart_of_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('account_code', 30)->unique();
            $table->string('account_name', 160);
            $table->string('account_type', 30)->index();
            $table->string('parent_code', 30)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('entry_no', 60)->unique();
            $table->date('entry_date')->index();
            $table->string('reference_type', 100)->nullable()->index();
            $table->unsignedBigInteger('reference_id')->nullable()->index();
            $table->string('description', 255);
            $table->string('or_number', 60)->nullable()->index();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reverses_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->string('memo', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('governance_events');
        Schema::dropIfExists('committee_assignments');
        Schema::dropIfExists('board_resolutions');
        Schema::dropIfExists('policy_settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('category', 30)->index();
            $table->string('unit_type', 40);
            $table->string('output_metric', 40);
            $table->decimal('member_rate', 12, 2);
            $table->decimal('non_member_rate', 12, 2);
            $table->unsignedInteger('daily_capacity')->default(1);
            $table->boolean('requires_operator')->default(true);
            $table->string('status', 30)->default('available')->index();
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('facility_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_no', 50)->unique();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('booker_type', 30)->index();
            $table->date('scheduled_date')->index();
            $table->string('time_slot', 40)->default('full_day');
            $table->string('operating_location');
            $table->decimal('estimated_quantity', 10, 2)->default(1);
            $table->decimal('rate_applied', 12, 2)->default(0);
            $table->decimal('computed_fee', 12, 2)->default(0);
            $table->string('status', 30)->default('pending')->index();
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('facility_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('facility_booking_id')->constrained('facility_bookings')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('or_number', 60)->nullable()->index();
            $table->date('payment_date')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('operator_job_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('facility_booking_id')->unique()->constrained('facility_bookings')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->string('status', 30)->default('scheduled')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('job_work_outputs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operator_job_order_id')->constrained('operator_job_orders')->cascadeOnDelete();
            $table->string('output_metric', 40);
            $table->decimal('quantity', 10, 2);
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        Schema::create('maintenance_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->cascadeOnDelete();
            $table->string('severity', 20)->default('medium')->index();
            $table->text('description');
            $table->string('status', 30)->default('open')->index();
            $table->timestamp('reported_at')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_reports');
        Schema::dropIfExists('job_work_outputs');
        Schema::dropIfExists('operator_job_orders');
        Schema::dropIfExists('facility_payments');
        Schema::dropIfExists('facility_bookings');
        Schema::dropIfExists('facilities');
    }
};

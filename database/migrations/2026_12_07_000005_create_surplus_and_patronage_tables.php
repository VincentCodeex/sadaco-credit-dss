<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surplus_allocations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year')->unique();
            $table->decimal('net_surplus', 12, 2);
            $table->decimal('reserve_fund_pct', 5, 2)->default(10.00);
            $table->decimal('cetf_local_pct', 5, 2)->default(5.00);
            $table->decimal('cetf_federation_pct', 5, 2)->default(5.00);
            $table->decimal('cdf_pct', 5, 2)->default(3.00);
            $table->decimal('optional_fund_pct', 5, 2)->default(7.00);
            $table->decimal('isc_and_patronage_pct', 5, 2)->default(70.00);
            $table->decimal('reserve_fund_amount', 12, 2)->default(0);
            $table->decimal('cetf_local_amount', 12, 2)->default(0);
            $table->decimal('cetf_federation_amount', 12, 2)->default(0);
            $table->decimal('cdf_amount', 12, 2)->default(0);
            $table->decimal('optional_fund_amount', 12, 2)->default(0);
            $table->decimal('isc_amount', 12, 2)->default(0);
            $table->decimal('patronage_amount', 12, 2)->default(0);
            $table->decimal('leftover_to_reserve', 12, 2)->default(0);
            $table->string('status', 30)->default('approved')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('patronage_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('surplus_allocation_id')->nullable()->constrained('surplus_allocations')->nullOnDelete();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->string('patron_type', 20)->index();
            $table->decimal('patronage_base_amount', 12, 2)->default(0);
            $table->decimal('refund_rate', 8, 6)->default(0);
            $table->decimal('refund_amount', 12, 2);
            $table->string('disposition', 40)->index();
            $table->date('expires_at')->nullable()->index();
            $table->timestamp('converted_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patronage_ledger');
        Schema::dropIfExists('surplus_allocations');
    }
};

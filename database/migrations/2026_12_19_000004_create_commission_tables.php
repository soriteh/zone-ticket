<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('beneficiary_type', 20);
            $table->string('calculation_type', 20);
            $table->decimal('rate_value', 15, 4);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['beneficiary_type', 'is_active', 'valid_from', 'valid_until'], 'commission_rules_lookup_idx');
        });

        Schema::create('commission_statements', function (Blueprint $table): void {
            $table->id();
            $table->string('statement_no', 50)->unique();
            $table->string('beneficiary_type', 20);
            $table->unsignedBigInteger('beneficiary_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('basis_quantity', 15, 3)->default(0);
            $table->decimal('basis_amount', 15, 2)->default(0);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->char('currency', 3)->default('GNF');
            $table->string('status', 20)->default('calculated');
            $table->foreignId('calculated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['beneficiary_type', 'beneficiary_id', 'period_start', 'period_end'], 'commission_statement_period_unique');
            $table->index(['period_start', 'period_end', 'status']);
        });

        Schema::create('commission_statement_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('statement_id')->constrained('commission_statements')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->decimal('eligible_quantity', 15, 3)->default(0);
            $table->decimal('basis_amount', 15, 2)->default(0);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->timestamps();
            $table->index(['statement_id', 'plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_statement_lines');
        Schema::dropIfExists('commission_statements');
        Schema::dropIfExists('commission_rules');
    }
};

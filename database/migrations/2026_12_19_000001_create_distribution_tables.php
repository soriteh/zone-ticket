<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id(); $table->string('name', 160); $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable(); $table->string('address')->nullable();
            $table->string('status', 20)->default('active'); $table->timestamps();
        });
        Schema::create('receivers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('display_name', 160); $table->timestamps();
        });
        Schema::create('sellers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('receiver_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('seller_code', 40)->unique(); $table->string('phone', 40)->nullable();
            $table->string('status', 20)->default('active'); $table->timestamps();
            $table->index(['receiver_id', 'status']);
        });
        Schema::create('wifi_plans', function (Blueprint $table): void {
            $table->id(); $table->string('code', 50)->unique(); $table->string('name', 120);
            $table->string('duration_label', 80)->nullable(); $table->decimal('sale_price', 15, 2);
            $table->char('currency', 3)->default('GNF'); $table->string('status', 20)->default('active');
            $table->timestamps();
        });
        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id(); $table->string('reference', 60)->unique();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->string('owner_type', 20); $table->unsignedBigInteger('owner_id');
            $table->string('movement_type', 30); $table->integer('quantity');
            $table->string('source_type', 40); $table->unsignedBigInteger('source_id');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['owner_type', 'owner_id', 'plan_id']);
            $table->index(['source_type', 'source_id']);
        });
        Schema::create('supplier_receipts', function (Blueprint $table): void {
            $table->id(); $table->string('receipt_no', 50)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained()->restrictOnDelete();
            $table->dateTime('received_at'); $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable(); $table->foreignId('created_by')->constrained('users');
            $table->foreignId('validated_by')->nullable()->constrained('users');
            $table->dateTime('validated_at')->nullable(); $table->timestamps();
        });
        Schema::create('supplier_receipt_lines', function (Blueprint $table): void {
            $table->id(); $table->foreignId('receipt_id')->constrained('supplier_receipts')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->unsignedInteger('quantity'); $table->decimal('unit_cost', 15, 2)->nullable();
            $table->unique(['receipt_id', 'plan_id']);
        });
        Schema::create('seller_allocations', function (Blueprint $table): void {
            $table->id(); $table->string('allocation_no', 50)->unique();
            $table->foreignId('receiver_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->dateTime('allocated_at'); $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable(); $table->foreignId('created_by')->constrained('users');
            $table->foreignId('validated_by')->nullable()->constrained('users');
            $table->dateTime('validated_at')->nullable(); $table->timestamps();
        });
        Schema::create('seller_allocation_lines', function (Blueprint $table): void {
            $table->id(); $table->foreignId('allocation_id')->constrained('seller_allocations')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->unsignedInteger('quantity'); $table->unique(['allocation_id', 'plan_id']);
        });
        Schema::create('sales_reports', function (Blueprint $table): void {
            $table->id(); $table->string('report_no', 50)->unique();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->dateTime('period_start'); $table->dateTime('period_end');
            $table->dateTime('reported_at'); $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable(); $table->foreignId('created_by')->constrained('users');
            $table->foreignId('validated_by')->nullable()->constrained('users');
            $table->dateTime('validated_at')->nullable(); $table->timestamps();
        });
        Schema::create('sales_report_lines', function (Blueprint $table): void {
            $table->id(); $table->foreignId('report_id')->constrained('sales_reports')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->unsignedInteger('quantity_sold'); $table->decimal('unit_price', 15, 2);
            $table->decimal('gross_amount', 15, 2); $table->index('plan_id');
        });
        Schema::create('seller_remittances', function (Blueprint $table): void {
            $table->id(); $table->string('remittance_no', 50)->unique();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained()->restrictOnDelete();
            $table->dateTime('paid_at'); $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('GNF');
            $table->string('payment_method', 30)->default('cash'); $table->string('reference', 120)->nullable();
            $table->string('status', 20)->default('draft'); $table->text('notes')->nullable();
            $table->foreignId('received_by')->constrained('users'); $table->dateTime('validated_at')->nullable();
            $table->timestamps(); $table->index(['seller_id', 'paid_at', 'status']);
        });
        Schema::create('remittance_allocations', function (Blueprint $table): void {
            $table->id(); $table->foreignId('remittance_id')->constrained('seller_remittances')->cascadeOnDelete();
            $table->foreignId('sales_line_id')->constrained('sales_report_lines')->restrictOnDelete();
            $table->decimal('allocated_amount', 15, 2); $table->timestamps();
            $table->index('sales_line_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remittance_allocations');
        Schema::dropIfExists('seller_remittances');
        Schema::dropIfExists('sales_report_lines');
        Schema::dropIfExists('sales_reports');
        Schema::dropIfExists('seller_allocation_lines');
        Schema::dropIfExists('seller_allocations');
        Schema::dropIfExists('supplier_receipt_lines');
        Schema::dropIfExists('supplier_receipts');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('wifi_plans');
        Schema::dropIfExists('sellers');
        Schema::dropIfExists('receivers');
        Schema::dropIfExists('suppliers');
    }
};

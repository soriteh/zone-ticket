<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_returns', function (Blueprint $table): void {
            $table->id();
            $table->string('return_no', 50)->unique();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained()->restrictOnDelete();
            $table->dateTime('returned_at');
            $table->string('reason', 255);
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('validated_at')->nullable();
            $table->timestamps();
            $table->index(['receiver_id', 'returned_at', 'status']);
        });
        Schema::create('seller_return_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->constrained('seller_returns')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('wifi_plans')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['return_id', 'plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_return_lines');
        Schema::dropIfExists('seller_returns');
    }
};

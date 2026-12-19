<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commission_statements', function (Blueprint $table): void {
            $table->foreignId('closed_by')->nullable()->after('calculated_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('closed_at')->nullable()->after('closed_by');
            $table->foreignId('paid_by')->nullable()->after('closed_at')->constrained('users')->restrictOnDelete();
            $table->dateTime('paid_at')->nullable()->after('paid_by');
        });
    }

    public function down(): void
    {
        Schema::table('commission_statements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn('paid_at');
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn('closed_at');
        });
    }
};

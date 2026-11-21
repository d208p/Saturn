<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One operator per asset
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('operator_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('asset_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');

            $table->string('type');                              // profit_report, financial_statement, audit, legal, other
            $table->string('title');
            $table->string('period')->nullable();                // e.g. "2026-Q3"
            $table->decimal('reported_amount', 14, 2)->nullable(); // profit figure claimed by the operator

            $table->string('file_path');                         // stored on the PRIVATE disk
            $table->string('original_name');

            $table->string('status')->default('pending');        // pending | verified | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_documents');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operator_id');
        });
    }
};

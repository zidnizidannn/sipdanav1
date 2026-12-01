<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpj_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('DRAFT'); // DRAFT, SUBMITTED, REVISION, APPROVED
            $table->decimal('disbursed_amount', 15, 2)->default(0);
            $table->decimal('total_actual', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2)->default(0); // + sisa dana, - dana talangan
            $table->string('return_transfer_proof_path')->nullable();
            $table->text('summary_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_note')->nullable();
            $table->timestamps();
        });

        Schema::create('lpj_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpj_report_id')->constrained('lpj_reports')->cascadeOnDelete();
            $table->string('title', 150); // Misal: Nota Toko ATK Jaya
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->date('receipt_date')->nullable();
            $table->timestamps();
        });

        Schema::create('lpj_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpj_report_id')->constrained('lpj_reports')->cascadeOnDelete();
            $table->foreignId('proposal_item_id')->nullable()->constrained('proposal_items')->nullOnDelete();
            $table->foreignId('lpj_receipt_id')->nullable()->constrained('lpj_receipts')->nullOnDelete();
            $table->string('name');
            $table->string('spec')->nullable();
            $table->string('unit', 50)->default('pcs');
            $table->decimal('planned_qty', 12, 2)->default(0);
            $table->decimal('planned_unit_price', 15, 2)->default(0);
            $table->decimal('actual_qty', 12, 2)->default(0);
            $table->decimal('actual_unit_price', 15, 2)->default(0);
            $table->boolean('is_additional')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpj_items');
        Schema::dropIfExists('lpj_receipts');
        Schema::dropIfExists('lpj_reports');
    }
};
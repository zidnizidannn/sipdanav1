<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lpj_reports', function (Blueprint $table) {
            $table->string('reimbursement_status', 30)->default('NONE')->after('return_transfer_proof_path'); // NONE, PENDING, PAID
            $table->string('reimbursement_proof_path')->nullable()->after('reimbursement_status');
            $table->text('reimbursement_note')->nullable()->after('reimbursement_proof_path');
            $table->foreignId('reimbursed_by')->nullable()->after('reimbursement_note')->constrained('users')->nullOnDelete();
            $table->timestamp('reimbursed_at')->nullable()->after('reimbursed_by');
        });
    }

    public function down(): void
    {
        Schema::table('lpj_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reimbursed_by');
            $table->dropColumn([
                'reimbursement_status',
                'reimbursement_proof_path',
                'reimbursement_note',
                'reimbursed_at',
            ]);
        });
    }
};
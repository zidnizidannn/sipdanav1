<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            if (!Schema::hasColumn('proposals', 'rejection_note')) {
                $table->text('rejection_note')->nullable()->after('status');
            }
            if (!Schema::hasColumn('proposals', 'rejected_by')) {
                $table->foreignId('rejected_by')->nullable()->after('rejection_note')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('proposals', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            if (Schema::hasColumn('proposals', 'rejected_by')) {
                $table->dropConstrainedForeignId('rejected_by');
            }
            $cols = array_filter(
                ['rejection_note', 'rejected_at'],
                fn ($col) => Schema::hasColumn('proposals', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
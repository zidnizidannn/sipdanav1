<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'wa_phone')) {
                $table->string('wa_phone', 25)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'fixed_disbursement_account')) {
                $table->string('fixed_disbursement_account')->nullable()->after('yayasan_mode');
            }
            if (!Schema::hasColumn('users', 'lock_disbursement_account')) {
                $table->boolean('lock_disbursement_account')->default(false)->after('fixed_disbursement_account');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['fixed_disbursement_account', 'lock_disbursement_account'],
                fn ($col) => Schema::hasColumn('users', $col)
            );

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
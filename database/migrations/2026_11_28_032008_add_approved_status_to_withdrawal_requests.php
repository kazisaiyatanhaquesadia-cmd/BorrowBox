<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("
            ALTER TABLE withdrawal_requests
            MODIFY status ENUM('pending', 'approved', 'paid', 'rejected')
            NOT NULL DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::table('withdrawal_requests')
            ->where('status', 'approved')
            ->update(['status' => 'pending']);

        DB::statement("
            ALTER TABLE withdrawal_requests
            MODIFY status ENUM('pending', 'paid', 'rejected')
            NOT NULL DEFAULT 'pending'
        ");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Null until the Signup verifies its email; then pending, approved, rejected or deactivated.
            $table->string('status')->nullable()->after('password')->index();
            $table->boolean('is_platform_admin')->default(false)->after('status');
        });

        // Accounts left over from the removed admin panel wait for a Platform Admin like any Signup.
        DB::table('users')->whereNotNull('email_verified_at')->update(['status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'is_platform_admin']);
        });
    }
};

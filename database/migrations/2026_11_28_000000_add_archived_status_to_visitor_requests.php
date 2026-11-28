<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an 'archived' status: requests kept for reference that the
 * visitor:request-processor must never email (it only picks up
 * 'active' and 'progress').
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitor_requests', function (Blueprint $table) {
            $table->enum('status', ['active', 'progress', 'resolved', 'archived'])
                ->default('active')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('visitor_requests', function (Blueprint $table) {
            $table->enum('status', ['active', 'progress', 'resolved'])
                ->default('active')
                ->change();
        });
    }
};

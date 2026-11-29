<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Page views of the public site, one counter row per day. No visitor data.
        Schema::create('page_views', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('views')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};

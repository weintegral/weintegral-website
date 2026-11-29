<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Workbook entries: one Consultant's work for one Vendor over a period. Money in cents; the Margin rate is a percentage snapshotted when the entry is added.
        Schema::create('workbook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained('users');
            $table->foreignId('vendor_id')->constrained();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedBigInteger('vendor_amount_cents');
            $table->decimal('margin_rate', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workbook_entries');
    }
};

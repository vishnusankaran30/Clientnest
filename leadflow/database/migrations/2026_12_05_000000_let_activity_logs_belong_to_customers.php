<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An activity entry now belongs to a lead, a customer, or both (the conversion). */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->change();
            $table->foreignId('customer_id')->nullable()->after('lead_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // lead_id stays nullable: customer-only rows may exist by then.
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};

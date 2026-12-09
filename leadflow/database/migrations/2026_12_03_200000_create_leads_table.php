<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('phone_normalized', 20)->nullable(); // digits only, for duplicate checks
            $table->string('source', 20)->default('manual');
            $table->string('status', 20)->default('new');
            $table->decimal('value', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes(); // "delete" only sets deleted_at

            // Every query filters by company first, so company_id leads each index.
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'assigned_to']);
            $table->index(['company_id', 'email']);
            $table->index(['company_id', 'phone_normalized']);
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique(); // SHA-256 of the emailed token
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['company_id', 'email']); // one open invitation per person
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};

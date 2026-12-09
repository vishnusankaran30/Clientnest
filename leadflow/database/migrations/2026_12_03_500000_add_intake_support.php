<?php

use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Public identifier used in the quote form URL and webhook header.
            $table->string('public_key', 32)->nullable()->unique()->after('name');
            $table->text('webhook_secret')->nullable()->after('public_key'); // encrypted
        });

        // Give existing companies a key.
        Company::query()->whereNull('public_key')->eachById(function (Company $company) {
            $company->public_key = Str::lower(Str::random(24));
            $company->save();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key', 100);
            $table->string('payload_hash', 64);
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            // The database itself guarantees a key is processed once.
            $table->unique(['company_id', 'idempotency_key']);
        });

        Schema::create('lead_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('status', 20)->default('preview');
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_imports');
        Schema::dropIfExists('webhook_events');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['public_key', 'webhook_secret']);
        });
    }
};

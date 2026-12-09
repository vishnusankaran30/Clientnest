<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('callable'); // lead or customer
            $table->string('phone', 20)->nullable();
            $table->string('channel', 20);
            $table->string('direction', 20)->default('outgoing');
            $table->string('outcome', 20)->nullable(); // WhatsApp and video have none
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('started_at');
            $table->timestamps();

            $table->index(['company_id', 'started_at']);
            $table->index(['company_id', 'user_id', 'started_at']);
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('body');
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('meetable');
            $table->string('title');
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('meeting_link')->unique();
            $table->string('status', 20)->default('scheduled');
            $table->timestamp('reminded_at')->nullable(); // so a reminder is sent once
            $table->timestamps();

            $table->index(['company_id', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('call_logs');
    }
};

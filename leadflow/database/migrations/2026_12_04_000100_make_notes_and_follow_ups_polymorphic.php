<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * notes.lead_id becomes notable_type + notable_id (same for follow_ups), so both
 * leads and customers can have them. Order matters: add, copy, check, then drop.
 */
return new class () extends Migration {
    public function up(): void
    {
        $this->toMorph('notes', 'notable', ['lead_id', 'created_at']);
        $this->toMorph('follow_ups', 'followable');
    }

    public function down(): void
    {
        // Refuse rather than silently delete notes that belong to customers.
        foreach (['notes' => 'notable', 'follow_ups' => 'followable'] as $table => $morph) {
            if (DB::table($table)->where("{$morph}_type", '!=', 'lead')->exists()) {
                throw new RuntimeException("Cannot roll back: {$table} has rows that do not belong to a lead.");
            }
        }

        $this->toLeadId('notes', 'notable', ['lead_id', 'created_at']);
        $this->toLeadId('follow_ups', 'followable');
    }

    /**
     * @param  list<string>|null  $oldIndex  an index on lead_id that must be dropped first
     */
    private function toMorph(string $name, string $morph, ?array $oldIndex = null): void
    {
        Schema::table($name, function (Blueprint $table) use ($morph) {
            $table->string("{$morph}_type", 20)->nullable()->after('company_id');
            $table->unsignedBigInteger("{$morph}_id")->nullable()->after("{$morph}_type");
        });

        // "lead" is the short name from the morph map in AppServiceProvider.
        DB::table($name)->update(["{$morph}_type" => 'lead', "{$morph}_id" => DB::raw('lead_id')]);

        if (DB::table($name)->whereNull("{$morph}_id")->exists()) {
            throw new RuntimeException("Copying {$name}.lead_id failed; nothing was dropped.");
        }

        Schema::table($name, function (Blueprint $table) use ($morph, $oldIndex) {
            $table->string("{$morph}_type", 20)->nullable(false)->change();
            $table->unsignedBigInteger("{$morph}_id")->nullable(false)->change();
            $table->index(["{$morph}_type", "{$morph}_id", 'created_at']);
            $table->dropForeign(['lead_id']);

            if ($oldIndex !== null) {
                $table->dropIndex($oldIndex);
            }
        });

        Schema::table($name, fn (Blueprint $table) => $table->dropColumn('lead_id'));
    }

    /**
     * @param  list<string>|null  $oldIndex
     */
    private function toLeadId(string $name, string $morph, ?array $oldIndex = null): void
    {
        Schema::table($name, function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->after('company_id');
        });

        DB::table($name)->update(['lead_id' => DB::raw("{$morph}_id")]);

        Schema::table($name, function (Blueprint $table) use ($morph, $oldIndex) {
            $table->unsignedBigInteger('lead_id')->nullable(false)->change();
            $table->foreign('lead_id')->references('id')->on('leads')->cascadeOnDelete();

            if ($oldIndex !== null) {
                $table->index($oldIndex);
            }

            $table->dropIndex(["{$morph}_type", "{$morph}_id", 'created_at']);
        });

        Schema::table($name, fn (Blueprint $table) => $table->dropColumn(["{$morph}_type", "{$morph}_id"]));
    }
};

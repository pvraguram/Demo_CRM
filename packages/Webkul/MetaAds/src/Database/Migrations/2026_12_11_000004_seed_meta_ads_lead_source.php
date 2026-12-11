<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure the "Meta Ads" lead source exists for reporting.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lead_sources')) {
            return;
        }

        $exists = DB::table('lead_sources')
            ->whereRaw('LOWER(name) = ?', ['meta ads'])
            ->exists();

        if (! $exists) {
            DB::table('lead_sources')->insert([
                'name' => 'Meta Ads',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep lead source intact if leads reference it.
    }
};

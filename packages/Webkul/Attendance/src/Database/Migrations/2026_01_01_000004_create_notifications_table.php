<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skips creating the table if your Krayin installation already has one
     * (Laravel's default `notifications` table is global, not per-module —
     * if `php artisan krayin-crm:install` already created it, this does nothing).
     */
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Intentionally left blank — this table is shared across the whole
        // app, so the Attendance module should not drop it on rollback.
    }
};

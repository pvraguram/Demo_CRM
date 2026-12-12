<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('notifications', 'notifiable_type')) {
            Schema::rename('notifications', 'legacy_attendance_notifications');
        }
    }

    public function down(): void
    {
        // Keep legacy notifications available for recovery after rolling back the CRM schema.
    }
};

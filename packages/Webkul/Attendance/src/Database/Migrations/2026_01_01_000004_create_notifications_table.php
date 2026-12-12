<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Krayin creates the notifications table. A later migration preserves rows
    // from installations that previously ran the Attendance schema.
    public function up(): void {}

    public function down(): void {}
};

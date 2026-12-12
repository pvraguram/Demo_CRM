<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('name', 120)->nullable();
            $table->string('timezone', 64)->nullable();
        });

        DB::table('company_profiles')->insert(['id' => 1]);

        Schema::create('business_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('title', 160);
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('stage', 24)->default('new');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_leads');
        Schema::dropIfExists('company_profiles');
    }
};

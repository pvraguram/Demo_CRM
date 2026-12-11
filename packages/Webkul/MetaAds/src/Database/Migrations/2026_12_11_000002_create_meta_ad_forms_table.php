<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('meta_ad_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_ad_account_id')->constrained('meta_ad_accounts')->cascadeOnDelete();
            $table->string('meta_form_id')->unique();
            $table->string('name');
            $table->string('status')->default('ACTIVE');
            $table->json('questions')->nullable();
            $table->json('field_mapping')->nullable();
            $table->unsignedInteger('lead_pipeline_id')->nullable();
            $table->unsignedInteger('lead_pipeline_stage_id')->nullable();
            $table->unsignedInteger('lead_type_id')->nullable();
            $table->unsignedInteger('routing_group_id')->nullable();
            $table->json('eligible_user_ids')->nullable();
            $table->unsignedInteger('last_assigned_user_id')->nullable();
            $table->time('assignment_start_time')->default('09:30:00');
            $table->time('assignment_end_time')->default('19:00:00');
            $table->timestamp('last_synced_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('lead_pipeline_id')->references('id')->on('lead_pipelines')->nullOnDelete();
            $table->foreign('lead_pipeline_stage_id')->references('id')->on('lead_pipeline_stages')->nullOnDelete();
            $table->foreign('lead_type_id')->references('id')->on('lead_types')->nullOnDelete();
            $table->foreign('routing_group_id')->references('id')->on('groups')->nullOnDelete();
            $table->foreign('last_assigned_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meta_ad_forms');
    }
};

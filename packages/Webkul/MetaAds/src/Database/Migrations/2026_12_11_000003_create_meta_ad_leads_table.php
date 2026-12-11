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
        Schema::create('meta_ad_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_ad_account_id')->nullable()->constrained('meta_ad_accounts')->nullOnDelete();
            $table->foreignId('meta_ad_form_id')->nullable()->constrained('meta_ad_forms')->nullOnDelete();
            $table->string('meta_leadgen_id')->unique();
            $table->string('meta_form_raw_id')->nullable();
            $table->string('meta_ad_id')->nullable();
            $table->string('meta_adset_id')->nullable();
            $table->string('meta_campaign_id')->nullable();
            $table->unsignedInteger('lead_id')->nullable();
            $table->unsignedInteger('person_id')->nullable();
            $table->unsignedInteger('assigned_user_id')->nullable();
            $table->json('raw_payload')->nullable();
            $table->enum('status', ['pending', 'synced', 'failed'])->default('pending');
            $table->enum('assignment_status', ['pending', 'assigned', 'queued'])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('meta_created_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'assignment_status', 'queued_at'], 'meta_ad_leads_queue_idx');

            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
            $table->foreign('person_id')->references('id')->on('persons')->nullOnDelete();
            $table->foreign('assigned_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meta_ad_leads');
    }
};

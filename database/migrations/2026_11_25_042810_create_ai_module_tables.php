<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // যেসব নিউজপোর্টাল থেকে খবর নেওয়া হবে
        Schema::create('ai_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('feed_url', 500);
            $table->boolean('active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('baseline_done_at')->nullable();
            $table->string('last_error', 400)->nullable();
            $table->timestamps();
        });

        // যে নিউজপোর্টালে নতুন খবর পোস্ট হবে
        Schema::create('ai_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);                 // wordpress বা webhook
            $table->string('url', 500);
            $table->string('username', 100)->nullable();
            $table->text('secret')->nullable();         // এনক্রিপ্ট করে রাখা হয়
            $table->boolean('active')->default(true);
            $table->string('last_error', 400)->nullable();
            $table->timestamps();
        });

        // সোর্স থেকে আসা খবর, আর AI-র নতুন করে লেখা রূপ
        Schema::create('ai_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_source_id')->constrained('ai_sources')->cascadeOnDelete();
            $table->char('guid_hash', 64);
            $table->string('source_title', 500);
            $table->text('source_link');
            $table->text('source_excerpt')->nullable();
            $table->string('source_category', 100)->nullable();
            $table->string('headline', 500)->nullable();
            $table->text('summary')->nullable();
            $table->text('image_prompt')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 400)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['ai_source_id', 'guid_hash']);
            $table->index(['site_id', 'status']);
        });

        // কোন খবর কোন গন্তব্যে গেল
        Schema::create('ai_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_item_id')->constrained('ai_items')->cascadeOnDelete();
            $table->foreignId('ai_destination_id')->constrained('ai_destinations')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('remote_id', 100)->nullable();
            $table->text('remote_url')->nullable();
            $table->string('error', 400)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['ai_item_id', 'ai_destination_id']);
        });

        // সাইটের AI-সেটিংস
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('ai_auto_publish')->default(false);
            $table->unsignedSmallInteger('ai_daily_limit')->default(20);
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['ai_auto_publish', 'ai_daily_limit']);
        });
        Schema::dropIfExists('ai_posts');
        Schema::dropIfExists('ai_items');
        Schema::dropIfExists('ai_destinations');
        Schema::dropIfExists('ai_sources');
    }
};

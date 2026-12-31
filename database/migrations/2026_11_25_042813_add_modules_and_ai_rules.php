<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // কোন সিস্টেম এই সাইটের গ্রাহক কিনেছেন (অপারেটর কনসোল থেকে বদলানো যায়)
            $table->boolean('has_cards')->default(true);   // সিস্টেম ১: সোশ্যাল কার্ড অটোমেশন
            $table->boolean('has_ai')->default(true);      // সিস্টেম ২: AI নিউজ

            // সহিংস শব্দ ঢাকার সেটিংস (AI নিউজের জন্য)
            $table->boolean('ai_mask_violence')->default(true);
            $table->string('ai_mask_char', 1)->default('*');
            $table->text('ai_mask_words')->nullable();     // খালি থাকলে ডিফল্ট তালিকা
        });

        Schema::table('ai_sources', function (Blueprint $table) {
            $table->text('categories')->nullable();        // বাছাই করা ক্যাটেগরি (খালি = সব)
        });
    }

    public function down(): void
    {
        Schema::table('ai_sources', function (Blueprint $table) {
            $table->dropColumn('categories');
        });
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['has_cards', 'has_ai', 'ai_mask_violence', 'ai_mask_char', 'ai_mask_words']);
        });
    }
};

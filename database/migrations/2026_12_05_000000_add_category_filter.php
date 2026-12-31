<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->text('allowed_categories')->nullable();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->json('categories')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('allowed_categories');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('categories');
        });
    }
};

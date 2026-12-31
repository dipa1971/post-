<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'deletion_requested_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('deletion_requested_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'deletion_requested_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('deletion_requested_at');
            });
        }
    }
};

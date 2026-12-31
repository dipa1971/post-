<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            if (!Schema::hasColumn('sites', 'licence_ends_at')) {
                $table->timestamp('licence_ends_at')->nullable();
            }
            if (!Schema::hasColumn('sites', 'reminded_3d_at')) {
                $table->timestamp('reminded_3d_at')->nullable();
            }
            if (!Schema::hasColumn('sites', 'reminded_1d_at')) {
                $table->timestamp('reminded_1d_at')->nullable();
            }
        });

        if (!Schema::hasTable('licenses')) {
            Schema::create('licenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('site_id')->constrained()->cascadeOnDelete();
                $table->string('license_key', 30)->unique();
                $table->unsignedSmallInteger('days');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->string('payment_note', 300)->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('action', 60);
                $table->unsignedBigInteger('site_id')->nullable();
                $table->string('detail', 500)->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('licenses');

        Schema::table('sites', function (Blueprint $table) {
            foreach (['licence_ends_at', 'reminded_3d_at', 'reminded_1d_at'] as $col) {
                if (Schema::hasColumn('sites', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

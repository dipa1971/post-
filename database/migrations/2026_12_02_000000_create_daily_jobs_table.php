<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                  // morning, weather, prayer, top10
            $table->boolean('enabled')->default(false);
            $table->string('run_time', 5);               // 06:30 (ঢাকার সময়)
            $table->date('last_run_date')->nullable();   // আজ আর একবারও যেন না চলে
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 20)->nullable();
            $table->string('last_message', 400)->nullable();
            $table->string('progress', 60)->nullable();  // আজ কোথায় কোথায় চলে গেছে (দ্বিতীয়বার পোস্ট ঠেকাতে)
            $table->timestamps();

            $table->unique(['site_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_jobs');
    }
};

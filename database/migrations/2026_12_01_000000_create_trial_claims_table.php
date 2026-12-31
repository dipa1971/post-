<?php

use App\Support\TrialGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trial_claims', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);          // email বা domain
            $table->string('key_hash', 64);      // sha256, আসল ইমেইল/ডোমেইন রাখা হয় না
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->unique(['type', 'key_hash']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email_normalized')->nullable()->unique()->after('email');
        });

        $now = now();

        // আগের ইউজারদের জন্য normalized ইমেইল পূরণ
        $seen = [];
        foreach (DB::table('users')->select('id', 'email')->get() as $u) {
            $n = TrialGuard::normalizeEmail($u->email);
            if (isset($seen[$n])) {
                continue; // একই ইনবক্সের দ্বিতীয় অ্যাকাউন্ট: ফাঁকা থাকবে
            }
            $seen[$n] = true;
            DB::table('users')->where('id', $u->id)->update(['email_normalized' => $n]);
        }

        // আগের ইউজারদের verified ধরে নেওয়া (নইলে অ্যাডমিনও আটকে যাবে)
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => $now]);

        // যেসব সাইট আগে থেকেই আছে, তাদের ট্রায়াল "নেওয়া হয়ে গেছে" হিসেবে রেকর্ড
        $rows = DB::table('sites')
            ->join('users', 'users.id', '=', 'sites.user_id')
            ->select('sites.url', 'sites.trial_ends_at', 'users.id as uid', 'users.email')
            ->get();

        foreach ($rows as $r) {
            foreach ([
                ['email', TrialGuard::normalizeEmail($r->email)],
                ['domain', TrialGuard::normalizeHost($r->url)],
            ] as [$type, $value]) {
                DB::table('trial_claims')->insertOrIgnore([
                    'type' => $type,
                    'key_hash' => hash('sha256', $value),
                    'user_id' => $r->uid,
                    'trial_ends_at' => $r->trial_ends_at,
                    'claimed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_claims');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_normalized']);
            $table->dropColumn('email_normalized');
        });
    }
};

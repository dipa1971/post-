<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AccountPurger
{
    // অ্যাকাউন্ট মোছার অনুরোধের পর কত দিন অপেক্ষা করে স্থায়ীভাবে মোছা হবে
    public const GRACE_DAYS = 7;

    /**
     * ইউজারের সব ফাইল ও ডাটা স্থায়ীভাবে মোছে। ফেরানো যায় না।
     */
    public static function purge(User $user, ?string $ip = null): void
    {
        $disk = Storage::disk('public');

        foreach ($user->sites()->get() as $site) {
            foreach (array_filter([$site->logo_path, $site->icon_path]) as $file) {
                $disk->delete($file);
            }
            foreach ($site->articles()->whereNotNull('image_path')->pluck('image_path') as $file) {
                $disk->delete($file);
            }
            $disk->deleteDirectory('cards/' . $site->id);
            $disk->deleteDirectory('daily/' . $site->id);
        }

        AuditLog::create([
            'user_id' => null, 'action' => 'account_deleted',
            'detail' => 'user #' . $user->id, 'ip' => $ip,
        ]);

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $user->delete();   // সাইট, কানেকশন, কার্ড, পোস্ট, লগ সব cascade-এ মুছে যায়
    }
}

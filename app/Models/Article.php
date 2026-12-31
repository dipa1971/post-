<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Article extends Model
{
    protected $fillable = [
        'site_id', 'guid_hash', 'title', 'link', 'excerpt', 'category','categories',
        'image_url', 'image_path', 'published_at', 'status', 'skip_reason',

    ];

    protected $casts = ['published_at' => 'datetime', 'categories' => 'array'];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function card()
    {
        return $this->hasOne(Card::class);
    }

    // GUID বা লিংক থেকে ৬৪ অক্ষরের ছাপ
    public static function hashFor(string $guid): string
    {
        return hash('sha256', $guid);
    }

    // ফিড থেকে পাওয়া একটা খবরকে ডাটাবেসের কলামে সাজানো
    public static function attributesFromItem(array $item, string $status): array
    {
        return [
            'title' => mb_substr($item['title'], 0, 500),
            'link' => $item['link'],
            'excerpt' => $item['excerpt'],
            'category' => $item['category'],
            'categories' => $item['categories'] ?? ($item['category'] ? [$item['category']] : []),
            'image_url' => $item['image'],
            'published_at' => $item['published_at'],
            'status' => $status,
        ];
    }

        public function statusLabel(): string
    {
        return [
            'baseline' => __('Old'),
            'archived' => __('Old'),
            'pending' => __('Pending'),
            'carded' => __('Card created'),
            'skipped' => __('Skipped'),
            'failed' => __('Failed'),
        ][$this->status] ?? $this->status;
    }

    // বাদ পড়ার কারণ: জবগুলো বাংলায় সংরক্ষণ করে, তাই দেখানোর সময় অনুবাদ
    public function displaySkipReason(): ?string
    {
        $map = [
            'ছবি নেই' => __('No image'),
            'একসাথে অনেক খবর এসেছে' => __('Too many articles arrived at once'),
            'ক্যাটাগরি মেলেনি' => __('Category not selected'),
        ];

        return $map[$this->skip_reason] ?? $this->skip_reason;
    }

    public function statusClass(): string
    {
        return [
            'baseline' => '',
            'pending' => 'warn',
            'carded' => 'ok',
            'skipped' => 'warn',
            'failed' => 'bad',
        ][$this->status] ?? '';
    }

    /* ================= পুরনো কার্ড স্বয়ংক্রিয় মোছা ================= */

    // archived খবরের ছোট ছাপ কত দিন রাখা হবে, যাতে একই খবর ফিডে আবার এলে দ্বিতীয়বার পোস্ট না হয়
    public const KEEP_FINGERPRINT_DAYS = 365;

    /**
     * পুরনো ও ভাঙা (ছবির ফাইল নেই) কার্ড পরিষ্কার করে।
     * কার্ডের ছবি, মূল ছবি, কার্ড আর পোস্টের রেকর্ড মোছে; খবরের সারি "archived" হয়ে ছোট ছাপ হিসেবে থাকে।
     * "pending" (এখন তৈরি হচ্ছে) খবরে হাত দেয় না। $dryRun হলে কিছুই মোছে না, শুধু গুনে দেখায়।
     * $all হলে দিনের হিসাব বাদ দিয়ে আজকেরসহ সব কার্ড মোছে।
     */
    public static function cleanupOld(int $days, bool $dryRun = false, bool $all = false): array
    {
        $disk = Storage::disk('public');
        $cutoff = now()->subDays($days);
        $result = ['old' => 0, 'broken' => 0, 'files' => 0, 'purged' => 0];

        static::query()
            ->with('card')
            ->whereNotIn('status', ['pending', 'archived'])
            ->orderBy('id')
            ->chunkById(200, function ($articles) use ($disk, $cutoff, $days, $dryRun, $all, &$result) {
                foreach ($articles as $a) {
                    $isOld = $all || ($days > 0 && $a->created_at && $a->created_at->lt($cutoff));
                    $isBroken = $a->card && !$disk->exists($a->card->path);

                    if (!$isOld && !$isBroken) {
                        continue;
                    }

                    $result[$isOld ? 'old' : 'broken']++;

                    foreach (array_filter([$a->card?->path, $a->image_path]) as $path) {
                        if ($disk->exists($path)) {
                            $result['files']++;
                            if (!$dryRun) {
                                $disk->delete($path);
                            }
                        }
                    }

                    if (!$dryRun) {
                        $a->card?->delete();   // এর পোস্টের রেকর্ডও cascade-এ মুছে যায়
                        $a->update([
                            'status' => 'archived', 'excerpt' => null,
                            'image_path' => null, 'image_url' => null, 'skip_reason' => null,
                        ]);
                    }
                }
            });

        // অনেক পুরনো ছাপ একেবারে মোছা (এগুলো আর কোনো ফিডে আসে না)
        $purge = static::where('status', 'archived')
            ->where('created_at', '<', now()->subDays(self::KEEP_FINGERPRINT_DAYS));
        $result['purged'] = $dryRun ? $purge->count() : $purge->delete();

        return $result;
    }
}

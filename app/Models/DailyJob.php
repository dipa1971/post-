<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyJob extends Model
{
    public const TYPES = ['morning', 'weather', 'prayer', 'top10'];

    public const DEFAULT_TIMES = [
        'morning' => '06:30', 'weather' => '07:00', 'prayer' => '05:00', 'top10' => '21:00',
    ];

    protected $fillable = [
        'site_id', 'type', 'enabled', 'run_time', 'last_run_date',
        'last_run_at', 'last_status', 'last_message', 'progress',
    ];

    protected $casts = ['enabled' => 'boolean', 'last_run_at' => 'datetime'];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function label(): string
    {
        return [
            'morning' => __('Good morning card'),
            'weather' => __('Weather card'),
            'prayer' => __('Prayer times'),
            'top10' => __('Nightly top ten'),
        ][$this->type] ?? $this->type;
    }

    // অ্যাক্টিভিটি লগে সবসময় বাংলা নাম
    public function bnLabel(): string
    {
        return [
            'morning' => 'শুভ সকাল কার্ড', 'weather' => 'আবহাওয়া কার্ড',
            'prayer' => 'নামাজের সময়সূচি', 'top10' => 'রাতের শীর্ষ ১০ খবর',
        ][$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return [
            'ok' => __('Done'), 'failed' => __('Failed'), 'skipped' => __('Skipped'),
            'queued' => __('Queued'), 'retrying' => __('Will retry'),
        ][$this->last_status] ?? __('Not run yet');
    }

    public function statusClass(): string
    {
        return ['ok' => 'ok', 'failed' => 'bad', 'skipped' => 'warn', 'retrying' => 'warn', 'queued' => 'info'][$this->last_status] ?? '';
    }
}

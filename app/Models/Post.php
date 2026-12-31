<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'site_id', 'card_id', 'destination', 'status', 'attempts',
        'remote_id', 'comment_id', 'error', 'sent_at',
    ];

    protected $casts = ['sent_at' => 'datetime'];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function card()
    {
        return $this->belongsTo(Card::class);
    }

    // ব্যর্থতার কারণ: Bangla-তে সংরক্ষিত, ইংরেজি মোডে অনুবাদ করে দেখাই
    public function displayError(): ?string
    {
        return $this->error ? ActivityLog::localize($this->error) : null;
    }

    public function destinationLabel(): string
    {
        return ['facebook' => 'ফেসবুক', 'telegram' => 'টেলিগ্রাম'][$this->destination] ?? $this->destination;
    }
     public function destinationName(): string
    {
        return [
            'facebook' => __('Facebook'),
            'telegram' => __('Telegram'),
        ][$this->destination] ?? $this->destination;
    }


    public function statusLabel(): string
    {
        return [
            'pending' => __('Pending'),
            'sending' => __('Sending'),
            'retrying' => __('Will retry'),
            'sent' => __('Sent'),
            'failed' => __('Failed'),
        ][$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return [
            'pending' => 'info',
            'sending' => 'info',
            'retrying' => 'warn',
            'sent' => 'ok',
            'failed' => 'bad',
        ][$this->status] ?? '';
    }
}

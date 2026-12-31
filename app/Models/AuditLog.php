<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action', 'site_id', 'detail', 'ip'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return [
            'site_suspended' => __('Site suspended'),
            'site_activated' => __('Site activated'),
            'module_toggled' => __('Module switched'),
            'licence_issued' => __('Licence issued'),
            'job_retried' => __('Failed job retried'),
            'job_deleted' => __('Failed job deleted'),
            'account_deleted' => __('Account deleted'),
        ][$this->action] ?? $this->action;
    }
}

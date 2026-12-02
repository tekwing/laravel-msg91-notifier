<?php

namespace Tekwing\Msg91Notifier\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationTemplate extends Model
{
    protected $table = 'msg91_notification_templates';

    protected $fillable = [
        'event_key',
        'channel',
        'name',
        'msg91_template_id',
        'subject',
        'variable_mapping',
        'is_enabled',
    ];

    protected $casts = [
        'variable_mapping' => 'array',
        'is_enabled' => 'boolean',
    ];

    public function channelConfig(): BelongsTo
    {
        return $this->belongsTo(Msg91Channel::class, 'channel', 'channel');
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }
}
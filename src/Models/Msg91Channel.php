<?php

namespace Tekwing\Msg91Notifier\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Msg91Channel extends Model
{
    protected $table = 'msg91_channels';

    protected $fillable = [
        'channel',
        'label',
        'settings',
        'is_enabled',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_enabled' => 'boolean',
    ];

    public function templates(): HasMany
    {
        return $this->hasMany(NotificationTemplate::class, 'channel', 'channel');
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function isReady(): bool
    {
        if (! $this->is_enabled || empty(config('msg91-notifier.auth_key'))) {
            return false;
        }

        return match ($this->channel) {
            'sms' => ! empty($this->settings['sender_id']),
            'whatsapp' => ! empty($this->settings['integrated_number']),
            'email' => ! empty($this->settings['from_email']),
            default => false,
        };
    }
}
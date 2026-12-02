<?php

namespace Tekwing\Msg91Notifier\Models;

use Illuminate\Database\Eloquent\Model;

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
}
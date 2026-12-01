<?php

namespace YourVendor\Msg91Notifier\Models;

use Illuminate\Database\Eloquent\Model;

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
}
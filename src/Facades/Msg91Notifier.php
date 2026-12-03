<?php

namespace Tekwing\Msg91Notifier\Facades;

use Illuminate\Support\Facades\Facade;
use Tekwing\Msg91Notifier\Models\NotificationTemplate;
use Tekwing\Msg91Notifier\Services\Msg91Client;

/**
 * @method static array triggerSms(string $eventKey, string|array $mobiles, array $data = [])
 * @method static array triggerWhatsApp(string $eventKey, string|array $recipients, array $data = [])
 * @method static array triggerEmail(string $eventKey, string $toEmail, string $toName = '', array $data = [])
 * @method static array trigger(string $eventKey, array $recipient, array $data = [])
 * @method static array sendTest(NotificationTemplate $template, array $recipient, array $sampleData = [], array $overrideSettings = [])
 * @method static Msg91Client client()
 *
 * @see \Tekwing\Msg91Notifier\Services\NotificationDispatcher
 */
class Msg91Notifier extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'msg91-notifier';
    }
}
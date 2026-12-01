<?php

namespace YourVendor\Msg91Notifier\Facades;

use Illuminate\Support\Facades\Facade;

class Msg91Notifier extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'msg91-notifier';
    }
}
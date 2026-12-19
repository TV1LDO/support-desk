<?php

namespace App\Enums;

enum Channel: string
{
    case Web = 'web';
    case Email = 'email';
    case Telegram = 'telegram';
    case Api = 'api';
}

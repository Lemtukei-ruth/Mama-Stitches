<?php

namespace App\Enums;

enum OrderSource: string
{
    case Website = 'website';
    case Direct = 'direct';
    case Popup = 'popup';
    case WhatsApp = 'whatsapp';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Direct => 'Direct Sale',
            self::Popup => 'Pop-Up / Market',
            self::WhatsApp => 'WhatsApp',
            self::Other => 'Other',
        };
    }
}

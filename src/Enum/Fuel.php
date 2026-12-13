<?php

namespace App\Enum;

enum Fuel: string
{
    case Essence = 'essence';
    case Diesel = 'diesel';
    case Hybride = 'hybride';
    case HybrideRechargeable = 'hybride_rechargeable';
    case Electrique = 'electrique';
    case Gpl = 'gpl';

    public function label(): string
    {
        return match ($this) {
            self::Essence => 'Essence',
            self::Diesel => 'Diesel',
            self::Hybride => 'Hybride',
            self::HybrideRechargeable => 'Hybride rechargeable',
            self::Electrique => 'Électrique',
            self::Gpl => 'GPL',
        };
    }
}

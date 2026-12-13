<?php

namespace App\Enum;

enum Transmission: string
{
    case Manuelle = 'manuelle';
    case Automatique = 'automatique';

    public function label(): string
    {
        return match ($this) {
            self::Manuelle => 'Manuelle',
            self::Automatique => 'Automatique',
        };
    }
}

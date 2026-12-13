<?php

namespace App\Enum;

enum CarSort: string
{
    case Recent = 'recent';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case KilometersAsc = 'km_asc';
    case KilometersDesc = 'km_desc';
    case Oldest = 'oldest';

    public function label(): string
    {
        return match ($this) {
            self::Recent => 'Plus récentes',
            self::Oldest => 'Plus anciennes',
            self::PriceAsc => 'Prix croissant',
            self::PriceDesc => 'Prix décroissant',
            self::KilometersAsc => 'Kilométrage croissant',
            self::KilometersDesc => 'Kilométrage décroissant',
        };
    }

    /** @return array{string, 'ASC'|'DESC'} Car property and direction */
    public function orderBy(): array
    {
        return match ($this) {
            self::Recent => ['registrationDate', 'DESC'],
            self::Oldest => ['registrationDate', 'ASC'],
            self::PriceAsc => ['price', 'ASC'],
            self::PriceDesc => ['price', 'DESC'],
            self::KilometersAsc => ['kilometers', 'ASC'],
            self::KilometersDesc => ['kilometers', 'DESC'],
        };
    }
}

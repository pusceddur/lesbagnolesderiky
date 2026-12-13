<?php

namespace App\Model;

use App\Enum\CarSort;
use App\Enum\Fuel;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Search criteria of the showroom, filled by CarFilterType from the query string.
 */
#[Assert\Expression(
    'this.priceMin === null or this.priceMax === null or this.priceMin <= this.priceMax',
    message: 'Le prix minimum doit être inférieur au prix maximum.',
)]
class CarFilter
{
    public ?string $brand = null;

    public ?Fuel $fuel = null;

    #[Assert\PositiveOrZero]
    public ?int $kilometersMax = null;

    #[Assert\PositiveOrZero]
    public ?int $priceMin = null;

    #[Assert\PositiveOrZero]
    public ?int $priceMax = null;

    public CarSort $sort = CarSort::Recent;
}

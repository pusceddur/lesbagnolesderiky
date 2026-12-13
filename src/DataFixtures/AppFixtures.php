<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    private const CAR_COUNT = 50;

    public function __construct(
        private readonly CarGenerator $carGenerator,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        for ($i = 0; $i < self::CAR_COUNT; ++$i) {
            // CarImage entities are persisted through cascade on Car::$images
            $manager->persist($this->carGenerator->generate());
        }

        $manager->flush();
    }
}

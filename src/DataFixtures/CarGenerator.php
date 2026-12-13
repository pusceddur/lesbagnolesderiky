<?php

namespace App\DataFixtures;

use App\DataFixtures\Data\CarCatalog;
use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds realistic, internally consistent used cars from CarCatalog.
 * Image paths are relative to public/uploads/cars/ (see templates/car/index.html.twig).
 */
final class CarGenerator
{
    private const PLACEHOLDER = 'placeholder.svg';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/cars')]
        private readonly string $imagesDir,
        private readonly \DateTimeImmutable $today = new \DateTimeImmutable('today'),
    ) {
    }

    public function generate(): Car
    {
        $model = CarCatalog::MODELS[array_rand(CarCatalog::MODELS)];
        $version = $model['versions'][array_rand($model['versions'])];

        $registrationDate = $this->registrationDate($version['years'] ?? $model['years']);
        $ageInYears = $registrationDate->diff($this->today)->days / 365.25;

        $kilometers = $this->kilometers($ageInYears, $version['fuel']);
        $owners = $this->owners($ageInYears);
        $price = $this->price($version['newPrice'], $ageInYears, $kilometers);
        $options = $this->options($version['newPrice']);

        $car = (new Car())
            ->setBrand($model['brand'])
            ->setModel($model['model'])
            ->setEngineSize($version['engineSize'])
            ->setPower($version['power'])
            ->setFuel($version['fuel'])
            ->setTransmission($version['transmission'])
            ->setRegistrationDate(\DateTime::createFromImmutable($registrationDate))
            ->setKilometers($kilometers)
            ->setOwners($owners)
            ->setPrice($price)
            ->setOptions(implode(', ', $options))
            ->setDescription($this->description($model, $version, $registrationDate, $kilometers, $owners, $options));

        $images = $this->images($model['slug']);
        $car->setCoverImage($images[0]);
        foreach ($images as $path) {
            $car->addImage((new CarImage())->setImagePath($path));
        }

        return $car;
    }

    /**
     * Random date inside the model's production years, never in the future.
     *
     * @param array{int, int} $years
     */
    private function registrationDate(array $years): \DateTimeImmutable
    {
        $start = new \DateTimeImmutable($years[0].'-01-01');
        $end = min(new \DateTimeImmutable($years[1].'-12-31'), $this->today->modify('-1 month'));

        return (new \DateTimeImmutable())->setTimestamp(random_int($start->getTimestamp(), $end->getTimestamp()))->setTime(0, 0);
    }

    /** Diesels drive more, EVs a bit less; a near-new car still has delivery km. */
    private function kilometers(float $age, Fuel $fuel): int
    {
        $perYear = random_int(8000, 18000);
        $perYear = (int) match ($fuel) {
            Fuel::Diesel => $perYear * 1.4,
            Fuel::Electrique => $perYear * 0.85,
            default => $perYear,
        };

        $km = max(random_int(50, 3000), (int) ($age * $perYear));

        return (int) round($km, -2);
    }

    private function owners(float $age): int
    {
        if ($age < 3) {
            return 1;
        }

        return 1 + random_int(0, min(3, intdiv((int) $age, 3)));
    }

    /** ~15% lost on the first year, then ~10%/year, extra discount above 15 000 km/year. */
    private function price(int $newPrice, float $age, int $kilometers): int
    {
        $value = $newPrice * 0.85 * (0.9 ** max(0, $age - 1));

        $extraKm = max(0, $kilometers - $age * 15000);
        $value *= max(0.75, 1 - $extraKm / 200000);

        $value *= random_int(95, 105) / 100;

        return (int) max(2000, round($value, -2));
    }

    /** @return list<string> */
    private function options(int $newPrice): array
    {
        $pool = CarCatalog::OPTIONS_BASE;
        $count = random_int(3, 6);

        if ($newPrice >= 30000) {
            $pool = [...$pool, ...CarCatalog::OPTIONS_PREMIUM];
            $count = random_int(6, 10);
        }

        shuffle($pool);

        return array_slice($pool, 0, $count);
    }

    /**
     * @param array<string, mixed> $model
     * @param array<string, mixed> $version
     * @param list<string>         $options
     */
    private function description(array $model, array $version, \DateTimeImmutable $date, int $km, int $owners, array $options): string
    {
        $title = sprintf('%s %s %s', $model['brand'], $model['model'], $version['name']);
        $kmLabel = number_format($km, 0, ',', ' ').' km';
        $ownersLabel = 1 === $owners ? 'première main' : $owners.' propriétaires';
        $highlights = implode(', ', array_slice($options, 0, 3));

        $templates = [
            '%1$s mise en circulation en %2$s, %3$s, %4$s. Carnet d\'entretien à jour, contrôle technique OK. Équipements : %5$s.',
            'Superbe %1$s de %2$s, %3$s au compteur. Véhicule %4$s, non fumeur, aucun frais à prévoir. Points forts : %5$s.',
            'À saisir : %1$s (%2$s), %3$s, %4$s. Entretien réalisé dans le réseau de la marque. Inclus : %5$s.',
            '%1$s de %2$s affichant %3$s, %4$s. Révision complète effectuée avant la vente, garantie 12 mois. Bien équipée : %5$s.',
        ];

        return sprintf($templates[array_rand($templates)], $title, $date->format('Y'), $kmLabel, $ownersLabel, mb_strtolower($highlights));
    }

    /** @return non-empty-list<string> paths relative to public/uploads/cars/ */
    private function images(string $slug): array
    {
        $files = glob(sprintf('%s/%s/*.{jpg,jpeg,png,webp}', $this->imagesDir, $slug), \GLOB_BRACE) ?: [];
        sort($files);

        if ([] === $files) {
            return [self::PLACEHOLDER];
        }

        return array_map(static fn (string $f) => $slug.'/'.basename($f), $files);
    }
}

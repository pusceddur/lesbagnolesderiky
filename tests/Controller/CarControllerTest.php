<?php

namespace App\Tests\Controller;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CarControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $this->em->createQuery('DELETE FROM '.CarImage::class)->execute();
        $this->em->createQuery('DELETE FROM '.Car::class)->execute();
    }

    public function testShowDisplaysCarDetails(): void
    {
        $car = $this->createCar();

        $this->client->request('GET', '/voitures/'.$car->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Peugeot 208');
        self::assertSelectorTextContains('.car-detail__price', '15 900 €');
        self::assertSelectorTextContains('.car-specs', '42 300 km');
        self::assertSelectorTextContains('.car-specs', 'Hybride rechargeable');
        self::assertSelectorTextContains('.car-specs', 'Automatique');
        self::assertSelectorTextContains('.car-specs', '1 199 cm³');
        self::assertSelectorTextContains('.car-options', 'Caméra de recul');
        self::assertSelectorCount(2, '.car-gallery__thumb');
        self::assertSelectorTextSame('.navbar__links a[aria-current="page"]', 'Voitures');
    }

    public function testShowElectricCarHasNoEngineSize(): void
    {
        $car = $this->createCar(engineSize: 0, fuel: Fuel::Electrique);

        $this->client->request('GET', '/voitures/'.$car->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.car-specs', 'Électrique');
        self::assertSelectorTextNotContains('.car-specs', 'cm³');
    }

    public function testShowReturns404ForUnknownCar(): void
    {
        $this->client->request('GET', '/voitures/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testIndexLinksToDetailPage(): void
    {
        $car = $this->createCar();

        $crawler = $this->client->request('GET', '/voitures');
        $this->client->click($crawler->selectLink('Voir le véhicule')->link());

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_car_show', ['id' => $car->getId()]);
    }

    public function testIndexFiltersByBrandAndFuel(): void
    {
        $this->createCar(brand: 'Peugeot', fuel: Fuel::Diesel);
        $this->createCar(brand: 'Peugeot', fuel: Fuel::Essence);
        $this->createCar(brand: 'Renault', fuel: Fuel::Diesel);

        $crawler = $this->client->request('GET', '/voitures?brand=Peugeot&fuel=diesel');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.car-card'));
        self::assertSelectorTextContains('.car-card', 'Peugeot');
        self::assertSelectorTextContains('.car-card', 'Diesel');
    }

    public function testIndexFiltersByKilometersAndPriceRange(): void
    {
        $this->createCar(kilometers: 30000, price: 12000);
        $this->createCar(kilometers: 30000, price: 18000);
        $this->createCar(kilometers: 120000, price: 18000);
        $this->createCar(kilometers: 30000, price: 26000);

        $crawler = $this->client->request('GET', '/voitures?kilometersMax=50000&priceMin=15000&priceMax=25000');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.car-card'));
        self::assertSelectorTextContains('.car-card', '18 000 €');
        self::assertSelectorTextContains('.car-results-count', '1 véhicule trouvé');
    }

    public function testIndexSortsByPrice(): void
    {
        $this->createCar(price: 20000);
        $this->createCar(price: 8000);
        $this->createCar(price: 14000);

        $crawler = $this->client->request('GET', '/voitures?sort=price_asc');
        $prices = $crawler->filter('.car-card')->each(static fn ($card) => $card->filter('p')->last()->text());
        self::assertSame(['Prix : 8 000 €', 'Prix : 14 000 €', 'Prix : 20 000 €'], $prices);

        $crawler = $this->client->request('GET', '/voitures?sort=price_desc');
        $prices = $crawler->filter('.car-card')->each(static fn ($card) => $card->filter('p')->last()->text());
        self::assertSame(['Prix : 20 000 €', 'Prix : 14 000 €', 'Prix : 8 000 €'], $prices);
    }

    public function testIndexRejectsInvertedPriceRange(): void
    {
        $this->createCar(price: 10000);

        $crawler = $this->client->request('GET', '/voitures?priceMin=30000&priceMax=10000');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.car-filters', 'Le prix minimum doit être inférieur au prix maximum.');
        self::assertCount(1, $crawler->filter('.car-card'), 'invalid filters fall back to the full list');
    }

    private function createCar(
        int $engineSize = 1199,
        Fuel $fuel = Fuel::HybrideRechargeable,
        string $brand = 'Peugeot',
        int $kilometers = 42300,
        int $price = 15900,
    ): Car {
        $car = (new Car())
            ->setBrand($brand)
            ->setModel('208')
            ->setKilometers($kilometers)
            ->setPrice($price)
            ->setOwners(1)
            ->setEngineSize($engineSize)
            ->setPower(100)
            ->setFuel($fuel)
            ->setTransmission(Transmission::Automatique)
            ->setRegistrationDate(new \DateTime('2021-06-15'))
            ->setDescription('Peugeot 208 de 2021, première main.')
            ->setOptions('GPS, Caméra de recul, Sièges chauffants')
            ->setCoverImage('peugeot-208/1.webp')
            ->addImage((new CarImage())->setImagePath('peugeot-208/1.webp'))
            ->addImage((new CarImage())->setImagePath('peugeot-208/2.webp'));

        $this->em->persist($car);
        $this->em->flush();

        return $car;
    }
}

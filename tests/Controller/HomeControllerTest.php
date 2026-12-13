<?php

namespace App\Tests\Controller;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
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

    public function testHomePresentsTheGarage(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Bienvenue chez Garage Riky');
        self::assertSame(
            ['Qui sommes-nous ?', 'Nos services', 'Derniers arrivages', 'Horaires et contact'],
            $crawler->filter('main h2')->each(static fn ($h2) => $h2->text()),
        );
        self::assertCount(4, $crawler->filter('.home-services li'));
        self::assertSelectorTextContains('.home-hours', 'Samedi');
    }

    public function testCallToActionLeadsToTheShowroom(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->client->click($crawler->selectLink('Voir nos véhicules')->link());

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_car');
    }

    public function testShowsTheThreeLatestCarsNewestFirst(): void
    {
        foreach (['Fiat', 'Renault', 'Peugeot', 'Toyota'] as $brand) {
            $this->createCar($brand); // Toyota is added last
        }

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['Toyota 208', 'Peugeot 208', 'Renault 208'],
            $crawler->filter('.home-latest .car-card h2')->each(static fn ($h2) => $h2->text()),
        );
    }

    public function testLatestCarLinksToItsDetailPage(): void
    {
        $car = $this->createCar('Peugeot');
        $crawler = $this->client->request('GET', '/');

        $this->client->click($crawler->filter('.home-latest')->selectLink('Voir le véhicule')->link());

        self::assertRouteSame('app_car_show', ['id' => $car->getId()]);
    }

    public function testEmptyShowroomShowsAMessage(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.home-latest');
        self::assertSelectorTextContains('main', 'De nouveaux véhicules arrivent bientôt');
    }

    private function createCar(string $brand): Car
    {
        $car = (new Car())
            ->setBrand($brand)->setModel('208')
            ->setKilometers(42300)->setPrice(15900)->setOwners(1)->setEngineSize(1199)->setPower(100)
            ->setFuel(Fuel::Essence)->setTransmission(Transmission::Manuelle)
            ->setRegistrationDate(new \DateTime('2021-06-15'))
            ->setDescription('Test.')->setOptions('GPS')
            ->setCoverImage('peugeot-208/1.webp');

        $this->em->persist($car);
        $this->em->flush();

        return $car;
    }
}

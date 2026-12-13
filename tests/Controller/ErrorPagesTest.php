<?php

namespace App\Tests\Controller;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use App\Tests\Support\CreatesUsers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * The custom error pages, as a visitor sees them in prod. With debug on (dev, tests),
 * Symfony shows its debug exception page instead, so the kernel is booted with debug off.
 */
final class ErrorPagesTest extends WebTestCase
{
    use CreatesUsers;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient(['debug' => false]);
    }

    public function testUnknownUrlShowsTheNotFoundPage(): void
    {
        $this->client->request('GET', '/cette-page-nexiste-pas');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page introuvable');
        self::assertPageTitleSame('Page introuvable - Garage Riky');
        self::assertSelectorExists('.navbar', 'the site layout is kept');
        self::assertSelectorExists('.error-page a[href="/"]');
        self::assertSelectorExists('.error-page a[href="/voitures"]');
    }

    public function testUnknownCarShowsTheNotFoundPage(): void
    {
        $this->client->request('GET', '/voitures/999999');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page introuvable');
    }

    public function testUserWithoutAdminRoleSeesTheAccessDeniedPage(): void
    {
        $this->deleteAllUsers();
        $this->client->loginUser($this->createUser('client@test.fr', roles: []));

        $this->client->request('GET', '/voitures/ajouter');

        self::assertResponseStatusCodeSame(403);
        self::assertSelectorTextContains('h1', 'Accès refusé');
    }

    public function testOtherErrorsUseTheGenericPage(): void
    {
        // The delete route only accepts POST: a GET is a 405, which has no dedicated template.
        $car = $this->createCar();

        $this->client->request('GET', '/voitures/'.$car->getId().'/supprimer');

        self::assertResponseStatusCodeSame(405);
        self::assertSelectorTextContains('h1', 'Erreur 405');
        self::assertSelectorTextContains('.error-page', 'Method Not Allowed');
    }

    public function testServerErrorPageReassuresWithoutTechnicalDetails(): void
    {
        // Rendered directly: no route of the site is meant to crash on purpose.
        $container = static::getContainer();
        $container->get(RequestStack::class)->push(Request::create('/'));

        $html = $container->get(Environment::class)->render('@Twig/Exception/error.html.twig', [
            'status_code' => 500,
            'status_text' => 'Internal Server Error',
            'exception' => new \RuntimeException('SQLSTATE[HY000] secret detail'),
        ]);

        self::assertStringContainsString('Une erreur est survenue', $html);
        self::assertStringContainsString("L'erreur a été enregistrée", $html);
        self::assertStringNotContainsString('SQLSTATE', $html, 'exception details stay in the logs');
    }

    private function createCar(): Car
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.CarImage::class)->execute();
        $em->createQuery('DELETE FROM '.Car::class)->execute();

        $car = (new Car())
            ->setBrand('Peugeot')->setModel('208')
            ->setKilometers(42300)->setPrice(15900)->setOwners(1)->setEngineSize(1199)->setPower(100)
            ->setFuel(Fuel::Essence)->setTransmission(Transmission::Manuelle)
            ->setRegistrationDate(new \DateTime('2021-06-15'))
            ->setDescription('Test.')->setOptions('GPS')
            ->setCoverImage('peugeot-208/1.webp');
        $em->persist($car);
        $em->flush();

        return $car;
    }
}

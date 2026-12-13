<?php

namespace App\Tests\Controller;

use App\Tests\Support\CreatesUsers;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NavigationTest extends WebTestCase
{
    use CreatesUsers;

    /** @return iterable<string, array{string, string}> */
    public static function publicPages(): iterable
    {
        yield 'home' => ['/', 'Accueil'];
        yield 'cars' => ['/voitures', 'Voitures'];
        yield 'login' => ['/connexion', 'Connexion'];
    }

    #[DataProvider('publicPages')]
    public function testNavbarIsOnEveryPageWithActiveLink(string $url, string $activeLabel): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertSame(['Accueil', 'Voitures', 'Connexion'], $crawler->filter('.navbar__links a')->each(static fn ($a) => $a->text()));
        self::assertSelectorTextSame('.navbar__links a[aria-current="page"]', $activeLabel);
    }

    public function testNavbarLinksLeadToPages(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        foreach (['Voitures' => 'app_car', 'Connexion' => 'app_login', 'Accueil' => 'app_home'] as $label => $route) {
            $crawler = $client->click($crawler->filter('.navbar__links')->selectLink($label)->link());
            self::assertResponseIsSuccessful();
            self::assertRouteSame($route);
        }
    }

    public function testAdminSeesAddCarAndLogoutLinks(): void
    {
        $client = static::createClient();
        $this->deleteAllUsers();
        $client->loginUser($this->createUser());

        $crawler = $client->request('GET', '/voitures/ajouter');

        self::assertSame(['Accueil', 'Voitures', 'Ajouter une voiture', 'Déconnexion'], $crawler->filter('.navbar__links a')->each(static fn ($a) => $a->text()));
        self::assertSelectorTextSame('.navbar__links a[aria-current="page"]', 'Ajouter une voiture');
    }
}

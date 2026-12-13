<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NavigationTest extends WebTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        yield 'home' => ['/', 'Accueil'];
        yield 'cars' => ['/voitures', 'Voitures'];
        yield 'login' => ['/connexion', 'Connexion'];
    }

    #[DataProvider('pages')]
    public function testNavbarIsOnEveryPageWithActiveLink(string $url, string $activeLabel): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('.navbar__links a'));
        self::assertSelectorTextSame('.navbar__links a[aria-current="page"]', $activeLabel);
    }

    public function testNavbarLinksLeadToPages(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        foreach (['Voitures' => 'app_car', 'Connexion' => 'app_connexion', 'Accueil' => 'app_home'] as $label => $route) {
            $crawler = $client->click($crawler->filter('.navbar__links')->selectLink($label)->link());
            self::assertResponseIsSuccessful();
            self::assertRouteSame($route);
        }
    }
}

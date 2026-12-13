<?php

namespace App\Tests\Controller;

use App\Tests\Support\CreatesUsers;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Real login through the form (no loginUser() shortcut): CSRF, password check, redirects. */
final class SecurityControllerTest extends WebTestCase
{
    use CreatesUsers;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->deleteAllUsers();
        $this->createUser('admin@test.fr', password: 'motdepasse');
    }

    public function testLoginPageShowsTheForm(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Connexion');
        self::assertSelectorExists('input[name="_csrf_token"]');
    }

    public function testWrongPasswordShowsAnErrorAndKeepsTheEmail(): void
    {
        $this->login('admin@test.fr', 'mauvais');

        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.login-form', 'Identifiants invalides.');
        self::assertInputValueSame('_username', 'admin@test.fr');
    }

    public function testValidLoginLeadsToTheAddCarPage(): void
    {
        $this->login('admin@test.fr', 'motdepasse');

        self::assertResponseRedirects('/voitures/ajouter');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Ajouter une voiture');
    }

    public function testLoginReturnsToThePageThatRequiredIt(): void
    {
        $this->client->request('GET', '/voitures/ajouter');
        self::assertResponseRedirects('/connexion');

        $this->client->followRedirect();
        $this->client->submitForm('Se connecter', ['_username' => 'admin@test.fr', '_password' => 'motdepasse']);

        self::assertResponseRedirects('http://localhost/voitures/ajouter');
    }

    public function testLogoutReturnsHomeAsAnonymous(): void
    {
        $this->login('admin@test.fr', 'motdepasse');
        $this->client->followRedirect();

        $this->client->clickLink('Déconnexion');

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('.navbar__links a[href="/connexion"]');
        self::assertSelectorNotExists('.navbar__links a[href="/voitures/ajouter"]');
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => $email, '_password' => $password]);
    }
}

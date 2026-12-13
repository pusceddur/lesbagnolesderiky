<?php

namespace App\Tests\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\CreatesUsers;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateAdminCommandTest extends KernelTestCase
{
    use CreatesUsers;

    private CommandTester $tester;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->deleteAllUsers();
        $this->tester = new CommandTester((new Application(self::$kernel))->find('app:create-admin'));
    }

    public function testCreatesAnAdminWithAHashedPassword(): void
    {
        $this->tester->setInputs(['motdepasse']);

        $this->tester->execute(['email' => 'patron@garage.fr']);

        $this->tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Compte admin patron@garage.fr créé', $this->tester->getDisplay());

        $user = $this->findUser('patron@garage.fr');
        self::assertContains('ROLE_ADMIN', $user->getRoles());
        self::assertNotSame('motdepasse', $user->getPassword(), 'only the hash is stored');
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, 'motdepasse'));
    }

    public function testRunningItAgainChangesThePassword(): void
    {
        $this->createUser('patron@garage.fr', password: 'ancienmotdepasse');
        $this->tester->setInputs(['nouveaumotdepasse']);

        $this->tester->execute(['email' => 'patron@garage.fr']);

        $this->tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Mot de passe de patron@garage.fr mis à jour', $this->tester->getDisplay());
        self::assertSame(1, static::getContainer()->get(UserRepository::class)->count([]));
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($this->findUser('patron@garage.fr'), 'nouveaumotdepasse'));
    }

    public function testTooShortPasswordIsAskedAgain(): void
    {
        $this->tester->setInputs(['court', 'motdepasse']);

        $this->tester->execute(['email' => 'patron@garage.fr']);

        $this->tester->assertCommandIsSuccessful();
        self::assertStringContainsString('au moins 8 caractères', $this->tester->getDisplay());
    }

    public function testInvalidEmailIsRefused(): void
    {
        $this->tester->execute(['email' => 'pas-un-email']);

        self::assertSame(Command::FAILURE, $this->tester->getStatusCode());
        self::assertSame(0, static::getContainer()->get(UserRepository::class)->count([]));
    }

    public function testNonInteractiveRunFailsWithoutPassword(): void
    {
        $this->tester->execute(['email' => 'patron@garage.fr'], ['interactive' => false]);

        self::assertSame(Command::FAILURE, $this->tester->getStatusCode());
        self::assertStringContainsString('sans --no-interaction', $this->tester->getDisplay());
        self::assertSame(0, static::getContainer()->get(UserRepository::class)->count([]));
    }

    private function findUser(string $email): User
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);

        return $user;
    }
}

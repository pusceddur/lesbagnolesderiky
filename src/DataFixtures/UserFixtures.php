<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Development account only: fixtures are not installed in prod (require-dev).
 * Online, create the real account with "php bin/console app:create-admin <email>".
 */
final class UserFixtures extends Fixture
{
    public const ADMIN_EMAIL = 'admin@garage-riky.fr';
    public const ADMIN_PASSWORD = 'admin1234';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setEmail(self::ADMIN_EMAIL)
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, self::ADMIN_PASSWORD));

        $manager->persist($admin);
        $manager->flush();
    }
}

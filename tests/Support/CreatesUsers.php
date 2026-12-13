<?php

namespace App\Tests\Support;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** For KernelTestCase / WebTestCase: saves real users in the test database. */
trait CreatesUsers
{
    private function deleteAllUsers(): void
    {
        static::getContainer()->get(EntityManagerInterface::class)->createQuery('DELETE FROM '.User::class)->execute();
    }

    /** @param list<string> $roles */
    private function createUser(string $email = 'admin@test.fr', array $roles = ['ROLE_ADMIN'], string $password = 'motdepasse'): User
    {
        $user = (new User())->setEmail($email)->setRoles($roles);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        return $user;
    }
}

<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The only way to get an account (there is no sign-up page). Works in prod too,
 * where fixtures are not installed:
 *
 *     php bin/console app:create-admin admin@garage-riky.fr
 *
 * Run it again with the same email to change a forgotten password.
 */
#[AsCommand(name: 'app:create-admin', description: 'Crée un compte admin, ou change son mot de passe s\'il existe déjà.')]
final class CreateAdminCommand
{
    private const PASSWORD_MIN_LENGTH = 8;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Email utilisé pour se connecter')] string $email,
    ): int {
        $user = $this->userRepository->findOneBy(['email' => $email]) ?? (new User())->setEmail($email);
        $isNew = null === $user->getId();
        $user->setRoles(['ROLE_ADMIN']);

        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error(\sprintf('%s : %s', $violation->getPropertyPath(), $violation->getMessage()));
            }

            return Command::FAILURE;
        }

        // Asked, never passed as an argument: it would stay in the shell history.
        $password = $io->askHidden(
            \sprintf('Mot de passe (%d caractères minimum, ne s\'affiche pas)', self::PASSWORD_MIN_LENGTH),
            static function (?string $password): string {
                if (mb_strlen($password ?? '') < self::PASSWORD_MIN_LENGTH) {
                    throw new \RuntimeException(\sprintf('Le mot de passe doit contenir au moins %d caractères.', self::PASSWORD_MIN_LENGTH));
                }

                return $password;
            },
        );

        if (null === $password) { // -n / --no-interaction: nothing can be asked
            $io->error('Le mot de passe doit être saisi : relancez la commande sans --no-interaction.');

            return Command::FAILURE;
        }

        // Never store the password itself: only its hash (algorithm "auto" in security.yaml).
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success($isNew
            ? \sprintf('Compte admin %s créé. Connexion sur /connexion.', $email)
            : \sprintf('Mot de passe de %s mis à jour.', $email));

        return Command::SUCCESS;
    }
}

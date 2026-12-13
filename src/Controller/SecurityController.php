<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * The login form only: checking the email/password on POST is done by the
 * firewall's form_login authenticator (config/packages/security.yaml), not here.
 */
final class SecurityController extends AbstractController
{
    #[Route(path: '/connexion', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('security/login.html.twig', [
            // Set by the authenticator after a failed attempt, e.g. "Identifiants invalides."
            'error' => $authenticationUtils->getLastAuthenticationError(),
            // The email typed in the failed attempt, so the user doesn't retype it.
            'last_username' => $authenticationUtils->getLastUsername(),
        ]);
    }

    #[Route(path: '/deconnexion', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Never called: the firewall intercepts this route (logout key in security.yaml).');
    }
}

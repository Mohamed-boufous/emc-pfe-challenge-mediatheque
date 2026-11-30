<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authentication): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirect('/');
        }

        return $this->render('security/login.html.twig', [
            'identifier' => $authentication->getLastUsername(),
            'failed' => $authentication->getLastAuthenticationError() !== null,
        ]);
    }

    #[Route('/deconnexion', name: 'logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('La déconnexion est traitée par le pare-feu Symfony.');
    }
}

<?php

namespace App\Controller\Api;

use App\Dto\UserResponse;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Connexion automatique : le front envoie le JWT qu'il a déjà stocké.
 * 200 + utilisateur si le token est valide, sinon 401 (manquant / invalide / expiré)
 * et le front renvoie vers l'écran de connexion.
 */
final class MeController extends AbstractController
{
    #[Route('/api/me', name: 'api_me', methods: ['GET'], format: 'json')]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserResponse::fromEntity($user));
    }
}

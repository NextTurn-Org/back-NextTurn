<?php

namespace App\Controller\Api;

use App\Dto\LoginRequest;
use App\Dto\UserResponse;
use App\Service\UserLogin;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class LoginController extends AbstractController
{
    /**
     * 200 : { token, user } | 401 : identifiants invalides
     * 422 : champ manquant  | 429 : trop de tentatives (header Retry-After)
     */
    #[Route('/api/login', name: 'api_login', methods: ['POST'], format: 'json')]
    public function login(
        #[MapRequestPayload(acceptFormat: 'json')] LoginRequest $payload,
        Request $request,
        UserLogin $login,
    ): JsonResponse {
        $result = $login->login($payload, $request->getClientIp());

        return $this->json([
            'token' => $result['token'],
            'user' => UserResponse::fromEntity($result['user']),
        ]);
    }
}

<?php

namespace App\Controller\Api;

use App\Dto\RegisterUserRequest;
use App\Dto\UserResponse;
use App\Service\UserRegistration;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    /**
     * 201 : compte créé | 409 : email/pseudo pris | 422 : données invalides
     */
    #[Route('/api/register', name: 'api_register', methods: ['POST'], format: 'json')]
    public function register(
        #[MapRequestPayload(acceptFormat: 'json')] RegisterUserRequest $payload,
        UserRegistration $registration,
    ): JsonResponse {
        $user = $registration->register($payload);

        return $this->json(UserResponse::fromEntity($user), Response::HTTP_CREATED);
    }
}

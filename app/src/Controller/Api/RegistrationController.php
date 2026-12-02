<?php

namespace App\Controller\Api;

use App\Dto\RegisterUserRequest;
use App\Exception\AccountAlreadyExistsException;
use App\Service\UserRegistration;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'], format: 'json')]
    public function register(
        #[MapRequestPayload(acceptFormat: 'json')] RegisterUserRequest $payload,
        UserRegistration $registration,
    ): JsonResponse {
        try {
            $user = $registration->register($payload);
        } catch (AccountAlreadyExistsException $e) {
            return $this->json([
                'status' => Response::HTTP_CONFLICT,
                'title' => 'Compte déjà existant',
                'detail' => $e->getMessage(),
                'field' => $e->field,
            ], Response::HTTP_CONFLICT);
        }

        return $this->json([
            'id' => (string) $user->getId(),
            'email' => $user->getEmail(),
            'displayName' => $user->getUserDetails()->getDisplayName(),
            'avatarUrl' => $user->getUserDetails()->getAvatarUrl(),
            'bio' => $user->getUserDetails()->getBio(),
            'createdAt' => $user->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], Response::HTTP_CREATED);
    }
}

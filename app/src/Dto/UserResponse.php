<?php

namespace App\Dto;

use App\Entity\User;

/**
 * Représentation JSON publique d'un utilisateur (jamais le hash du mot de passe).
 */
final class UserResponse
{
    /**
     * @return array<string, mixed>
     */
    public static function fromEntity(User $user): array
    {
        $details = $user->getUserDetails();

        return [
            'id' => (string) $user->getId(),
            'email' => $user->getEmail(),
            'displayName' => $details?->getDisplayName(),
            'avatarUrl' => $details?->getAvatarUrl(),
            'bio' => $details?->getBio(),
            'roles' => $user->getRoles(),
            'createdAt' => $user->getCreatedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }
}

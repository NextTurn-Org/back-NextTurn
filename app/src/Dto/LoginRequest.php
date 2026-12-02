<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Données attendues pour la connexion.
 * Pas de règles de format sur le mot de passe ici : elles s'appliquent
 * à l'inscription, la connexion vérifie seulement qu'il correspond.
 */
final class LoginRequest
{
    public function __construct(
        #[Assert\NotBlank(message: "L'email est obligatoire.")]
        #[Assert\Length(max: 255)]
        public readonly ?string $email = null,

        #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
        #[Assert\Length(max: RegisterUserRequest::PASSWORD_MAX_LENGTH)]
        public readonly ?string $password = null,
    ) {
    }
}

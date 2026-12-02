<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Données attendues pour la création d'un compte.
 */
final class RegisterUserRequest
{
    public const PASSWORD_MIN_LENGTH = 14;
    public const PASSWORD_MAX_LENGTH = 128;

    public function __construct(
        #[Assert\NotBlank(message: "L'email est obligatoire.")]
        #[Assert\Length(max: 255, maxMessage: "L'email ne doit pas dépasser {{ limit }} caractères.")]
        #[Assert\Email(mode: Assert\Email::VALIDATION_MODE_HTML5, message: "L'email n'est pas valide.")]
        public readonly ?string $email = null,

        #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
        #[Assert\Length(
            min: self::PASSWORD_MIN_LENGTH,
            max: self::PASSWORD_MAX_LENGTH,
            minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
            maxMessage: 'Le mot de passe ne doit pas dépasser {{ limit }} caractères.',
        )]
        #[Assert\Regex(
            pattern: '/^[\x21-\x7E]+$/',
            message: "Le mot de passe ne doit contenir que des lettres non accentuées, des chiffres et des symboles du clavier (pas d'espace, d'accent ni d'emoji).",
        )]
        #[Assert\Regex(pattern: '/[a-z]/', message: 'Le mot de passe doit contenir au moins une minuscule.')]
        #[Assert\Regex(pattern: '/[A-Z]/', message: 'Le mot de passe doit contenir au moins une majuscule.')]
        #[Assert\Regex(pattern: '/[0-9]/', message: 'Le mot de passe doit contenir au moins un chiffre.')]
        public readonly ?string $password = null,

        #[Assert\NotBlank(message: 'Le pseudo est obligatoire.')]
        #[Assert\Length(
            min: 3,
            max: 30,
            minMessage: 'Le pseudo doit contenir au moins {{ limit }} caractères.',
            maxMessage: 'Le pseudo ne doit pas dépasser {{ limit }} caractères.',
        )]
        #[Assert\Regex(
            pattern: '/^[A-Za-z0-9]+$/',
            message: 'Le pseudo ne doit contenir que des lettres non accentuées (a-z, A-Z) et des chiffres (0-9).',
        )]
        public readonly ?string $displayName = null,

        #[Assert\Length(max: 255, maxMessage: "L'URL de l'avatar ne doit pas dépasser {{ limit }} caractères.")]
        #[Assert\Url(protocols: ['https'], requireTld: true, message: "L'URL de l'avatar doit être une URL https valide.")]
        public readonly ?string $avatarUrl = null,

        #[Assert\Length(max: 255, maxMessage: 'La bio ne doit pas dépasser {{ limit }} caractères.')]
        public readonly ?string $bio = null,
    ) {
    }

    /**
     * CNIL : minuscule, majuscule et chiffre obligatoire, caractère spéciale optionnel
     */
    #[Assert\Callback]
    public function validatePasswordStrength(ExecutionContextInterface $context): void
    {
        if ($this->password === null
            || strlen($this->password) < self::PASSWORD_MIN_LENGTH
            || !preg_match('/^[\x21-\x7E]+$/', $this->password)
        ) {
            return; // déjà signalé par les contraintes Length / Regex
        }

        $hasSpecial = preg_match('/[^A-Za-z0-9]/', $this->password) === 1;
        if (!$hasSpecial && strlen($this->password) < self::PASSWORD_MIN_LENGTH) {
            $context->buildViolation(sprintf(
                'Le mot de passe doit contenir au moins %d caractères.',
                self::PASSWORD_MIN_LENGTH,
            ))
                ->atPath('password')
                ->addViolation();
        }
    }

    /**
     * CNIL : le mot de passe ne doit pas reprendre d'informations
     * liées au compte (pseudo, identifiant de l'email).
     */
    #[Assert\Callback]
    public function validatePasswordNotPersonal(ExecutionContextInterface $context): void
    {
        if ($this->password === null || $this->password === '') {
            return;
        }

        $password = strtolower($this->password);
        $personal = [];

        if ($this->displayName !== null && strlen($this->displayName) >= 3) {
            $personal[] = strtolower($this->displayName);
        }
        if ($this->email !== null && str_contains($this->email, '@')) {
            $local = strtolower(strstr($this->email, '@', true));
            if (strlen($local) >= 3) {
                $personal[] = $local;
            }
        }

        foreach ($personal as $value) {
            if (str_contains($password, $value)) {
                $context->buildViolation('Le mot de passe ne doit pas contenir votre pseudo ou votre email.')
                    ->atPath('password')
                    ->addViolation();

                return;
            }
        }
    }
}

<?php

namespace App\Service;

use App\Dto\RegisterUserRequest;
use App\Entity\Role;
use App\Entity\User;
use App\Entity\UserDetails;
use App\Exception\AccountAlreadyExistsException;
use App\Repository\UserDetailsRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserRegistration
{
    public const DEFAULT_ROLE = 'ROLE_USER';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserDetailsRepository $userDetails,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    /**
     * @throws AccountAlreadyExistsException si l'email ou le pseudo est déjà utilisé
     */
    public function register(RegisterUserRequest $request): User
    {
        $email = mb_strtolower(trim($request->email));
        $displayName = $request->displayName;

        if ($this->users->findOneBy(['email' => $email]) !== null) {
            throw new AccountAlreadyExistsException('email', 'Cet email est déjà utilisé.');
        }
        if ($this->userDetails->displayNameExists($displayName)) {
            throw new AccountAlreadyExistsException('displayName', 'Ce pseudo est déjà utilisé.');
        }

        $user = (new User())
            ->setEmail($email)
            ->setCreatedAt(new \DateTimeImmutable());
        $user->setPasswordHash($this->hasher->hashPassword($user, $request->password));

        $details = (new UserDetails())
            ->setDisplayName($displayName)
            ->setAvatarUrl(self::nullIfBlank($request->avatarUrl))
            ->setBio(self::nullIfBlank($request->bio));
        $user->setUserDetails($details);

        $user->setRole((new Role())->setName(self::DEFAULT_ROLE));

        $this->em->persist($user);

        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Inscription concurrente avec le même email / pseudo.
            throw new AccountAlreadyExistsException(null, 'Cet email ou ce pseudo est déjà utilisé.');
        }

        return $user;
    }

    private static function nullIfBlank(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}

<?php

namespace App\Service;

use App\Dto\LoginRequest;
use App\Entity\User;
use App\Exception\InvalidCredentialsException;
use App\Exception\TooManyLoginAttemptsException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Connexion : vérifie email + mot de passe et délivre un JWT.
 *
 * Anti brute-force (config/packages/rate_limiter.yaml) : 3 échecs pour
 * un même email depuis une même IP -> connexion bloquée 10 minutes.
 * Une connexion réussie remet le compteur à zéro.
 */
final class UserLogin
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly RateLimiterFactoryInterface $loginLimiter,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @return array{token: string, user: User}
     *
     * @throws TooManyLoginAttemptsException si la connexion est bloquée
     * @throws InvalidCredentialsException   si l'email ou le mot de passe est faux
     */
    public function login(LoginRequest $request, ?string $clientIp): array
    {
        $email = mb_strtolower(trim($request->email));
        $limiter = $this->loginLimiter->create($email.'|'.($clientIp ?? 'unknown'));

        // Vérifie le blocage AVANT de tester le mot de passe : même le bon
        // mot de passe est refusé tant que le blocage dure.
        $status = $limiter->consume(0);
        if ($status->getRemainingTokens() === 0) {
            throw new TooManyLoginAttemptsException(self::secondsUntil($status->getRetryAfter()));
        }

        $user = $this->users->findOneBy(['email' => $email]);

        if ($user === null || !$this->hasher->isPasswordValid($user, $request->password)) {
            if ($user === null) {
                // Email inconnu : on hashe quand même pour que la réponse prenne
                // le même temps (sinon on devine quels emails existent).
                $this->hasher->hashPassword(new User(), $request->password);
            }

            $limiter->consume(1);

            throw new InvalidCredentialsException();
        }

        $limiter->reset();
        $this->upgradeHashIfNeeded($user, $request->password);

        return [
            'token' => $this->jwtManager->create($user),
            'user' => $user,
        ];
    }

    /**
     * Si la config du hasher change (algorithme, coût), le hash est mis à jour
     * à la prochaine connexion réussie, sans action de l'utilisateur.
     */
    private function upgradeHashIfNeeded(User $user, string $plainPassword): void
    {
        if (!$this->hasher->needsRehash($user)) {
            return;
        }

        $user->setPasswordHash($this->hasher->hashPassword($user, $plainPassword));
        $this->em->flush();
    }

    private static function secondsUntil(\DateTimeImmutable $date): int
    {
        return max(1, $date->getTimestamp() - time());
    }
}

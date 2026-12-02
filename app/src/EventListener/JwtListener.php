<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token absent / invalide / expiré sur une route protégée :
 * réponses 401 en JSON, en français, avec un "code" exploitable par le front.
 */
final class JwtListener
{
    #[AsEventListener(event: Events::JWT_NOT_FOUND)]
    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse(self::unauthorized('Authentification requise', 'Token JWT manquant.', 'token_missing'));
    }

    #[AsEventListener(event: Events::JWT_EXPIRED)]
    public function onJwtExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse(self::unauthorized('Session expirée', 'Le token JWT a expiré, reconnectez-vous.', 'token_expired'));
    }

    #[AsEventListener(event: Events::JWT_INVALID)]
    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse(self::unauthorized('Token invalide', 'Le token JWT est invalide.', 'token_invalid'));
    }

    private static function unauthorized(string $title, string $detail, string $code): JsonResponse
    {
        return new JsonResponse([
            'status' => Response::HTTP_UNAUTHORIZED,
            'title' => $title,
            'detail' => $detail,
            'code' => $code,
        ], Response::HTTP_UNAUTHORIZED, ['WWW-Authenticate' => 'Bearer']);
    }
}

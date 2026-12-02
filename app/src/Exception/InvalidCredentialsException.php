<?php

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;

/**
 * Connexion : email inconnu OU mauvais mot de passe (401).
 * Un seul message pour les deux cas, pour ne pas révéler quels emails ont un compte.
 */
final class InvalidCredentialsException extends ApiException
{
    public function __construct()
    {
        parent::__construct('Email ou mot de passe incorrect.');
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_UNAUTHORIZED;
    }

    public function getTitle(): string
    {
        return 'Identifiants invalides';
    }
}

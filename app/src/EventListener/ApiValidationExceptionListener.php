<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Formate les erreurs de validation des routes /api en JSON simple
 * (champ + message). Le format par défaut de Symfony renvoie la valeur
 * soumise, ce qui exposerait le mot de passe en clair dans la réponse.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiValidationExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $validation = $exception->getPrevious();
        if (!$exception instanceof HttpExceptionInterface || !$validation instanceof ValidationFailedException) {
            return;
        }

        $violations = [];
        foreach ($validation->getViolations() as $violation) {
            $violations[] = [
                'field' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
            ];
        }

        $event->setResponse(new JsonResponse([
            'status' => $exception->getStatusCode(),
            'title' => 'Données invalides',
            'violations' => $violations,
        ], $exception->getStatusCode()));
    }
}

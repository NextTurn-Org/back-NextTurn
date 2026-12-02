<?php

namespace App\EventListener;

use App\Exception\ApiException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Transforme les exceptions des routes /api en réponses JSON homogènes :
 *
 *  1. ApiException (métier : 401, 409, 429...) -> { status, title, detail, ...extra }
 *  2. Validation (422, via MapRequestPayload)   -> { status, title, violations[] }
 *     Le format par défaut de Symfony renverrait la valeur soumise,
 *     donc le mot de passe en clair : on ne garde que champ + message.
 *  3. Autres erreurs HTTP (400, 404, 405...)    -> { status, title, detail }
 *  4. Tout le reste (bug, BDD...) : non géré ici -> rendu Symfony habituel (500).
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof ApiException) {
            $event->setResponse(self::json(
                $exception->getStatusCode(),
                ['title' => $exception->getTitle(), 'detail' => $exception->getMessage()] + $exception->getExtra(),
                $exception->getHeaders(),
            ));

            return;
        }

        if (!$exception instanceof HttpExceptionInterface) {
            return;
        }

        $status = $exception->getStatusCode();
        $validation = $exception->getPrevious();

        if ($validation instanceof ValidationFailedException) {
            $violations = [];
            foreach ($validation->getViolations() as $violation) {
                $violations[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }

            $event->setResponse(self::json($status, ['title' => 'Données invalides', 'violations' => $violations]));

            return;
        }

        $event->setResponse(self::json(
            $status,
            ['title' => Response::$statusTexts[$status] ?? 'Erreur', 'detail' => $exception->getMessage()],
            $exception->getHeaders(),
        ));
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers
     */
    private static function json(int $status, array $body, array $headers = []): JsonResponse
    {
        return new JsonResponse(['status' => $status] + $body, $status, $headers);
    }
}

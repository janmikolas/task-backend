<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\EventListener;

use App\Task\Domain\Exception\InvalidTaskField;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Renders task text validation errors before Symfony converts them to HTTP exceptions. */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final class TaskFieldErrorListener
{
    /** Exposes a stable code and a fallback message for task text validation. */
    public function __invoke(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();

        if (!$error instanceof InvalidTaskField || $error->errorCode === null) {
            return;
        }

        $event->setResponse(new JsonResponse([
            'message' => $error->getMessage(),
            'errorCode' => $error->errorCode->value,
        ], Response::HTTP_BAD_REQUEST));
    }
}
